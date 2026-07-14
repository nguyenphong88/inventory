<?php

namespace Tests\Feature\Inventory;

use App\Http\Controllers\WarehouseTransferController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WarehouseTransferFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('inventory.warehouses_enabled', true);
    }

    public function test_transfer_page_renders_without_blade_parse_errors(): void
    {
        $fixture = $this->fixture('TRANSFER-PAGE-RENDER', 'available');

        $this->actingAs($fixture['user'])
            ->get(route('warehouse-transfers.index'))
            ->assertOk()
            ->assertSee(__('ui.warehouse_transfer_page.title'));
    }

    public function test_available_serial_is_transferred_and_creates_balanced_movements(): void
    {
        $fixture = $this->fixture('TRANSFER-AVAILABLE', 'available');

        $this->actingAs($fixture['user']);
        $this->store($fixture);

        $transfer = DB::table('warehouse_transfers')
            ->where('product_id', $fixture['product_id'])
            ->first();

        $this->assertNotNull($transfer);
        $this->assertSame($fixture['from_warehouse_id'], (int) $transfer->from_warehouse_id);
        $this->assertSame($fixture['to_warehouse_id'], (int) $transfer->to_warehouse_id);
        $this->assertSame(1, (int) $transfer->quantity);
        $this->assertSame(['TRANSFER-AVAILABLE'], json_decode($transfer->serials, true));

        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'warehouse_id' => $fixture['to_warehouse_id'],
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['from_warehouse_id'],
            'user_id' => $fixture['user']->getKey(),
            'type' => 'transfer_out',
            'quantity_delta' => -1,
            'reference' => 'CK'.$transfer->id,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['to_warehouse_id'],
            'user_id' => $fixture['user']->getKey(),
            'type' => 'transfer_in',
            'quantity_delta' => 1,
            'reference' => 'CK'.$transfer->id,
        ]);
        $this->assertSame(2, DB::table('stock_movements')->where('reference', 'CK'.$transfer->id)->count());
    }

    public function test_serial_outside_source_warehouse_is_rejected_and_transaction_is_rolled_back(): void
    {
        $fixture = $this->fixture('TRANSFER-WRONG-WAREHOUSE', 'available');
        DB::table('serial_numbers')->where('id', $fixture['serial_id'])->update([
            'warehouse_id' => $fixture['to_warehouse_id'],
        ]);
        $before = $this->snapshot($fixture);

        $this->actingAs($fixture['user']);

        try {
            $this->store($fixture);
            $this->fail('Transfer should reject a serial that is not in the source warehouse.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serials', $exception->errors());
        }

        $this->assertSnapshotUnchanged($fixture, $before);
    }

    public function test_sold_serial_is_rejected_and_transaction_is_rolled_back(): void
    {
        $fixture = $this->fixture('TRANSFER-SOLD', 'sold');
        $before = $this->snapshot($fixture);

        $this->actingAs($fixture['user']);

        try {
            $this->store($fixture);
            $this->fail('Transfer should reject a sold serial.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serials', $exception->errors());
        }

        $this->assertSnapshotUnchanged($fixture, $before);
    }

    public function test_same_source_and_destination_warehouse_is_rejected_without_changes(): void
    {
        $fixture = $this->fixture('TRANSFER-SAME-WAREHOUSE', 'available');
        $fixture['to_warehouse_id'] = $fixture['from_warehouse_id'];
        $before = $this->snapshot($fixture);

        $this->actingAs($fixture['user']);

        try {
            $this->store($fixture);
            $this->fail('Transfer should reject identical source and destination warehouses.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('from_warehouse_id', $exception->errors());
        }

        $this->assertSnapshotUnchanged($fixture, $before);
    }

    public function test_duplicate_serial_selection_is_rejected_without_changes(): void
    {
        $fixture = $this->fixture('TRANSFER-DUPLICATE', 'available');
        $before = $this->snapshot($fixture);
        $request = Request::create('/warehouse-transfers', 'POST', [
            'product_id' => $fixture['product_id'],
            'from_warehouse_id' => $fixture['from_warehouse_id'],
            'to_warehouse_id' => $fixture['to_warehouse_id'],
            'serials' => [$fixture['serial'], strtolower($fixture['serial'])],
        ]);
        $request->setUserResolver(fn (): User => $fixture['user']);

        try {
            app(WarehouseTransferController::class)->store($request);
            $this->fail('Transfer should reject duplicate serial selections.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serials', $exception->errors());
        }

        $this->assertSnapshotUnchanged($fixture, $before);
    }

    public function test_transfer_rejects_more_than_two_hundred_units_without_changes(): void
    {
        $fixture = $this->fixture('TRANSFER-LIMIT-000', 'available');
        $now = now();
        $serials = [$fixture['serial']];
        $rows = [];
        for ($index = 1; $index <= 200; $index++) {
            $serial = 'TRANSFER-LIMIT-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT);
            $serials[] = $serial;
            $rows[] = [
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $fixture['from_warehouse_id'],
                'serial' => $serial,
                'condition' => 'new',
                'status' => 'available',
                'received_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('serial_numbers')->insert($rows);
        $before = $this->snapshot($fixture);
        $request = Request::create('/warehouse-transfers', 'POST', [
            'product_id' => $fixture['product_id'],
            'from_warehouse_id' => $fixture['from_warehouse_id'],
            'to_warehouse_id' => $fixture['to_warehouse_id'],
            'serials' => $serials,
        ]);
        $request->setUserResolver(fn (): User => $fixture['user']);

        try {
            app(WarehouseTransferController::class)->store($request);
            $this->fail('Transfer should reject quantities above 200.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serials', $exception->errors());
            $this->assertStringContainsString('200', $exception->errors()['serials'][0]);
        }

        $this->assertSnapshotUnchanged($fixture, $before);
    }

    private function store(array $fixture): void
    {
        $request = Request::create('/warehouse-transfers', 'POST', [
            'product_id' => $fixture['product_id'],
            'from_warehouse_id' => $fixture['from_warehouse_id'],
            'to_warehouse_id' => $fixture['to_warehouse_id'],
            'serials' => [$fixture['serial']],
            'note' => 'Warehouse transfer regression test',
        ]);
        $request->setUserResolver(fn (): User => $fixture['user']);

        app(WarehouseTransferController::class)->store($request);
    }

    private function fixture(string $serial, string $status): array
    {
        $now = now();
        $user = User::query()->create([
            'name' => 'Warehouse Transfer User',
            'email' => 'warehouse-transfer-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Warehouse Transfer Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => 'Warehouse Transfer Product '.uniqid(),
            'sku' => 'WAREHOUSE-TRANSFER-'.uniqid(),
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $fromWarehouseId = DB::table('warehouses')->insertGetId([
            'name' => 'Transfer Source '.uniqid(),
            'location' => 'Source location',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $toWarehouseId = DB::table('warehouses')->insertGetId([
            'name' => 'Transfer Destination '.uniqid(),
            'location' => 'Destination location',
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $fromWarehouseId,
            'serial' => $serial,
            'condition' => 'new',
            'status' => $status,
            'received_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user' => $user,
            'product_id' => $productId,
            'serial_id' => $serialId,
            'serial' => $serial,
            'from_warehouse_id' => $fromWarehouseId,
            'to_warehouse_id' => $toWarehouseId,
        ];
    }

    private function snapshot(array $fixture): array
    {
        return [
            'serial' => (array) DB::table('serial_numbers')->where('id', $fixture['serial_id'])->first(),
            'transfer_count' => DB::table('warehouse_transfers')->count(),
            'movement_count' => DB::table('stock_movements')->count(),
            'from_stock' => $this->stockFor($fixture['product_id'], $fixture['from_warehouse_id']),
            'to_stock' => $this->stockFor($fixture['product_id'], $fixture['to_warehouse_id']),
        ];
    }

    private function assertSnapshotUnchanged(array $fixture, array $before): void
    {
        $this->assertSame(
            $before['serial'],
            (array) DB::table('serial_numbers')->where('id', $fixture['serial_id'])->first(),
        );
        $this->assertSame($before['transfer_count'], DB::table('warehouse_transfers')->count());
        $this->assertSame($before['movement_count'], DB::table('stock_movements')->count());
        $this->assertSame($before['from_stock'], $this->stockFor($fixture['product_id'], $fixture['from_warehouse_id']));
        $this->assertSame($before['to_stock'], $this->stockFor($fixture['product_id'], $fixture['to_warehouse_id']));
    }

    private function stockFor(int $productId, int $warehouseId): int
    {
        return (int) DB::table('stock_movements')
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->sum('quantity_delta');
    }
}
