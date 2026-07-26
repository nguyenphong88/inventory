<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryReturn;
use App\Services\CustomerReturnService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerReturnServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_serial_return_and_void_preserve_original_sale_history(): void
    {
        $fixture = $this->fixture();
        $draft = $this->service()->createDraft($this->payload($fixture), $fixture['user_id']);
        $posted = $this->service()->post($draft, $fixture['user_id']);

        $this->assertSame(InventoryReturn::STATUS_POSTED, $posted->status);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'sale_document_item_id' => $fixture['item_id'],
            'status' => 'available',
        ]);
        $this->assertNotNull(DB::table('serial_numbers')->where('id', $fixture['serial_id'])->value('sold_at'));
        $returnItemId = $posted->items->first()->getKey();
        $originalMovementId = DB::table('stock_movements')
            ->where('inventory_return_item_id', $returnItemId)
            ->where('type', 'customer_return')
            ->value('id');

        $voided = $this->service()->void($posted, $fixture['user_id'], 'Khách đổi lại quyết định');

        $this->assertSame(InventoryReturn::STATUS_VOIDED, $voided->status);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'sale_document_item_id' => $fixture['item_id'],
            'status' => 'sold',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_return_item_id' => $returnItemId,
            'reversal_of_stock_movement_id' => $originalMovementId,
            'type' => 'customer_return_void',
            'quantity_delta' => -1,
        ]);
    }

    public function test_serial_return_cannot_be_voided_after_serial_moves_to_another_warehouse(): void
    {
        $fixture = $this->fixture();
        $draft = $this->service()->createDraft($this->payload($fixture), $fixture['user_id']);
        $posted = $this->service()->post($draft, $fixture['user_id']);
        $otherWarehouseId = DB::table('warehouses')->insertGetId([
            'name' => 'Customer Return Destination '.$fixture['suffix'],
            'is_default' => false,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('serial_numbers')
            ->where('id', $fixture['serial_id'])
            ->update(['warehouse_id' => $otherWarehouseId, 'updated_at' => now()]);

        try {
            $this->service()->void($posted, $fixture['user_id'], 'Hủy sau khi chuyển kho');
            $this->fail('Phiếu khách trả vẫn được hủy sau khi serial đã chuyển kho.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('không thể hủy', $exception->errors()['return'][0]);
        }

        $this->assertDatabaseHas('inventory_returns', [
            'id' => $posted->getKey(),
            'status' => InventoryReturn::STATUS_POSTED,
        ]);
        $this->assertDatabaseMissing('stock_movements', [
            'inventory_return_item_id' => $posted->items->first()->getKey(),
            'type' => 'customer_return_void',
        ]);
    }

    public function test_non_serial_return_cannot_be_voided_after_restocked_quantity_is_sold_again(): void
    {
        $fixture = $this->fixture();
        DB::table('serial_numbers')->where('id', $fixture['serial_id'])->delete();
        $payload = $this->payload($fixture);
        unset($payload['items'][0]['serial_number_ids']);
        $payload['items'][0]['quantity'] = 1;
        $draft = $this->service()->createDraft($payload, $fixture['user_id']);
        $posted = $this->service()->post($draft, $fixture['user_id']);
        DB::table('stock_movements')->insert([
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'user_id' => $fixture['user_id'],
            'type' => 'sale',
            'condition' => 'new',
            'quantity_delta' => -1,
            'unit_cost' => 90000,
            'reference' => 'RESOLD-'.$fixture['suffix'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->service()->void($posted, $fixture['user_id'], 'Hủy sau khi đã bán lại');
            $this->fail('Phiếu khách trả vẫn được hủy khi lượng hoàn kho đã bán lại.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('đã được xuất tiếp', $exception->errors()['return'][0]);
        }

        $this->assertDatabaseHas('inventory_returns', [
            'id' => $posted->getKey(),
            'status' => InventoryReturn::STATUS_POSTED,
        ]);
        $this->assertDatabaseMissing('stock_movements', [
            'inventory_return_item_id' => $posted->items->first()->getKey(),
            'type' => 'customer_return_void',
        ]);
    }

    public function test_duplicate_serial_ids_are_rejected_without_creating_a_return(): void
    {
        $fixture = $this->fixture();
        $payload = $this->payload($fixture);
        $payload['items'][0]['serial_number_ids'][] = $fixture['serial_id'];

        try {
            $this->service()->createDraft($payload, $fixture['user_id']);
            $this->fail('Danh sách serial trùng đã được chấp nhận.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('trùng lặp', $exception->errors()['return'][0]);
        }

        $this->assertDatabaseMissing('inventory_returns', [
            'idempotency_key' => $payload['idempotency_key'],
        ]);
    }

    private function payload(array $fixture): array
    {
        return [
            'idempotency_key' => 'customer-return-'.$fixture['suffix'],
            'original_document_id' => $fixture['document_id'],
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'return_date' => now()->toDateString(),
            'reason' => 'Khách đổi ý',
            'items' => [[
                'original_document_item_id' => $fixture['item_id'],
                'serial_number_ids' => [$fixture['serial_id']],
                'disposition' => 'restock',
            ]],
        ];
    }

    private function fixture(): array
    {
        $now = now();
        $suffix = uniqid();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Customer Return User',
            'email' => "customer-return-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Customer Return Warehouse $suffix",
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Customer Return Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Customer Return Product $suffix",
            'sku' => "CUSTOMER-RETURN-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'customer',
            'type' => 'individual',
            'name' => "Customer Return Partner $suffix",
            'phone' => '0900000001',
            'address' => 'Địa chỉ kiểm thử',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $documentId = DB::table('documents')->insertGetId([
            'partner_id' => $partnerId,
            'created_by' => $userId,
            'warehouse_id' => $warehouseId,
            'type' => 'sale',
            'code' => "CUSTOMER-RETURN-SOURCE-$suffix",
            'document_date' => $now->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'subtotal' => 100000,
            'tax_total' => 0,
            'grand_total' => 100000,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $itemId = DB::table('document_items')->insertGetId([
            'document_id' => $documentId,
            'product_id' => $productId,
            'quantity' => 1,
            'gross_unit_price' => 100000,
            'net_unit_price' => 90000,
            'vat_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 100000,
            'condition' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'sale_document_item_id' => $itemId,
            'serial' => "CUSTOMER-RETURN-SERIAL-$suffix",
            'condition' => 'new',
            'status' => 'sold',
            'received_at' => $now->copy()->subDay(),
            'sold_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'suffix' => $suffix,
            'user_id' => $userId,
            'warehouse_id' => $warehouseId,
            'partner_id' => $partnerId,
            'document_id' => $documentId,
            'item_id' => $itemId,
            'product_id' => $productId,
            'serial_id' => $serialId,
        ];
    }

    private function service(): CustomerReturnService
    {
        return app(CustomerReturnService::class);
    }
}
