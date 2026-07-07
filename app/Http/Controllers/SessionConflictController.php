<?php

namespace App\Http\Controllers;

use App\Models\LoginSessionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SessionConflictController extends Controller
{
    public function waiting(Request $request)
    {
        abort_unless($request->session()->has('pending_login_token'), 404);
        return view('auth.session-waiting');
    }

    public function pending(Request $request): JsonResponse
    {
        $loginRequest = LoginSessionRequest::query()
            ->where('user_id', $request->user()->id)
            ->where('current_session_id', $request->session()->getId())
            ->where('status', 'pending')
            ->latest('id')
            ->first();
        if (! $loginRequest) return response()->json(['pending' => false]);
        return response()->json([
            'pending' => true,
            'id' => $loginRequest->id,
            'ip' => $loginRequest->ip_address,
            'user_agent' => $loginRequest->user_agent,
            'remaining' => $this->remainingSeconds($loginRequest),
        ]);
    }

    public function approve(Request $request, LoginSessionRequest $loginRequest): JsonResponse
    {
        $this->guardCurrent($request, $loginRequest);
        $this->resolve($loginRequest, 'approved');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['approved' => true, 'redirect' => route('login')]);
    }

    public function reject(Request $request, LoginSessionRequest $loginRequest): JsonResponse
    {
        $this->guardCurrent($request, $loginRequest);
        $this->resolve($loginRequest, 'rejected');
        return response()->json(['rejected' => true]);
    }

    public function status(Request $request): JsonResponse
    {
        $token = (string) $request->session()->get('pending_login_token');
        $loginRequest = LoginSessionRequest::query()->where('token', $token)->first();
        if (! $loginRequest) return response()->json(['status' => 'expired']);
        if ($loginRequest->status === 'pending' && $loginRequest->expires_at->isPast()) {
            $this->resolve($loginRequest, 'approved');
            $loginRequest->refresh();
        }
        if ($loginRequest->status === 'approved') {
            abort_unless($loginRequest->new_session_id === $request->session()->getId(), 403);
            Auth::loginUsingId($loginRequest->user_id, (bool) $request->session()->pull('pending_login_remember', false));
            $user = $request->user();
            $user->forceFill(['active_session_id' => $request->session()->getId()])->save();
            $request->session()->forget('pending_login_token');
            return response()->json(['status' => 'approved', 'redirect' => route($user->homeRouteName() ?? 'dashboard')]);
        }
        if (in_array($loginRequest->status, ['rejected', 'expired'], true)) {
            $request->session()->forget(['pending_login_token', 'pending_login_remember']);
        }
        return response()->json(['status' => $loginRequest->status, 'remaining' => $this->remainingSeconds($loginRequest)]);
    }

    private function guardCurrent(Request $request, LoginSessionRequest $loginRequest): void
    {
        abort_unless((int) $loginRequest->user_id === (int) $request->user()->id, 403);
        abort_unless($loginRequest->current_session_id === $request->session()->getId(), 403);
        abort_unless($loginRequest->status === 'pending', 409);
    }

    private function resolve(LoginSessionRequest $loginRequest, string $status): void
    {
        DB::transaction(function () use ($loginRequest, $status): void {
            $loginRequest = LoginSessionRequest::query()->lockForUpdate()->findOrFail($loginRequest->id);
            if ($loginRequest->status !== 'pending') return;
            $loginRequest->update(['status' => $status, 'resolved_at' => now()]);
            if ($status === 'approved') {
                $loginRequest->user()->update(['active_session_id' => $loginRequest->new_session_id]);
            }
        });
    }

    private function remainingSeconds(LoginSessionRequest $loginRequest): int
    {
        return max(0, (int) ceil(now()->diffInSeconds($loginRequest->expires_at, false)));
    }
}
