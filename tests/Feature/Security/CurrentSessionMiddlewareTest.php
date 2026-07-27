<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\EnsureCurrentSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use ReflectionProperty;
use Tests\TestCase;

class CurrentSessionMiddlewareTest extends TestCase
{
    use DatabaseTransactions;

    public function test_old_authenticated_session_cannot_return_after_current_device_logs_out(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->user();
        $request = $this->requestFor($user);
        $this->authenticateAs($user, false);

        $response = app(EnsureCurrentSession::class)->handle($request, fn () => response('allowed'));

        $this->assertTrue($response->isRedirect(route('login')));
        $this->assertGuest();
    }

    public function test_valid_remember_cookie_can_claim_a_new_session_after_old_session_expires(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->user(['active_session_id' => 'expired-session-id']);
        DB::table('users')->where('id', $user->id)->update(['updated_at' => now()->subMinutes(5)]);
        $user->refresh();
        $request = $this->requestFor($user);
        $this->authenticateAs($user, true);

        $response = app(EnsureCurrentSession::class)->handle($request, fn () => response('allowed'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($request->session()->getId(), $user->fresh()->active_session_id);
    }

    public function test_login_with_remember_option_queues_a_persistent_recaller_cookie(): void
    {
        $user = $this->user();
        $recallerName = Auth::guard()->getRecallerName();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route($user->homeRouteName() ?? 'dashboard'));
        $response->assertCookie($recallerName);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    private function requestFor(User $user): Request
    {
        $session = new Store('inventory-test', new ArraySessionHandler(30));
        $session->start();

        $request = Request::create('/protected', 'GET');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    private function authenticateAs(User $user, bool $viaRemember): void
    {
        $guard = Auth::guard();
        $guard->setUser($user);

        $property = new ReflectionProperty($guard, 'viaRemember');
        $property->setValue($guard, $viaRemember);
    }

    private function user(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Session User '.uniqid(),
            'email' => 'session-'.uniqid().'@example.test',
            'password' => 'password',
            'role' => 'employee',
            'active' => true,
        ], $attributes));
    }
}
