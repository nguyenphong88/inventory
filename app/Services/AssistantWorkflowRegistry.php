<?php

namespace App\Services;

use App\Assistant\Contracts\WorkflowProvider;
use App\Assistant\Providers\InventoryWorkflowProvider;
use App\Assistant\Providers\SalesWorkflowProvider;
use App\Assistant\Providers\SetupWorkflowProvider;
use App\Assistant\Providers\WarrantyWorkflowProvider;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;

class AssistantWorkflowRegistry
{
    /** @var array<int, WorkflowProvider> */
    private array $providers;

    public function __construct(?array $providers = null)
    {
        $this->providers = $providers ?? [
            app(SetupWorkflowProvider::class), app(InventoryWorkflowProvider::class),
            app(SalesWorkflowProvider::class), app(WarrantyWorkflowProvider::class),
        ];
    }

    public function allowed(User $user): array
    {
        return collect($this->providers)
            ->flatMap(fn (WorkflowProvider $provider) => $provider->workflows($user))
            ->filter(fn (array $workflow) => collect($workflow['steps'])->every(fn (array $step) => $this->stepAllowed($user, $step)))
            ->values()->all();
    }

    public function find(User $user, string $workflowId): ?array
    {
        return collect($this->allowed($user))->firstWhere('id', $workflowId);
    }

    public function suggestions(User $user, ?string $intent = null, ?string $routeName = null): array
    {
        $workflows = collect($this->allowed($user));
        $needle = $this->normalize($intent ?? '');
        if ($needle !== '') {
            $workflows = $workflows->map(function (array $workflow) use ($needle): array {
                $haystacks = array_merge([$workflow['title'], $workflow['description']], $workflow['intents']);
                $normalizedIntents = collect($workflow['intents'])->map(fn (string $value): string => $this->normalize($value));
                $score = collect($haystacks)->max(function (string $value) use ($needle): int {
                    $candidate = $this->normalize($value);
                    if (str_contains($candidate, $needle) || str_contains($needle, $candidate)) return 100;
                    return count(array_intersect(explode(' ', $needle), explode(' ', $candidate))) * 10;
                });
                $workflow['_score'] = $score;
                $workflow['intent_exact'] = $normalizedIntents->contains($needle);
                return $workflow;
            })->sortByDesc('_score');
        } elseif ($routeName) {
            $workflows = $workflows->sortByDesc(fn (array $workflow) => collect($workflow['steps'])->contains('route', $routeName) ? 1 : 0);
        }

        return $workflows->take(5)->map(fn (array $workflow) => $this->publicWorkflow($workflow))->values()->all();
    }

    public function publicWorkflow(array $workflow, array $context = []): array
    {
        unset($workflow['intents'], $workflow['_score'], $workflow['context'], $workflow['context_start_step']);
        $workflow['steps'] = collect($workflow['steps'])->map(function (array $step) use ($context): array {
            $missing = collect($step['context_required'] ?? [])->filter(
                fn (string $key) => ! array_key_exists($key, $context)
            )->values();
            $params = $step['params'] ?? [];
            foreach ($step['context_params'] ?? [] as $routeParameter => $contextKey) {
                if (array_key_exists($contextKey, $context)) {
                    $params[$routeParameter] = $context[$contextKey];
                }
            }
            $step['url'] = $missing->isEmpty() && $this->routeSupportsGet($step['route'])
                ? route($step['route'], $params)
                : null;
            $step['available'] = $step['url'] !== null;
            $step['context_missing'] = $missing->all();
            unset($step['module'], $step['action'], $step['params'], $step['context_params'], $step['context_required']);
            return $step;
        })->values()->all();
        return $this->localizeForPresentation($workflow);
    }

    /**
     * Workflow identifiers, selectors, permission checks and intent aliases are
     * deliberately kept in their canonical form.  Only the text shown to the
     * person using the Assistant is localized at the presentation boundary.
     */
    private function localizeForPresentation(array $workflow): array
    {
        $catalogue = trans('assistant.workflows');
        $localized = is_array($catalogue) ? ($catalogue[$workflow['id']] ?? []) : [];
        $workflow['title'] = $this->displayText($localized['title'] ?? null, $workflow['title'], 'Guided workflow');
        $workflow['description'] = $this->displayText($localized['description'] ?? null, $workflow['description'], 'Follow each highlighted step. The Assistant never submits a form for you.');
        $workflow['steps'] = collect($workflow['steps'])->map(function (array $step) use ($localized): array {
            $stepLocalized = $localized['steps'][$step['id']] ?? [];
            $step['title'] = $this->displayText($stepLocalized['title'] ?? null, $step['title'], 'Guided step: '.$step['id']);
            $step['body'] = $this->displayText($stepLocalized['body'] ?? null, $step['body'], 'Complete the highlighted field, review the information, then continue when you are ready.');

            return $step;
        })->values()->all();

        return $workflow;
    }

    private function displayText(mixed $translated, string $fallback, string $englishFallback): string
    {
        if (is_string($translated) && $translated !== '') {
            return $translated;
        }

        return app()->getLocale() === 'en' ? $englishFallback : $fallback;
    }

    private function stepAllowed(User $user, array $step): bool
    {
        return $this->routeSupportsGet($step['route']) && $user->canDo($step['module'], $step['action']);
    }

    private function routeSupportsGet(string $name): bool
    {
        $route = Route::getRoutes()->getByName($name);

        return $route !== null && in_array('GET', $route->methods(), true);
    }

    private function normalize(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii($value))) ?? '');
    }
}
