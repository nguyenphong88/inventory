<?php

namespace Tests\Feature\Inventory;

use App\Models\EquipmentUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EquipmentUsageFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'http://localhost',
            'inventory.equipment_usage_enabled' => true,
            'inventory.warehouses_enabled' => true,
        ]);
        URL::forceRootUrl('http://localhost');
    }

    public function test_equipment_usage_page_renders_create_form_for_super_admin(): void
    {
        $fixture = $this->fixture('available');

        $this->actingAs($fixture['user'])
            ->get('/equipment-usage')
            ->assertOk()
            ->assertSee(__('ui.equipment_page.title'))
            ->assertSee('id="equipment-form"', false);
    }

    public function test_view_only_employee_can_open_equipment_usage_without_create_form(): void
    {
        $fixture = $this->fixture('available');
        $employee = User::query()->create([
            'name' => 'Equipment View Only Employee',
            'email' => 'equipment-view-only-'.uniqid().'@example.test',
            'password' => 'password',
            'role' => 'employee',
            'active' => true,
        ]);
        $employee->permissions()->create([
            'module' => 'equipment',
            'action' => 'view',
        ]);

        $this->actingAs($employee)
            ->get('/equipment-usage')
            ->assertOk()
            ->assertSee(__('ui.equipment_page.view_only'))
            ->assertDontSee('id="equipment-form"', false);
    }

    public function test_available_serial_can_be_checked_out_for_equipment_usage(): void
    {
        $fixture = $this->fixture('available');

        $response = $this->actingAs($fixture['user'])->post('/equipment-usage', [
            'product_id' => $fixture['product_id'],
            'serial' => $fixture['serial'],
            'assigned_to' => $fixture['assignee_id'],
            'warehouse_out_id' => $fixture['warehouse_out_id'],
            'borrowed_at' => now()->toDateString(),
            'expected_return_at' => now()->addDays(7)->toDateString(),
            'note' => 'Test checkout',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $usage = EquipmentUsage::query()->where('serial_number_id', $fixture['serial_id'])->sole();
        $this->assertDatabaseHas('equipment_usages', [
            'id' => $usage->getKey(),
            'product_id' => $fixture['product_id'],
            'serial_number_id' => $fixture['serial_id'],
            'assigned_to' => $fixture['assignee_id'],
            'warehouse_out_id' => $fixture['warehouse_out_id'],
            'created_by' => $fixture['user']->getKey(),
            'status' => 'in_use',
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'warehouse_id' => $fixture['warehouse_out_id'],
            'status' => 'in_use',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_out_id'],
            'user_id' => $fixture['user']->getKey(),
            'type' => 'usage_out',
            'quantity_delta' => -1,
            'reference' => 'VT'.$usage->getKey(),
        ]);
    }

    public function test_equipment_can_be_returned_to_another_warehouse(): void
    {
        $fixture = $this->fixture('available');
        $usage = $this->checkOut($fixture);

        $response = $this->actingAs($fixture['user'])->patch('/equipment-usage/'.$usage->getKey().'/return', [
            'warehouse_return_id' => $fixture['warehouse_return_id'],
            'returned_at' => now()->addDay()->toDateString(),
            'note' => 'Returned to another warehouse',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('equipment_usages', [
            'id' => $usage->getKey(),
            'warehouse_out_id' => $fixture['warehouse_out_id'],
            'warehouse_return_id' => $fixture['warehouse_return_id'],
            'status' => 'returned',
            'note' => 'Returned to another warehouse',
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'warehouse_id' => $fixture['warehouse_return_id'],
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_return_id'],
            'user_id' => $fixture['user']->getKey(),
            'type' => 'usage_return',
            'quantity_delta' => 1,
            'reference' => 'VT'.$usage->getKey(),
        ]);
    }

    public function test_sold_or_in_use_serial_cannot_be_checked_out(): void
    {
        foreach (['sold', 'in_use'] as $status) {
            $fixture = $this->fixture($status);

            $response = $this->actingAs($fixture['user'])
                ->from('/equipment-usage')
                ->post('/equipment-usage', [
                    'product_id' => $fixture['product_id'],
                    'serial' => $fixture['serial'],
                    'assigned_to' => $fixture['assignee_id'],
                    'warehouse_out_id' => $fixture['warehouse_out_id'],
                    'borrowed_at' => now()->toDateString(),
                ]);

            $response->assertRedirect('/equipment-usage')->assertSessionHasErrors('serial');
            $this->assertDatabaseMissing('equipment_usages', [
                'serial_number_id' => $fixture['serial_id'],
            ]);
            $this->assertDatabaseMissing('stock_movements', [
                'product_id' => $fixture['product_id'],
                'type' => 'usage_out',
            ]);
            $this->assertDatabaseHas('serial_numbers', [
                'id' => $fixture['serial_id'],
                'warehouse_id' => $fixture['warehouse_out_id'],
                'status' => $status,
            ]);
        }
    }

    public function test_equipment_cannot_be_returned_twice_and_first_return_data_is_preserved(): void
    {
        $fixture = $this->fixture('available');
        $usage = $this->checkOut($fixture);
        $firstReturnedAt = now()->addDay()->toDateString();

        $this->actingAs($fixture['user'])->patch('/equipment-usage/'.$usage->getKey().'/return', [
            'warehouse_return_id' => $fixture['warehouse_return_id'],
            'returned_at' => $firstReturnedAt,
            'note' => 'First return',
        ])->assertRedirect();

        $response = $this->actingAs($fixture['user'])->patch('/equipment-usage/'.$usage->getKey().'/return', [
            'warehouse_return_id' => $fixture['warehouse_out_id'],
            'returned_at' => now()->addDays(2)->toDateString(),
            'note' => 'Second return must not apply',
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('equipment_usages', [
            'id' => $usage->getKey(),
            'warehouse_return_id' => $fixture['warehouse_return_id'],
            'returned_at' => $firstReturnedAt,
            'status' => 'returned',
            'note' => 'First return',
        ]);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'warehouse_id' => $fixture['warehouse_return_id'],
            'status' => 'available',
        ]);
        $this->assertSame(1, DB::table('stock_movements')
            ->where('reference', 'VT'.$usage->getKey())
            ->where('type', 'usage_return')
            ->count());
    }

    private function checkOut(array $fixture): EquipmentUsage
    {
        $this->actingAs($fixture['user'])->post('/equipment-usage', [
            'product_id' => $fixture['product_id'],
            'serial' => $fixture['serial'],
            'assigned_to' => $fixture['assignee_id'],
            'warehouse_out_id' => $fixture['warehouse_out_id'],
            'borrowed_at' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        return EquipmentUsage::query()->where('serial_number_id', $fixture['serial_id'])->sole();
    }

    private function fixture(string $serialStatus): array
    {
        $now = now();
        $suffix = uniqid();
        $user = User::query()->create([
            'name' => 'Equipment Flow Super Admin',
            'email' => "equipment-flow-$suffix@example.test",
            'password' => 'password',
            'role' => 'super_admin',
            'active' => true,
        ]);
        $assigneeId = DB::table('users')->insertGetId([
            'name' => 'Equipment Assignee',
            'email' => "equipment-assignee-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'employee',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseOutId = DB::table('warehouses')->insertGetId([
            'name' => "Equipment Source Warehouse $suffix",
            'location' => 'Source',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseReturnId = DB::table('warehouses')->insertGetId([
            'name' => "Equipment Return Warehouse $suffix",
            'location' => 'Return',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Equipment Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Equipment Product $suffix",
            'sku' => "EQUIPMENT-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $serial = "EQUIPMENT-SERIAL-$suffix";
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseOutId,
            'serial' => $serial,
            'condition' => 'new',
            'status' => $serialStatus,
            'received_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user' => $user,
            'assignee_id' => $assigneeId,
            'warehouse_out_id' => $warehouseOutId,
            'warehouse_return_id' => $warehouseReturnId,
            'product_id' => $productId,
            'serial_id' => $serialId,
            'serial' => $serial,
        ];
    }
}
