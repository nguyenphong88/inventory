<?php

namespace App\Http\Controllers;

use App\Models\AssistantSession;
use App\Services\AssistantReadinessService;
use App\Services\AssistantSessionService;
use App\Services\AssistantWorkflowRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function setup(Request $request, AssistantReadinessService $readiness): View
    {
        abort_unless($request->user()?->isAdmin() && $request->user()->canDo('settings', 'view'), 403);
        $report = $readiness->report($request->user());
        $report['states'] = collect($report['states'])->map(function (array $state): array {
            $state['url'] = route($state['route'], $state['params'] ?? []);
            return $state;
        })->all();
        return view('assistant.setup', compact('report'));
    }

    public function intents(Request $request, AssistantWorkflowRegistry $registry): JsonResponse
    {
        $data = $request->validate(['q'=>'nullable|string|max:160','route'=>'nullable|string|max:160']);
        return response()->json(['workflows'=>$registry->suggestions($request->user(), $data['q'] ?? null, $data['route'] ?? null)]);
    }

    public function readiness(Request $request, AssistantReadinessService $readiness): JsonResponse
    {
        return response()->json($readiness->report($request->user()));
    }

    public function start(Request $request, AssistantSessionService $sessions): JsonResponse
    {
        $data = $request->validate(['workflow_id'=>'required|string|max:100','restart'=>'sometimes|boolean']);
        return response()->json($sessions->start($request->user(), $data['workflow_id'], (bool)($data['restart'] ?? false)));
    }

    public function startWithContext(Request $request, AssistantSessionService $sessions): JsonResponse
    {
        $data = $request->validate([
            'workflow_id' => 'required|string|max:100',
            'key' => 'required|string|max:80',
            'value' => 'required',
            'restart' => 'sometimes|boolean',
        ]);

        return response()->json($sessions->startWithContext(
            $request->user(), $data['workflow_id'], $data['key'], $data['value'], (bool) ($data['restart'] ?? false)
        ));
    }

    public function show(Request $request, AssistantSession $assistantSession, AssistantSessionService $sessions): JsonResponse
    {
        return response()->json($sessions->show($request->user(), $assistantSession));
    }

    public function move(Request $request, AssistantSession $assistantSession, AssistantSessionService $sessions): JsonResponse
    {
        $data = $request->validate(['action'=>'required|in:next,previous,pause,restart,open,complete']);
        return response()->json($sessions->move($request->user(), $assistantSession, $data['action']));
    }

    public function cancel(Request $request, AssistantSession $assistantSession, AssistantSessionService $sessions): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'in:new_session']]);

        return response()->json($sessions->cancel($request->user(), $assistantSession, $data['reason'] ?? null));
    }

    public function context(Request $request, AssistantSession $assistantSession, AssistantSessionService $sessions): JsonResponse
    {
        $data = $request->validate(['key'=>'required|string|max:80','value'=>'required']);

        return response()->json($sessions->setContext($request->user(), $assistantSession, $data['key'], $data['value']));
    }
}
