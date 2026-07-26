<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryReturn;
use App\Models\WarrantyCase;
use App\Services\CustomerReturnService;
use App\Services\WarrantyCaseService;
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

    public function test_open_warranty_case_requires_explicit_matching_conversion(): void
    {
        $fixture = $this->fixture();
        $case = $this->warrantyCase($fixture, 'inspecting');
        $payload = $this->payload($fixture);

        try {
            $this->service()->createDraft($payload, $fixture['user_id']);
            $this->fail('Serial đang bảo hành vẫn được nhận lại mà không liên kết hồ sơ.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString($case->code, $exception->errors()['return'][0]);
        }

        $this->assertDatabaseMissing('inventory_returns', [
            'idempotency_key' => $payload['idempotency_key'],
        ]);
    }

    public function test_linked_warranty_conversion_posts_one_movement_and_void_restores_case(): void
    {
        $fixture = $this->fixture();
        $case = $this->warrantyCase($fixture, 'ready_return', [
            'resolution' => 'repaired',
        ]);
        $payload = $this->payload($fixture);
        $payload['warranty_case_id'] = $case->getKey();

        $draft = $this->service()->createDraft($payload, $fixture['user_id']);
        $posted = $this->service()->post($draft, $fixture['user_id']);

        $this->assertSame($case->getKey(), $posted->warranty_case_id);
        $this->assertSame(1, DB::table('stock_movements')
            ->where('inventory_return_item_id', $posted->items->first()->getKey())
            ->where('type', 'customer_return')
            ->where('quantity_delta', 1)
            ->count());
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $case->getKey(),
            'status' => 'refunded',
            'resolution' => 'refunded',
        ]);
        $this->assertDatabaseHas('warranty_case_events', [
            'warranty_case_id' => $case->getKey(),
            'action' => 'customer_return_converted',
        ]);

        $voided = $this->service()->void($posted, $fixture['user_id'], 'Khách tiếp tục bảo hành');

        $this->assertSame(InventoryReturn::STATUS_VOIDED, $voided->status);
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $case->getKey(),
            'status' => 'ready_return',
            'resolution' => 'repaired',
            'completed_at' => null,
        ]);
        $this->assertDatabaseHas('warranty_case_events', [
            'warranty_case_id' => $case->getKey(),
            'action' => 'customer_return_conversion_voided',
        ]);
    }

    public function test_multi_item_warranty_conversion_requires_all_case_serials(): void
    {
        $fixture = $this->fixture();
        $case = $this->warrantyCase($fixture, 'inspecting');
        $secondSerialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'sale_document_item_id' => $fixture['item_id'],
            'serial' => 'CUSTOMER-RETURN-SECOND-'.$fixture['suffix'],
            'condition' => 'new',
            'status' => 'sold',
            'received_at' => now()->subDay(),
            'sold_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $case->items()->create([
            'position' => 2,
            'serial_number_id' => $secondSerialId,
            'product_id' => $fixture['product_id'],
            'original_customer_id' => $fixture['partner_id'],
            'sale_document_id' => $fixture['document_id'],
            'serial_text' => 'CUSTOMER-RETURN-SECOND-'.$fixture['suffix'],
            'eligibility' => 'eligible',
            'symptoms' => 'Serial thứ hai',
        ]);
        $payload = $this->payload($fixture);
        $payload['warranty_case_id'] = $case->getKey();

        try {
            $this->service()->createDraft($payload, $fixture['user_id']);
            $this->fail('Hồ sơ nhiều serial vẫn được chuyển đổi một phần.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('đầy đủ', $exception->errors()['return'][0]);
        }

        $this->assertDatabaseMissing('inventory_returns', [
            'idempotency_key' => $payload['idempotency_key'],
        ]);
    }

    public function test_linked_return_void_is_blocked_after_warranty_case_changes(): void
    {
        $fixture = $this->fixture();
        $case = $this->warrantyCase($fixture, 'ready_return');
        $payload = $this->payload($fixture);
        $payload['warranty_case_id'] = $case->getKey();
        $posted = $this->service()->post(
            $this->service()->createDraft($payload, $fixture['user_id']),
            $fixture['user_id'],
        );
        $case->events()->create([
            'user_id' => $fixture['user_id'],
            'from_status' => 'refunded',
            'to_status' => 'refunded',
            'action' => 'manual_follow_up',
        ]);

        try {
            $this->service()->void($posted, $fixture['user_id'], 'Không được hoàn tác mù');
            $this->fail('Phiếu vẫn bị hủy dù hồ sơ bảo hành đã thay đổi.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('đã thay đổi', $exception->errors()['return'][0]);
        }

        $this->assertDatabaseHas('inventory_returns', [
            'id' => $posted->getKey(),
            'status' => InventoryReturn::STATUS_POSTED,
        ]);
    }

    public function test_warranty_transition_is_blocked_after_customer_return_was_posted(): void
    {
        $fixture = $this->fixture();
        $posted = $this->service()->post(
            $this->service()->createDraft($this->payload($fixture), $fixture['user_id']),
            $fixture['user_id'],
        );
        $case = $this->warrantyCase($fixture, 'inspecting');

        try {
            app(WarrantyCaseService::class)->transition($case, [
                'status' => 'repairing',
            ], $fixture['user_id']);
            $this->fail('Hồ sơ bảo hành vẫn chuyển trạng thái sau khi serial đã được khách trả.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString($posted->code, $exception->errors()['status'][0]);
        }

        $this->assertSame('inspecting', $case->fresh()->status);
    }

    public function test_legacy_posted_return_is_reconciled_with_one_exact_open_warranty_case(): void
    {
        $fixture = $this->fixture();
        $posted = $this->service()->post(
            $this->service()->createDraft($this->payload($fixture), $fixture['user_id']),
            $fixture['user_id'],
        );
        $case = $this->warrantyCase($fixture, 'inspecting', [
            'resolution' => 'repairing',
        ]);

        $migration = require database_path(
            'migrations/2026_07_27_000002_link_customer_returns_to_warranty_cases.php'
        );
        $migration->reconcileLegacyCustomerReturns();

        $linkedReturn = InventoryReturn::query()->findOrFail($posted->getKey());
        $snapshot = $linkedReturn->warranty_case_snapshot;
        $this->assertSame($case->getKey(), $linkedReturn->warranty_case_id);
        $this->assertSame('inspecting', $snapshot['status']);
        $this->assertSame('repairing', $snapshot['resolution']);
        $this->assertSame('2026_07_27_000002', $snapshot['reconciliation']['migration']);
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $case->getKey(),
            'status' => 'refunded',
            'resolution' => 'refunded',
        ]);
        $this->assertDatabaseHas('warranty_case_events', [
            'id' => $snapshot['conversion']['event_id'],
            'warranty_case_id' => $case->getKey(),
            'user_id' => $fixture['user_id'],
            'action' => 'customer_return_converted',
        ]);

        $this->service()->void($linkedReturn, $fixture['user_id'], 'Khách tiếp tục bảo hành');
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $case->getKey(),
            'status' => 'inspecting',
            'resolution' => 'repairing',
        ]);
        $this->assertDatabaseHas('warranty_case_events', [
            'warranty_case_id' => $case->getKey(),
            'action' => 'customer_return_conversion_voided',
        ]);
    }

    public function test_legacy_reconciliation_skips_ambiguous_open_warranty_cases(): void
    {
        $fixture = $this->fixture();
        $posted = $this->service()->post(
            $this->service()->createDraft($this->payload($fixture), $fixture['user_id']),
            $fixture['user_id'],
        );
        $firstCase = $this->warrantyCase($fixture, 'inspecting');
        $secondCase = $this->warrantyCase($fixture, 'repairing', [
            'code' => 'RETURN-WARRANTY-SECOND-'.$fixture['suffix'],
        ]);

        $migration = require database_path(
            'migrations/2026_07_27_000002_link_customer_returns_to_warranty_cases.php'
        );
        $migration->reconcileLegacyCustomerReturns();

        $this->assertNull(InventoryReturn::query()->findOrFail($posted->getKey())->warranty_case_id);
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $firstCase->getKey(),
            'status' => 'inspecting',
        ]);
        $this->assertDatabaseHas('warranty_cases', [
            'id' => $secondCase->getKey(),
            'status' => 'repairing',
        ]);
        $this->assertDatabaseMissing('warranty_case_events', [
            'action' => 'customer_return_converted',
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

    private function warrantyCase(array $fixture, string $status, array $attributes = []): WarrantyCase
    {
        $case = WarrantyCase::query()->create(array_replace([
            'code' => 'RETURN-WARRANTY-'.$fixture['suffix'],
            'serial_number_id' => $fixture['serial_id'],
            'product_id' => $fixture['product_id'],
            'original_customer_id' => $fixture['partner_id'],
            'sale_document_id' => $fixture['document_id'],
            'created_by' => $fixture['user_id'],
            'service_type' => 'warranty',
            'eligibility' => 'eligible',
            'status' => $status,
            'customer_name' => 'Khách kiểm thử',
            'customer_phone' => '0900000001',
            'serial_text' => DB::table('serial_numbers')->where('id', $fixture['serial_id'])->value('serial'),
            'received_date' => now()->toDateString(),
            'symptoms' => 'Kiểm thử chuyển đổi khách trả',
        ], $attributes));
        $case->items()->create([
            'position' => 1,
            'serial_number_id' => $fixture['serial_id'],
            'product_id' => $fixture['product_id'],
            'original_customer_id' => $fixture['partner_id'],
            'sale_document_id' => $fixture['document_id'],
            'serial_text' => $case->serial_text,
            'eligibility' => 'eligible',
            'symptoms' => $case->symptoms,
        ]);

        return $case;
    }

    private function service(): CustomerReturnService
    {
        return app(CustomerReturnService::class);
    }
}
