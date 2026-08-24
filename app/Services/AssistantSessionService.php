<?php

namespace App\Services;

use App\Models\AssistantSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssistantSessionService
{
    public function __construct(
        private AssistantWorkflowRegistry $registry,
        private AssistantReadinessService $readiness,
        private AssistantContextResolver $contexts,
    ) {}

    public function start(User $user, string $workflowId, bool $restart = false): array
    {
        $workflow = $this->registry->find($user, $workflowId);
        abort_unless($workflow, 403);

        return DB::transaction(function () use ($user, $workflow, $restart): array {
            $session = AssistantSession::query()->where('user_id', $user->id)->where('workflow_id', $workflow['id'])->where('workflow_version', $workflow['version'])
                ->whereIn('status', ['active','paused'])->latest('id')->lockForUpdate()->first();
            if (! $session || $restart) {
                $session = AssistantSession::query()->create([
                    'user_id'=>$user->id, 'workflow_id'=>$workflow['id'], 'workflow_version'=>$workflow['version'],
                    'current_step'=>$workflow['steps'][0]['id'], 'status'=>'active', 'context'=>[], 'last_activity_at'=>now(),
                ]);
                $this->event($session, $user, 'start');
            } else {
                $session->update(['status'=>'active','last_activity_at'=>now()]);
                $this->event($session, $user, 'resume');
            }
            if ($workflow['id'] === 'setup.initial') {
                $this->reconcileInitialSetupPosition($user, $session, $workflow);
            } else {
                $this->skipReadySteps($user, $session, $workflow);
            }
            return $this->payload($user, $session, $workflow);
        }, 3);
    }

    /**
     * Starts (or resumes) a workflow and records one server-verified context value.
     * This is intentionally limited to assistant-session metadata: it never creates
     * a return, edits a document, or submits a business form.
     */
    public function startWithContext(User $user, string $workflowId, string $key, mixed $value, bool $restart = false): array
    {
        $workflow = $this->registry->find($user, $workflowId);
        abort_unless($workflow, 403);

        $definition = $workflow['context'][$key] ?? null;
        if (! is_array($definition) || ($definition['type'] ?? null) !== 'integer' || ! is_string($definition['resolver'] ?? null)) {
            throw ValidationException::withMessages(['key' => __('assistant.errors.context_not_allowed')]);
        }

        return DB::transaction(function () use ($user, $workflow, $key, $value, $definition, $restart): array {
            $session = AssistantSession::query()->where('user_id', $user->id)->where('workflow_id', $workflow['id'])->where('workflow_version', $workflow['version'])
                ->whereIn('status', ['active', 'paused'])->latest('id')->lockForUpdate()->first();
            if (! $session || $restart) {
                $session = AssistantSession::query()->create([
                    'user_id' => $user->id, 'workflow_id' => $workflow['id'], 'workflow_version' => $workflow['version'],
                    'current_step' => $workflow['steps'][0]['id'], 'status' => 'active', 'context' => [], 'last_activity_at' => now(),
                ]);
                $this->event($session, $user, 'start');
            } else {
                $session->update(['status' => 'active', 'last_activity_at' => now()]);
                $this->event($session, $user, 'resume');
            }

            $context = array_intersect_key($session->context ?? [], array_flip(array_keys($workflow['context'] ?? [])));
            $resolved = $this->contexts->resolve($user, $definition['resolver'], $value, $context);
            $context[$key] = $resolved;
            $session->context = $context;

            $contextStep = $workflow['context_start_step'] ?? null;
            if (is_string($contextStep) && collect($workflow['steps'])->contains('id', $contextStep)) {
                $session->current_step = $contextStep;
            }
            $session->last_activity_at = now();
            $session->save();
            $this->event($session, $user, 'context', ['context_key' => $key, 'context_id' => $resolved]);

            return $this->payload($user, $session, $workflow);
        }, 3);
    }

    public function show(User $user, AssistantSession $session): array
    {
        abort_unless((int) $session->user_id === (int) $user->id, 403);
        $workflow = $this->registry->find($user, $session->workflow_id);
        abort_unless($workflow && (int) $workflow['version'] === (int) $session->workflow_version, 403);
        abort_unless(in_array($session->status, ['active', 'paused'], true), 409);

        // GET is strictly observational: do not lock/save, advance steps, touch activity,
        // emit events, or otherwise mutate the session while hydrating the panel.
        return $this->payload($user, $session, $workflow);
    }

    public function move(User $user, AssistantSession $session, string $action): array
    {
        abort_unless((int) $session->user_id === (int) $user->id, 403);
        $workflow = $this->registry->find($user, $session->workflow_id);
        abort_unless($workflow && (int) $workflow['version'] === (int) $session->workflow_version, 403);

        return DB::transaction(function () use ($user, $session, $workflow, $action): array {
            $session = AssistantSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($action === 'open' && $session->status === 'active') {
                if (($workflow['id'] ?? null) === 'setup.initial') {
                    $this->reconcileInitialSetupPosition($user, $session, $workflow);
                } else {
                    $this->skipReadySteps($user, $session, $workflow);
                }
            }
            $index = collect($workflow['steps'])->search(fn (array $step) => $step['id'] === $session->current_step);
            $index = $index === false ? 0 : $index;
            if (in_array($action, ['next', 'complete'], true)) {
                $publicStep = $this->registry->publicWorkflow($workflow, $session->context ?? [])['steps'][$index];
                if (! empty($publicStep['context_missing'])) {
                    throw ValidationException::withMessages(['context' => __('assistant.errors.choose_valid_context')]);
                }
                $prerequisite = $workflow['steps'][$index]['readiness'] ?? null;
                $state = $this->readiness->stateFor($user, $prerequisite);
                if ($state && ! $state['ready']) {
                    throw ValidationException::withMessages(['step' => $state['reason']]);
                }
            }
            if ($action === 'next') {
                if ($index >= count($workflow['steps']) - 1) $session->status = 'completed';
                else $session->current_step = $workflow['steps'][$index + 1]['id'];
            } elseif ($action === 'previous') {
                $session->current_step = $workflow['steps'][max(0, $index - 1)]['id'];
                $session->status = 'active';
            } elseif ($action === 'pause') {
                $session->status = 'paused';
            } elseif ($action === 'restart') {
                $session->current_step = $workflow['steps'][0]['id'];
                $session->status = 'active';
                if (($workflow['id'] ?? null) === 'setup.initial') {
                    $this->reconcileInitialSetupPosition($user, $session, $workflow);
                }
            } elseif (! in_array($action, ['open','complete'], true)) {
                throw ValidationException::withMessages(['action' => __('assistant.errors.invalid_action')]);
            }
            if ($action === 'complete') $session->status = 'completed';
            $session->last_activity_at = now();
            $session->save();
            $this->event($session, $user, $action);
            return $this->payload($user, $session, $workflow);
        }, 3);
    }

    public function cancel(User $user, AssistantSession $session, ?string $reason = null): array
    {
        abort_unless((int) $session->user_id === (int) $user->id, 403);
        $session->update(['status'=>'cancelled','last_activity_at'=>now()]);
        $this->event($session, $user, 'cancel', $reason ? ['reason' => $reason] : []);
        return ['cancelled'=>true];
    }

    public function setContext(User $user, AssistantSession $session, string $key, mixed $value): array
    {
        abort_unless((int) $session->user_id === (int) $user->id, 403);
        $workflow = $this->registry->find($user, $session->workflow_id);
        abort_unless($workflow && (int) $workflow['version'] === (int) $session->workflow_version, 403);
        $definition = $workflow['context'][$key] ?? null;
        if (! is_array($definition) || ($definition['type'] ?? null) !== 'integer' || ! is_string($definition['resolver'] ?? null)) {
            throw ValidationException::withMessages(['key' => __('assistant.errors.context_not_allowed')]);
        }
        return DB::transaction(function () use ($user, $session, $workflow, $key, $value, $definition): array {
            $session = AssistantSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $session->user_id === (int) $user->id, 403);
            abort_unless(in_array($session->status, ['active', 'paused'], true), 409);
            $allowedKeys = array_keys($workflow['context'] ?? []);
            $context = array_intersect_key($session->context ?? [], array_flip($allowedKeys));
            $resolved = $this->contexts->resolve($user, $definition['resolver'], $value, $context);
            $changed = ! array_key_exists($key, $context) || $context[$key] !== $resolved;
            if ($changed) {
                foreach ($workflow['context'] ?? [] as $dependentKey => $dependentDefinition) {
                    if (($dependentDefinition['depends_on'] ?? null) === $key) {
                        unset($context[$dependentKey]);
                    }
                }
            }
            $context[$key] = $resolved;
            $session->context = $context;
            $session->last_activity_at = now();
            $session->save();
            $this->event($session, $user, 'context', ['context_key'=>$key, 'context_id'=>$resolved]);

            return $this->payload($user, $session, $workflow);
        }, 3);
    }

    private function payload(User $user, AssistantSession $session, array $workflow): array
    {
        $public = $this->registry->publicWorkflow($workflow, $session->context ?? []);
        $index = collect($public['steps'])->search(fn (array $step) => $step['id'] === $session->current_step);
        $index = $index === false ? 0 : $index;
        $step = $public['steps'][$index];
        $step['readiness_state'] = $this->readiness->stateFor($user, $step['readiness'] ?? null);
        return [
            'session'=>['id'=>$session->id,'status'=>$session->status,'workflow_id'=>$session->workflow_id,'workflow_version'=>$session->workflow_version],
            'workflow'=>['id'=>$public['id'],'title'=>$public['title'],'version'=>$public['version']],
            'step'=>$step, 'position'=>$index + 1, 'total'=>count($public['steps']),
        ];
    }

    private function skipReadySteps(User $user, AssistantSession $session, array $workflow): void
    {
        $steps = $workflow['steps'] ?? [];
        $index = collect($steps)->search(fn (array $step) => $step['id'] === $session->current_step);
        $index = $index === false ? 0 : $index;

        while ($index < count($steps) - 1) {
            $readiness = $steps[$index]['readiness'] ?? null;
            $state = $this->readiness->stateFor($user, $readiness);
            if (! $readiness || ! $state || ! $state['ready']) {
                break;
            }
            $session->current_step = $steps[++$index]['id'];
        }

        $session->last_activity_at = now();
        $session->save();
    }

    private function reconcileInitialSetupPosition(User $user, AssistantSession $session, array $workflow): void
    {
        $target = null;
        foreach ($workflow['steps'] ?? [] as $step) {
            $readiness = $step['readiness'] ?? null;
            $state = $this->readiness->stateFor($user, $readiness);
            if ($readiness && (! $state || ! $state['ready'])) {
                $target = $step['id'];
                break;
            }
        }

        $target ??= collect($workflow['steps'] ?? [])->last()['id'] ?? $session->current_step;
        if ($session->current_step === $target) return;

        $session->current_step = $target;
        $session->last_activity_at = now();
        $session->save();
    }

    private function event(AssistantSession $session, User $user, string $action, array $metadata = []): void
    {
        $session->events()->create([
            'user_id'=>$user->id, 'workflow_id'=>$session->workflow_id, 'workflow_version'=>$session->workflow_version,
            'step_id'=>$session->current_step, 'action'=>$action, 'metadata'=>array_merge(['route'=>request()->route()?->getName()], $metadata),
        ]);
    }
}
