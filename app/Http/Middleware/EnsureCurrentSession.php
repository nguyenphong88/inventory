<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->active) {
            return $this->terminateSession($request, __('ui.session.inactive_account'));
        }

        if (! $user) {
            return $next($request);
        }

        $currentSessionId = $request->session()->getId();
        $activeSessionId = (string) ($user->active_session_id ?? '');

        if (Auth::viaRemember() && $activeSessionId !== $currentSessionId) {
            $activeSessionId = DB::transaction(function () use ($user, $currentSessionId): string {
                $lockedUser = $user->newQuery()->lockForUpdate()->find($user->getKey());
                $lockedActiveSessionId = (string) ($lockedUser?->active_session_id ?? '');
                $activeSessionIsFresh = $lockedActiveSessionId !== ''
                    && DB::table('sessions')
                        ->where('id', $lockedActiveSessionId)
                        ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime', 30))->timestamp)
                        ->exists();
                $unpersistedClaimIsFresh = $lockedActiveSessionId !== ''
                    && ! DB::table('sessions')->where('id', $lockedActiveSessionId)->exists()
                    && $lockedUser?->updated_at?->greaterThanOrEqualTo(now()->subMinute());

                if ($activeSessionIsFresh || $unpersistedClaimIsFresh || ! $lockedUser) {
                    return $lockedActiveSessionId;
                }

                if ($lockedActiveSessionId !== '') {
                    DB::table('sessions')->where('id', $lockedActiveSessionId)->delete();
                }

                $lockedUser->forceFill(['active_session_id' => $currentSessionId])->save();

                return $currentSessionId;
            });
        }

        $missingProductionSessionClaim = $activeSessionId === '' && config('session.driver') === 'database';
        if ($missingProductionSessionClaim || ($activeSessionId !== '' && ! hash_equals($activeSessionId, $currentSessionId))) {
            return $this->terminateSession(
                $request,
                __('ui.session.logged_in_elsewhere'),
                $activeSessionId !== ''
            );
        }

        return $next($request);
    }

    private function terminateSession(Request $request, string $message, bool $preserveRememberToken = false): Response
    {
        if ($preserveRememberToken) {
            Auth::guard()->logoutCurrentDevice();
        } else {
            Auth::logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
