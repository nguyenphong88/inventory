<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ShippingFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'http://localhost',
            'inventory.shipping_enabled' => true,
        ]);
        URL::forceRootUrl('http://localhost');
    }

    public function test_super_admin_can_open_shipping_page_without_missing_permission_variables(): void
    {
        $response = $this->actingAs($this->user('super_admin'))->get('/shipping');

        $response->assertOk();
        $response->assertViewIs('shipping.index');
        $response->assertViewHas('canCreateShipping', true);
        $response->assertViewHas('canEditShipping', true);
        $response->assertViewHas('canDeleteShipping', true);
    }

    public function test_view_only_user_can_open_page_but_cannot_see_create_form(): void
    {
        $response = $this->actingAs($this->user('admin', ['shipping.view']))->get('/shipping');

        $response->assertOk();
        $response->assertViewHas('canCreateShipping', false);
        $response->assertDontSee('name="tracking_url_template"', false);
    }

    public function test_user_with_create_permission_can_create_shipping_method(): void
    {
        $response = $this->actingAs($this->user('admin', ['shipping.view', 'shipping.create']))
            ->from('/shipping')
            ->post('/shipping', [
                'name' => 'Giao hàng kiểm thử',
                'type' => 'carrier',
                'contact_name' => 'Nhân viên giao hàng',
                'contact_phone' => '0900000000',
                'tracking_url_template' => 'https://example.test/track/{code}',
                'requires_tracking_code' => '1',
                'active' => '1',
            ]);

        $response->assertRedirect('/shipping');
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shipping_methods', [
            'name' => 'Giao hàng kiểm thử',
            'type' => 'carrier',
            'requires_tracking_code' => true,
            'active' => true,
        ]);
    }

    private function user(string $role, array $permissions = []): User
    {
        $suffix = uniqid();
        $user = User::query()->create([
            'name' => 'Shipping '.$role.' '.$suffix,
            'email' => "shipping-$role-$suffix@example.test",
            'password' => 'password',
            'role' => $role,
            'active' => true,
        ]);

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
}
