<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\AuthController;
use App\Models\LoginSessionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SessionConflictAndHttpsTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        URL::forceScheme(null);
        RateLimiter::clear('login-ip:127.0.0.1');
        parent::tearDown();
    }

    public function test_fresh_active_session_always_opens_conflict_even_for_same_client(): void
    {
        $user = $this->user(['active_session_id' => 'active-pc-session']);
        $this->sessionRow('active-pc-session', $user, '127.0.0.1', 'Same Browser');

        $response = $this->withHeader('User-Agent', 'Same Browser')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('session-conflict.waiting'));
        $this->assertGuest();
        $this->assertSame('active-pc-session', $user->fresh()->active_session_id);
        $this->assertDatabaseHas('login_session_requests', [
            'user_id' => $user->id,
            'current_session_id' => 'active-pc-session',
            'status' => 'pending',
        ]);
    }

    public function test_stale_session_is_claimed_under_lock_without_conflict(): void
    {
        $user = $this->user(['active_session_id' => 'stale-session']);
        DB::table('users')->where('id', $user->id)->update(['updated_at' => now()->subMinutes(5)]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route($user->homeRouteName() ?? 'dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame('stale-session', $user->fresh()->active_session_id);
        $this->assertDatabaseMissing('login_session_requests', [
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
    }

    public function test_recent_unpersisted_claim_is_not_stolen_by_concurrent_login(): void
    {
        $user = $this->user(['active_session_id' => 'claim-being-persisted']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('session-conflict.waiting'));
        $this->assertGuest();
        $this->assertSame('claim-being-persisted', $user->fresh()->active_session_id);
    }

    public function test_logout_expires_pending_takeover_and_clears_its_claim(): void
    {
        $user = $this->user();
        $session = new Store('logout-race-test', new ArraySessionHandler(30));
        $session->start();
        $sessionId = $session->getId();
        $user->forceFill(['active_session_id' => $sessionId])->save();
        $loginRequest = LoginSessionRequest::query()->create([
            'user_id' => $user->id,
            'token' => hash('sha256', 'logout-race-'.uniqid()),
            'current_session_id' => $sessionId,
            'new_session_id' => 'pending-mobile-session',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mobile Browser',
            'expires_at' => now()->addSeconds(20),
        ]);

        $request = Request::create('/logout', 'POST');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);
        Auth::guard()->setUser($user);
        $response = app(AuthController::class)->logout($request);
        $this->assertTrue($response->isRedirect(route('login')));

        $this->assertGuest();
        $this->assertNull($user->fresh()->active_session_id);
        $this->assertSame('expired', $loginRequest->fresh()->status);
    }

    public function test_https_redirect_uses_canonical_host_and_secure_response_sets_hsts(): void
    {
        config([
            'app.url' => 'https://inventory.example.com',
            'session.secure' => true,
        ]);

        $this->withServerVariables([
            'HTTP_HOST' => 'attacker.example.net',
            'REMOTE_ADDR' => '10.0.0.10',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('http://inventory.example.com/login')
            ->assertStatus(308)
            ->assertRedirect('https://inventory.example.com/login');

        $secure = $this->withServerVariables([
            'HTTP_HOST' => 'inventory.example.com',
            'HTTPS' => 'on',
            'SERVER_PORT' => '443',
        ])->get('https://inventory.example.com/login');

        $secure->assertOk();
        $this->assertSame('max-age=31536000', $secure->headers->get('Strict-Transport-Security'));

        $user = $this->user();
        $login = $this->withServerVariables([
            'HTTP_HOST' => 'inventory.example.com',
            'HTTPS' => 'on',
            'SERVER_PORT' => '443',
        ])->post('https://inventory.example.com/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $login->assertRedirect();
        $this->assertStringStartsWith('https://', (string) $login->headers->get('Location'));
    }

    public function test_direct_credential_login_rotates_old_remember_token(): void
    {
        $user = $this->user();
        $user->forceFill(['remember_token' => 'old-remember-token'])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route($user->homeRouteName() ?? 'dashboard'));

        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);
    }

    public function test_direct_login_tracks_the_final_authenticated_session_id(): void
    {
        $user = $this->user();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route($user->homeRouteName() ?? 'dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(session()->getId(), $user->fresh()->active_session_id);
    }

    public function test_approved_takeover_rotates_old_remember_token(): void
    {
        $user = $this->user();
        $session = new Store('takeover-token-rotation', new ArraySessionHandler(30));
        $session->start();
        $currentSessionId = $session->getId();
        $user->forceFill([
            'active_session_id' => $currentSessionId,
            'remember_token' => 'old-remember-token',
        ])->save();
        $loginRequest = LoginSessionRequest::query()->create([
            'user_id' => $user->id,
            'token' => hash('sha256', 'takeover-token-'.uniqid()),
            'current_session_id' => $currentSessionId,
            'new_session_id' => 'new-mobile-session',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mobile Browser',
            'status' => 'pending',
            'expires_at' => now()->addSeconds(20),
        ]);

        $request = Request::create('/session-conflict/'.$loginRequest->id.'/approve', 'POST');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);
        Auth::guard()->setUser($user);
        $response = app(\App\Http\Controllers\SessionConflictController::class)
            ->approve($request, $loginRequest);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('approved', $loginRequest->fresh()->status);
        $this->assertSame('new-mobile-session', $user->fresh()->active_session_id);
        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);
    }

    public function test_logout_does_not_clear_an_already_approved_new_session(): void
    {
        $user = $this->user(['active_session_id' => 'approved-mobile-session']);
        $session = new Store('approved-logout-race', new ArraySessionHandler(30));
        $session->start();
        $currentSessionId = $session->getId();
        $loginRequest = LoginSessionRequest::query()->create([
            'user_id' => $user->id,
            'token' => hash('sha256', 'approved-race-'.uniqid()),
            'current_session_id' => $currentSessionId,
            'new_session_id' => 'approved-mobile-session',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mobile Browser',
            'status' => 'approved',
            'expires_at' => now()->addSeconds(20),
            'resolved_at' => now(),
        ]);

        $request = Request::create('/logout', 'POST');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);
        Auth::guard()->setUser($user);
        app(AuthController::class)->logout($request);

        $this->assertSame('approved-mobile-session', $user->fresh()->active_session_id);
        $this->assertSame('approved', $loginRequest->fresh()->status);
    }

    private function user(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Session Conflict User '.uniqid(),
            'email' => 'session-conflict-'.uniqid().'@example.test',
            'password' => 'password',
            'role' => 'employee',
            'active' => true,
        ], $attributes));
    }

    private function sessionRow(
        string $id,
        User $user,
        string $ip,
        string $userAgent,
    ): void {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }
}
