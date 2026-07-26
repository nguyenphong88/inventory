<?php

namespace Tests\Feature\Security;

use App\Models\Partner;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ModulePermissionFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    public function test_super_admin_can_access_every_partner_action_without_explicit_permissions(): void
    {
        $superAdmin = $this->user('super_admin');

        $this->actingAs($superAdmin)->get('/partners')->assertOk();
        $this->actingAs($superAdmin)->get('/partners/create')->assertOk();

        $editable = $this->partner();
        $this->actingAs($superAdmin)->get('/partners/'.$editable->getKey().'/edit')->assertOk();
        $this->actingAs($superAdmin)->put('/partners/'.$editable->getKey(), $this->partnerPayload('Updated by super admin'))
            ->assertRedirect(route('partners.index'));

        $deletable = $this->partner();
        $this->actingAs($superAdmin)->delete('/partners/'.$deletable->getKey())->assertRedirect();
        $this->assertDatabaseMissing('partners', ['id' => $deletable->getKey()]);
    }

    public function test_role_defaults_apply_when_user_has_no_explicit_permissions(): void
    {
        $admin = $this->user('admin');
        $employee = $this->user('employee');
        $accountant = $this->user('accountant');
        $technician = $this->user('technician');
        $warranty = $this->user('warranty');

        $this->assertTrue($admin->canDo('partners', 'delete'));
        $this->assertTrue($employee->canDo('inventory', 'view'));
        $this->assertFalse($employee->canDo('settings', 'edit'));
        $this->assertTrue($accountant->canDo('accounting', 'edit'));
        $this->assertFalse($accountant->canDo('sale', 'create'));
        $this->assertTrue($technician->canDo('equipment', 'edit'));
        $this->assertFalse($technician->canDo('accounting', 'view'));
        $this->assertTrue($warranty->canDo('warranty_cases', 'edit'));
        $this->assertFalse($warranty->canDo('equipment', 'create'));
    }

    public function test_super_admin_can_save_exact_custom_permissions_including_an_empty_set(): void
    {
        $actor = $this->user('super_admin');
        $target = $this->user('super_admin');
        $payload = [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'super_admin',
            'active' => '1',
            'password' => '',
            'password_confirmation' => '',
            'permissions' => ['inventory.view'],
        ];

        $this->actingAs($actor)->put('/system/users/'.$target->getKey(), $payload)->assertRedirect('/system/users');

        $target->refresh()->load('permissions');
        $this->assertSame(['inventory.view'], $target->permissionKeys());
        $this->assertTrue($target->canDo('inventory', 'view'));
        $this->assertFalse($target->canDo('partners', 'view'));

        $payload['permissions'] = [];
        $this->actingAs($actor)->put('/system/users/'.$target->getKey(), $payload)->assertRedirect('/system/users');

        $target->refresh()->load('permissions');
        $this->assertTrue($target->hasCustomPermissions());
        $this->assertSame([], $target->permissionKeys());
        $this->assertFalse($target->canDo('inventory', 'view'));
    }

    public function test_super_admin_user_form_exposes_business_roles_and_applies_role_presets(): void
    {
        $superAdmin = $this->user('super_admin');

        $this->actingAs($superAdmin)->get('/system/users/create')
            ->assertOk()
            ->assertSee('value="accountant"', false)
            ->assertSee('value="technician"', false)
            ->assertSee('value="warranty"', false)
            ->assertSee('const presets =', false)
            ->assertSee('input.checked = selected.has(input.value)', false);
    }

    public function test_admin_and_employee_are_forbidden_when_module_action_permission_is_missing(): void
    {
        foreach (['admin', 'employee'] as $role) {
            $user = $this->user($role, ['inventory.view']);
            $partner = $this->partner();

            $this->actingAs($user)->get('/partners')->assertForbidden();
            $this->actingAs($user)->get('/partners/create')->assertForbidden();
            $this->actingAs($user)->put('/partners/'.$partner->getKey(), $this->partnerPayload('Forbidden update'))
                ->assertForbidden();
            $this->actingAs($user)->delete('/partners/'.$partner->getKey())->assertForbidden();

            $this->assertDatabaseHas('partners', ['id' => $partner->getKey()]);
        }
    }

    public function test_partner_view_create_edit_and_delete_permissions_are_independent(): void
    {
        $viewOnly = $this->user('admin', ['partners.view']);
        $this->actingAs($viewOnly)->get('/partners')->assertOk();
        $this->actingAs($viewOnly)->get('/partners/create')->assertForbidden();

        $createOnly = $this->user('admin', ['partners.create']);
        $this->actingAs($createOnly)->get('/partners')->assertForbidden();
        $this->actingAs($createOnly)->get('/partners/create')->assertOk();
        $this->actingAs($createOnly)->post('/partners', $this->partnerPayload('Created with create permission'))
            ->assertRedirect(route('partners.index'));
        $this->assertDatabaseHas('partners', ['name' => 'Created with create permission']);

        $editOnly = $this->user('admin', ['partners.edit']);
        $editable = $this->partner();
        $this->actingAs($editOnly)->get('/partners/'.$editable->getKey().'/edit')->assertOk();
        $this->actingAs($editOnly)->put('/partners/'.$editable->getKey(), $this->partnerPayload('Edited with edit permission'))
            ->assertRedirect(route('partners.index'));
        $this->actingAs($editOnly)->delete('/partners/'.$editable->getKey())->assertForbidden();
        $this->assertDatabaseHas('partners', [
            'id' => $editable->getKey(),
            'name' => 'Edited with edit permission',
        ]);

        $deleteOnly = $this->user('admin', ['partners.delete']);
        $deletable = $this->partner();
        $this->actingAs($deleteOnly)->get('/partners')->assertForbidden();
        $this->actingAs($deleteOnly)->delete('/partners/'.$deletable->getKey())->assertRedirect();
        $this->assertDatabaseMissing('partners', ['id' => $deletable->getKey()]);
    }

    public function test_employee_cannot_execute_delete_route_even_with_delete_permission(): void
    {
        $employee = $this->user('employee', ['partners.delete']);
        $partner = $this->partner();

        $this->actingAs($employee)->delete('/partners/'.$partner->getKey())->assertForbidden();

        $this->assertDatabaseHas('partners', ['id' => $partner->getKey()]);
    }

    public function test_only_super_admin_can_inspect_or_apply_system_patches(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/system/updates/inspect')->assertForbidden();
        $this->actingAs($admin)->post('/system/updates/apply')->assertForbidden();

        $superAdmin = $this->user('super_admin');
        $this->actingAs($superAdmin)->post('/system/updates/inspect')
            ->assertSessionHasErrors('patch');
        $this->actingAs($superAdmin)->post('/system/updates/apply')
            ->assertSessionHasErrors(['patch_id', 'current_password', 'backup_confirmed', 'confirmation_text']);
    }

    public function test_admin_cannot_edit_update_or_create_super_admin_accounts(): void
    {
        $admin = $this->user('admin', ['users.create', 'users.edit']);
        $superAdmin = $this->user('super_admin');

        $this->actingAs($admin)->get('/system/users/'.$superAdmin->getKey().'/edit')->assertForbidden();
        $this->actingAs($admin)->put('/system/users/'.$superAdmin->getKey(), $this->userPayload('super_admin'))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->from('/system/users/create')
            ->post('/system/users', $this->userPayload('super_admin'));

        $response->assertRedirect('/system/users/create')->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'permission-created@example.test']);
    }

    private function user(string $role, array $permissions = []): User
    {
        $suffix = uniqid();
        $storedRole = in_array($role, ['accountant', 'technician', 'warranty'], true) ? 'employee' : $role;
        $user = User::query()->create([
            'name' => 'Permission '.$role.' '.$suffix,
            'email' => "permission-$role-$suffix@example.test",
            'password' => 'password',
            'role' => $storedRole,
            'active' => true,
        ]);

        if ($storedRole !== $role) {
            UserPermission::query()->create([
                'user_id' => $user->getKey(),
                'module' => '__role__',
                'action' => $role,
            ]);
        }

        foreach ($permissions as $permission) {
            [$module, $action] = explode('.', $permission, 2);
            UserPermission::query()->create([
                'user_id' => $user->getKey(),
                'module' => $module,
                'action' => $action,
            ]);
        }

        return $user->load('permissions');
    }

    private function partner(): Partner
    {
        $suffix = uniqid();

        return Partner::query()->create([
            'role' => 'both',
            'type' => 'individual',
            'name' => 'Permission Partner '.$suffix,
            'phone' => '0'.substr(str_pad((string) random_int(1, 999999999), 9, '0', STR_PAD_LEFT), -9),
            'address' => 'Permission test address',
        ]);
    }

    private function partnerPayload(string $name): array
    {
        return [
            'role' => 'both',
            'type' => 'individual',
            'name' => $name,
            'phone' => '0900000000',
            'address' => 'Permission test address',
        ];
    }

    private function userPayload(string $role): array
    {
        return [
            'name' => 'Permission Created User',
            'email' => 'permission-created@example.test',
            'role' => $role,
            'active' => '1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'permissions' => ['inventory.view'],
        ];
    }
}
