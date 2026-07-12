<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationSafetyTest extends TestCase
{
    use DatabaseTransactions;

    private const LOGIN_IP = '127.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        RateLimiter::clear($this->throttleKey());
    }

    protected function tearDown(): void
    {
        RateLimiter::clear($this->throttleKey());

        parent::tearDown();
    }

    public function test_active_account_can_log_in(): void
    {
        $user = $this->user('employee', true);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('inventory.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->active_session_id);
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'ip_address' => self::LOGIN_IP,
            'successful' => true,
        ]);
    }

    public function test_inactive_account_is_rejected_even_with_correct_password(): void
    {
        $user = $this->user('employee', false);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'successful' => false,
        ]);
    }

    public function test_ip_is_locked_for_five_minutes_after_five_failed_logins(): void
    {
        $user = $this->user('employee', true);

        foreach (range(1, 5) as $attempt) {
            $response = $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);

            $response->assertRedirect('/login');
            $response->assertSessionHasErrors('email');
            $this->assertSame($attempt, RateLimiter::attempts($this->throttleKey()));
        }

        $locked = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $locked->assertRedirect('/login');
        $locked->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(RateLimiter::tooManyAttempts($this->throttleKey(), 5));
        $this->assertGreaterThan(0, RateLimiter::availableIn($this->throttleKey()));
        $this->assertLessThanOrEqual(300, RateLimiter::availableIn($this->throttleKey()));
    }

    public function test_ip_lock_expires_after_five_minutes(): void
    {
        $user = $this->user('employee', true);

        $this->travelTo(now()->startOfSecond());
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $this->travel(301)->seconds();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('inventory.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_change_own_email_and_password_without_locking_self(): void
    {
        $user = $this->user('super_admin', true);
        $newEmail = 'updated-'.uniqid().'@example.test';

        $response = $this->actingAs($user)->put('/system/users/'.$user->id, [
            'name' => $user->name,
            'email' => $newEmail,
            'role' => 'super_admin',
            'active' => '0',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame($newEmail, $user->email);
        $this->assertTrue($user->active);
        $this->assertTrue(Hash::check('new-password', $user->password));
    }

    public function test_admin_cannot_create_super_admin_account(): void
    {
        $admin = $this->user('admin', true);
        $email = 'forbidden-super-admin-'.uniqid().'@example.test';

        $response = $this->actingAs($admin)->from('/system/users/create')->post('/system/users', [
            'name' => 'Forbidden Super Admin',
            'email' => $email,
            'role' => 'super_admin',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/system/users/create');
        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_admin_cannot_edit_or_update_super_admin_account(): void
    {
        $admin = $this->user('admin', true);
        $superAdmin = $this->user('super_admin', true);

        $this->actingAs($admin)
            ->get('/system/users/'.$superAdmin->id.'/edit')
            ->assertForbidden();

        $this->actingAs($admin)
            ->put('/system/users/'.$superAdmin->id, [
                'name' => 'Changed by Admin',
                'email' => $superAdmin->email,
                'role' => 'admin',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertForbidden();

        $superAdmin->refresh();
        $this->assertNotSame('Changed by Admin', $superAdmin->name);
        $this->assertSame('super_admin', $superAdmin->role);
    }

    private function user(string $role, bool $active): User
    {
        return User::query()->create([
            'name' => ucfirst(str_replace('_', ' ', $role)).' '.uniqid(),
            'email' => $role.'-'.uniqid().'@example.test',
            'password' => 'password',
            'role' => $role,
            'active' => $active,
        ]);
    }

    private function throttleKey(): string
    {
        return 'login-ip:'.self::LOGIN_IP;
    }
}
