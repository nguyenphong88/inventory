<?php

namespace App\Http\Controllers;

use App\Models\LoginSessionRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        if ($token = $request->session()->pull('pending_login_token')) {
            LoginSessionRequest::query()
                ->where('token', $token)
                ->where('status', 'pending')
                ->update(['status' => 'expired', 'resolved_at' => now()]);
            $request->session()->forget('pending_login_remember');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $this->localQuickLoginCredentials($request)
            ?? $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $throttleKey = $this->loginThrottleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('ui.auth.ip_locked', ['minutes' => ceil($seconds / 60)]),
            ]);
        }

        $successful = Auth::validate($credentials);
        $user = $successful ? User::query()->where('email', $credentials['email'])->first() : null;

        DB::table('login_logs')->insert([
            'user_id' => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'successful' => $successful && (bool) $user?->active,
            'logged_in_at' => now(),
        ]);

        if (! $successful || ! $user) {
            RateLimiter::hit($throttleKey, 300);
            $remaining = RateLimiter::remaining($throttleKey, 5);

            return back()
                ->withErrors(['email' => __('ui.auth.invalid_credentials', ['remaining' => $remaining])])
                ->onlyInput('email');
        }

        if (! $user->active) {
            RateLimiter::hit($throttleKey, 300);

            return back()
                ->withErrors(['email' => __('ui.auth.account_locked')])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $claim = DB::transaction(function () use ($user, $request): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $activeSessionId = (string) ($lockedUser->active_session_id ?? '');
            $activeSession = $activeSessionId !== ''
                ? DB::table('sessions')->where('id', $activeSessionId)->first(['id', 'last_activity'])
                : null;
            $activeSessionIsFresh = $activeSession
                && (int) $activeSession->last_activity >= now()->subMinutes((int) config('session.lifetime', 30))->timestamp;
            $unpersistedClaimIsFresh = $activeSessionId !== ''
                && ! $activeSession
                && $lockedUser->updated_at?->greaterThanOrEqualTo(now()->subMinute());

            if ($activeSessionId !== '' && ! $activeSessionIsFresh && ! $unpersistedClaimIsFresh) {
                DB::table('sessions')->where('id', $activeSessionId)->delete();
                LoginSessionRequest::query()
                    ->where('user_id', $lockedUser->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'expired', 'resolved_at' => now()]);
                $lockedUser->forceFill(['active_session_id' => null])->save();
                $activeSessionId = '';
            }

            if ($activeSessionId !== '' && $activeSessionId !== $request->session()->getId()) {
                LoginSessionRequest::query()
                    ->where('user_id', $lockedUser->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'expired', 'resolved_at' => now()]);
                $loginRequest = LoginSessionRequest::query()->create([
                    'user_id' => $lockedUser->id,
                    'token' => hash('sha256', Str::random(64)),
                    'current_session_id' => $activeSessionId,
                    'new_session_id' => $request->session()->getId(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'expires_at' => now()->addSeconds(20),
                ]);

                return ['user' => $lockedUser, 'login_request' => $loginRequest];
            }

            $lockedUser->forceFill([
                'active_session_id' => $request->session()->getId(),
                'remember_token' => Str::random(60),
            ])->save();

            return ['user' => $lockedUser, 'login_request' => null];
        }, 3);
        $user = $claim['user'];
        $loginRequest = $claim['login_request'];
        if ($loginRequest) {
            $request->session()->put(['pending_login_token' => $loginRequest->token, 'pending_login_remember' => $request->boolean('remember')]);

            return redirect()->route('session-conflict.waiting');
        }

        $claimedSessionId = $request->session()->getId();
        Auth::login($user, $request->boolean('remember'));
        $authenticatedSessionId = $request->session()->getId();

        if (! hash_equals($claimedSessionId, $authenticatedSessionId)) {
            DB::transaction(function () use ($user, $claimedSessionId, $authenticatedSessionId): void {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

                if (hash_equals((string) ($lockedUser->active_session_id ?? ''), $claimedSessionId)) {
                    $lockedUser->forceFill(['active_session_id' => $authenticatedSessionId])->save();
                }
            }, 3);
        }

        return $this->redirectAfterLogin($request, $user);
    }

    private function localQuickLoginCredentials(Request $request): ?array
    {
        $account = (string) $request->input('local_quick_account', '');
        if ($account === '') {
            return null;
        }

        $enabled = config('inventory.local_quick_login_enabled')
            && in_array($request->getHost(), ['localhost', '127.0.0.1'], true);
        $password = (string) config('inventory.local_quick_login_password');
        $allowed = [
            'admin@inventory.local', 'manager@inventory.local', 'warehouse@inventory.local',
            'accounting@inventory.local', 'sales@inventory.local', 'warranty@inventory.local',
        ];

        abort_unless($enabled && $password !== '' && in_array($account, $allowed, true), 403, __('ui.errors.forbidden'));

        return ['email' => $account, 'password' => $password];
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            DB::transaction(function () use ($user, $request): void {
                $sessionId = $request->session()->getId();
                $requests = LoginSessionRequest::query()
                    ->where('user_id', $user->getKey())
                    ->where('current_session_id', $sessionId)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->get();
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
                if (hash_equals((string) ($lockedUser->active_session_id ?? ''), $sessionId)) {
                    $lockedUser->forceFill(['active_session_id' => null])->save();
                }
                LoginSessionRequest::query()
                    ->whereKey($requests->modelKeys())
                    ->update(['status' => 'expired', 'resolved_at' => now()]);
            }, 3);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectAfterLogin(Request $request, User $user): RedirectResponse
    {
        $intended = $request->session()->pull('url.intended');
        $allowedRoutes = [
            'dashboard' => ['dashboard', 'view'],
            'products.index' => ['products', 'view'],
            'partners.index' => ['partners', 'view'],
            'documents.purchase.index' => ['purchase', 'view'],
            'documents.sale.index' => ['sale', 'view'],
            'documents.quotation.index' => ['quotation', 'view'],
            'inventory.index' => ['inventory', 'view'],
            'warranty-cases.index' => ['warranty_cases', 'view'],
            'accounting.index' => ['accounting', 'view'],
            'settings.edit' => ['settings', 'view'],
            'users.index' => ['users', 'view'],
            'guide.index' => null,
        ];

        if (is_string($intended) && $intended !== '') {
            foreach ($allowedRoutes as $routeName => $permission) {
                if ($this->sameInternalDestination($intended, route($routeName))
                    && ($permission === null || $user->canDo($permission[0], $permission[1]))) {
                    return redirect()->to($intended);
                }
            }
        }

        return redirect()->route($user->homeRouteName() ?? 'dashboard');
    }

    private function sameInternalDestination(string $intended, string $expected): bool
    {
        $target = parse_url($intended);
        $candidate = parse_url($expected);
        if ($target === false || $candidate === false) {
            return false;
        }

        if (isset($target['host'])
            && (strcasecmp((string) $target['host'], (string) ($candidate['host'] ?? '')) !== 0
                || strcasecmp((string) ($target['scheme'] ?? ''), (string) ($candidate['scheme'] ?? '')) !== 0
                || (int) ($target['port'] ?? 0) !== (int) ($candidate['port'] ?? 0))) {
            return false;
        }

        return rtrim((string) ($target['path'] ?? ''), '/')
            === rtrim((string) ($candidate['path'] ?? ''), '/');
    }

    private function loginThrottleKey(Request $request): string
    {
        return 'login-ip:' . $request->ip();
    }
}
