<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use App\Models\User;
use App\Models\UserPermission;
use App\Services\SupplierReturnService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryReturnAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_and_store_use_create_permission(): void
    {
        $fixture = $this->fixture();
        $creator = $this->user('employee', ['purchase.create']);
        $viewer = $this->user('employee', ['purchase.view']);

        $this->actingAs($creator)
            ->get(route('inventory-returns.create', ['supplier', $fixture['document']]))
            ->assertOk();
        $this->actingAs($creator)
            ->post(route('inventory-returns.store', ['supplier', $fixture['document']]), [])
            ->assertSessionHasErrors('return_date');

        $this->actingAs($viewer)
            ->get(route('inventory-returns.create', ['supplier', $fixture['document']]))
            ->assertForbidden();
        $this->actingAs($viewer)
            ->post(route('inventory-returns.store', ['supplier', $fixture['document']]), [])
            ->assertForbidden();
    }

    public function test_show_uses_view_permission(): void
    {
        $fixture = $this->fixture();
        $viewer = $this->user('employee', ['purchase.view']);
        $creator = $this->user('employee', ['purchase.create']);

        $this->actingAs($viewer)
            ->get(route('inventory-returns.show', $fixture['return']))
            ->assertOk();
        $this->actingAs($creator)
            ->get(route('inventory-returns.show', $fixture['return']))
            ->assertForbidden();
    }

    public function test_post_uses_edit_permission(): void
    {
        $fixture = $this->fixture();
        $editor = $this->user('employee', ['purchase.edit']);
        $viewer = $this->user('employee', ['purchase.view']);
        $service = $this->fakeSupplierReturnService();
        $this->app->instance(SupplierReturnService::class, $service);

        $this->actingAs($editor)
            ->post(route('inventory-returns.post', $fixture['return']))
            ->assertRedirect();
        $this->actingAs($viewer)
            ->post(route('inventory-returns.post', $fixture['return']))
            ->assertForbidden();

        $this->assertSame([[$fixture['return']->getKey(), $editor->getKey()]], $service->posted);
    }

    public function test_void_requires_admin_even_when_employee_has_custom_delete_permission(): void
    {
        $fixture = $this->fixture();
        $employee = $this->user('employee', ['purchase.delete']);
        $admin = $this->user('admin', ['purchase.delete']);
        $service = $this->fakeSupplierReturnService();
        $this->app->instance(SupplierReturnService::class, $service);

        $this->actingAs($employee)
            ->post(route('inventory-returns.void', $fixture['return']), [
                'void_reason' => 'Hủy do nhập nhầm',
            ])
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('inventory-returns.void', $fixture['return']), [
                'void_reason' => 'Hủy do nhập nhầm',
            ])
            ->assertRedirect();

        $this->assertSame(
            [[$fixture['return']->getKey(), $admin->getKey(), 'Hủy do nhập nhầm']],
            $service->voided,
        );
    }

    private function fakeSupplierReturnService(): SupplierReturnService
    {
        return new class extends SupplierReturnService
        {
            public array $posted = [];

            public array $voided = [];

            public function post(InventoryReturn|int $return, int $userId): InventoryReturn
            {
                $model = $return instanceof InventoryReturn
                    ? $return
                    : InventoryReturn::query()->findOrFail($return);
                $this->posted[] = [$model->getKey(), $userId];

                return $model;
            }

            public function void(InventoryReturn|int $return, int $userId, string $reason): InventoryReturn
            {
                $model = $return instanceof InventoryReturn
                    ? $return
                    : InventoryReturn::query()->findOrFail($return);
                $this->voided[] = [$model->getKey(), $userId, $reason];

                return $model;
            }
        };
    }

    private function user(string $role, array $permissions): User
    {
        $suffix = uniqid();
        $user = User::query()->create([
            'name' => "Return HTTP $role $suffix",
            'email' => "return-http-$role-$suffix@example.test",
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

    private function fixture(): array
    {
        $now = now();
        $suffix = uniqid();
        $owner = $this->user('super_admin', []);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Return HTTP Warehouse $suffix",
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Return HTTP Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Return HTTP Product $suffix",
            'sku' => "RETURN-HTTP-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'supplier',
            'type' => 'company',
            'name' => "Return HTTP Supplier $suffix",
            'phone' => '0900000000',
            'address' => 'Địa chỉ kiểm thử',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $documentId = DB::table('documents')->insertGetId([
            'partner_id' => $partnerId,
            'created_by' => $owner->getKey(),
            'warehouse_id' => $warehouseId,
            'type' => 'purchase',
            'code' => "RETURN-HTTP-SOURCE-$suffix",
            'document_date' => $now->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'subtotal' => 100000,
            'tax_total' => 0,
            'grand_total' => 100000,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('document_items')->insert([
            'document_id' => $documentId,
            'product_id' => $productId,
            'quantity' => 1,
            'gross_unit_price' => 100000,
            'net_unit_price' => 100000,
            'vat_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 100000,
            'condition' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $return = InventoryReturn::query()->create([
            'type' => InventoryReturn::TYPE_SUPPLIER,
            'status' => InventoryReturn::STATUS_DRAFT,
            'code' => "RETURN-HTTP-$suffix",
            'idempotency_key' => "return-http-$suffix",
            'original_document_id' => $documentId,
            'partner_id' => $partnerId,
            'warehouse_id' => $warehouseId,
            'created_by' => $owner->getKey(),
            'return_date' => $now->toDateString(),
            'reason' => 'Hàng lỗi khi nhập',
        ]);

        return [
            'document' => InventoryDocument::query()->findOrFail($documentId),
            'return' => $return,
        ];
    }
}
