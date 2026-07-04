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
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $throttleKey = $this->loginThrottleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'IP này đang bị tạm khóa do đăng nhập sai quá nhiều lần. Vui lòng thử lại sau '.ceil($seconds / 60).' phút.',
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
                ->withErrors(['email' => 'Thông tin đăng nhập không đúng. Còn '.$remaining.' lần thử trước khi IP bị khóa 5 phút.'])
                ->onlyInput('email');
        }

        if (! $user->active) {
            RateLimiter::hit($throttleKey, 300);

            return back()
                ->withErrors(['email' => 'Tài khoản đã bị khóa. Vui lòng liên hệ super admin.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $activeSession = $user->active_session_id
            ? DB::table('sessions')->where('id', $user->active_session_id)->first(['id', 'ip_address', 'user_agent', 'last_activity'])
            : null;
        $activeSessionExists = $activeSession
            && (int) $activeSession->last_activity >= now()->subMinutes((int) config('session.lifetime', 30))->timestamp;

        if ($activeSession && ! $activeSessionExists) {
            DB::table('sessions')->where('id', $activeSession->id)->delete();
            LoginSessionRequest::query()->where('user_id', $user->id)->where('status', 'pending')->update(['status' => 'expired', 'resolved_at' => now()]);
            $user->forceFill(['active_session_id' => null])->save();
        }

        $sameClient = $activeSessionExists
            && hash_equals((string) $activeSession->ip_address, (string) $request->ip())
            && hash_equals((string) $activeSession->user_agent, (string) $request->userAgent());

        if ($sameClient) {
            DB::table('sessions')->where('id', $activeSession->id)->delete();
            $activeSessionExists = false;
        }

        if ($activeSessionExists && $user->active_session_id !== $request->session()->getId()) {
            LoginSessionRequest::query()->where('user_id', $user->id)->where('status', 'pending')->update(['status' => 'expired', 'resolved_at' => now()]);
            $loginRequest = LoginSessionRequest::query()->create([
                'user_id' => $user->id,
                'token' => hash('sha256', Str::random(64)),
                'current_session_id' => $user->active_session_id,
                'new_session_id' => $request->session()->getId(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'expires_at' => now()->addSeconds(20),
            ]);
            $request->session()->put(['pending_login_token' => $loginRequest->token, 'pending_login_remember' => $request->boolean('remember')]);

            return redirect()->route('session-conflict.waiting');
        }

        Auth::login($user, $request->boolean('remember'));
        $user->forceFill(['active_session_id' => $request->session()->getId()])->save();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user && $user->active_session_id === $request->session()->getId()) {
            $user->forceFill(['active_session_id' => null])->save();
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function loginThrottleKey(Request $request): string
    {
        return 'login-ip:'.$request->ip();
    }
}
