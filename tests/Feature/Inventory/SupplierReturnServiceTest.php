<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryReturn;
use App\Models\WarrantyCase;
use App\Services\WarrantyCaseService;
use App\Services\SupplierReturnService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SupplierReturnServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_draft_is_idempotent_and_posting_preserves_serial_provenance(): void
    {
        $fixture = $this->fixture(1, true);
        $payload = $this->payload($fixture, [
            'serial_number_ids' => [$fixture['serial_id']],
        ]);

        $draft = $this->service()->createDraft($payload, $fixture['user_id']);
        $sameDraft = $this->service()->createDraft($payload, $fixture['user_id']);

        $this->assertSame($draft->getKey(), $sameDraft->getKey());
        $this->assertSame(InventoryReturn::STATUS_DRAFT, $draft->status);
        $this->assertCount(1, $draft->items);

        $posted = $this->service()->post($draft, $fixture['user_id']);
        $postedAgain = $this->service()->post($posted, $fixture['user_id']);

        $this->assertSame(InventoryReturn::STATUS_POSTED, $posted->status);
        $this->assertSame($posted->getKey(), $postedAgain->getKey());
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'source_document_item_id' => $fixture['item_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'status' => 'returned_supplier',
        ]);
        $returnItemId = $posted->items->first()->getKey();
        $this->assertDatabaseHas('stock_movements', [
            'inventory_return_item_id' => $returnItemId,
            'document_id' => null,
            'product_id' => $fixture['product_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'type' => 'supplier_return',
            'quantity_delta' => -1,
            'reference' => $posted->code,
        ]);
        $this->assertSame(
            1,
            DB::table('stock_movements')->where('inventory_return_item_id', $returnItemId)->count(),
        );
    }

    public function test_draft_rejects_non_purchase_origin_and_wrong_header(): void
    {
        $fixture = $this->fixture(1, true);
        DB::table('documents')->where('id', $fixture['document_id'])->update(['type' => 'sale']);

        try {
            $this->service()->createDraft(
                $this->payload($fixture, ['serial_number_ids' => [$fixture['serial_id']]]),
                $fixture['user_id'],
            );
            $this->fail('Phiếu bán đã được chấp nhận làm nguồn trả nhà cung cấp.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('phiếu mua', $exception->errors()['return'][0]);
        }

        $this->assertDatabaseMissing('inventory_returns', [
            'idempotency_key' => 'supplier-return-'.$fixture['suffix'],
        ]);
    }

    public function test_posted_supplier_return_can_be_voided_without_losing_serial_provenance(): void
    {
        $fixture = $this->fixture(1, true);
        DB::table('document_items')->where('id', $fixture['item_id'])->update(['net_unit_price' => 90000]);
        $draft = $this->service()->createDraft(
            $this->payload($fixture, ['serial_number_ids' => [$fixture['serial_id']], 'unit_amount' => 1]),
            $fixture['user_id'],
        );
        $posted = $this->service()->post($draft, $fixture['user_id']);
        $item = $posted->items->first();
        $originalMovement = DB::table('stock_movements')
            ->where('inventory_return_item_id', $item->getKey())
            ->where('type', 'supplier_return')
            ->first();

        $this->assertSame(100000, (int) $item->unit_amount);
        $this->assertSame(90000, (int) $originalMovement->unit_cost);

        $voided = $this->service()->void($posted, $fixture['user_id'], 'Nhà cung cấp không nhận lại');

        $this->assertSame(InventoryReturn::STATUS_VOIDED, $voided->status);
        $this->assertDatabaseHas('serial_numbers', [
            'id' => $fixture['serial_id'],
            'source_document_item_id' => $fixture['item_id'],
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_return_item_id' => $item->getKey(),
            'reversal_of_stock_movement_id' => $originalMovement->id,
            'type' => 'supplier_return_void',
            'quantity_delta' => 1,
        ]);
        $this->assertNull($voided->items->first()->serial_claim_key);
    }

    public function test_draft_rejects_serial_not_available_in_source_warehouse(): void
    {
        $fixture = $this->fixture(1, true);
        DB::table('serial_numbers')->where('id', $fixture['serial_id'])->update(['status' => 'sold']);

        $this->expectException(ValidationException::class);
        $this->service()->createDraft(
            $this->payload($fixture, ['serial_number_ids' => [$fixture['serial_id']]]),
            $fixture['user_id'],
        );
    }

    public function test_draft_rejects_available_serial_in_every_open_warranty_status(): void
    {
        foreach (WarrantyCaseService::OPEN_STATUSES as $status) {
            $fixture = $this->fixture(1, true);
            $case = $this->warrantyCase($fixture, $status);
            $payload = $this->payload($fixture, [
                'serial_number_ids' => [$fixture['serial_id']],
            ]);

            try {
                $this->service()->createDraft($payload, $fixture['user_id']);
                $this->fail("Serial trong hồ sơ bảo hành trạng thái [$status] vẫn được đưa vào phiếu trả.");
            } catch (ValidationException $exception) {
                $message = $exception->errors()['return'][0];
                $this->assertStringContainsString($case->code, $message);
                $this->assertStringContainsString('hoàn tất hoặc hủy hồ sơ', $message);
            }

            $this->assertDatabaseMissing('inventory_returns', [
                'idempotency_key' => $payload['idempotency_key'],
            ]);
        }
    }

    public function test_post_rechecks_warranty_case_created_after_draft(): void
    {
        $fixture = $this->fixture(1, true);
        $draft = $this->service()->createDraft(
            $this->payload($fixture, ['serial_number_ids' => [$fixture['serial_id']]]),
            $fixture['user_id'],
        );
        $case = $this->warrantyCase($fixture, 'received');

        try {
            $this->service()->post($draft, $fixture['user_id']);
            $this->fail('Phiếu trả vẫn được ghi nhận sau khi serial phát sinh hồ sơ bảo hành.');
        } catch (ValidationException $exception) {
            $message = $exception->errors()['return'][0];
            $this->assertStringContainsString($case->code, $message);
            $this->assertStringContainsString('hoàn tất hoặc hủy hồ sơ', $message);
        }

        $this->assertDatabaseHas('inventory_returns', [
            'id' => $draft->getKey(),
            'status' => InventoryReturn::STATUS_DRAFT,
            'posted_at' => null,
        ]);
        $this->assertDatabaseMissing('stock_movements', [
            'inventory_return_item_id' => $draft->items->first()->getKey(),
            'type' => 'supplier_return',
        ]);
    }

    public function test_completed_or_cancelled_warranty_case_does_not_block_supplier_return(): void
    {
        foreach (['returned', 'refunded', 'rejected'] as $status) {
            $fixture = $this->fixture(1, true);
            $this->warrantyCase($fixture, $status);

            $posted = $this->service()->post(
                $this->service()->createDraft(
                    $this->payload($fixture, ['serial_number_ids' => [$fixture['serial_id']]]),
                    $fixture['user_id'],
                ),
                $fixture['user_id'],
            );

            $this->assertSame(InventoryReturn::STATUS_POSTED, $posted->status);
            $this->assertDatabaseHas('serial_numbers', [
                'id' => $fixture['serial_id'],
                'status' => 'returned_supplier',
            ]);
        }
    }

    public function test_non_serial_quantity_claims_cannot_exceed_original_purchase(): void
    {
        $fixture = $this->fixture(3, false);
        $firstPayload = $this->payload($fixture, ['quantity' => 2]);
        $this->service()->createDraft($firstPayload, $fixture['user_id']);

        $secondPayload = $this->payload($fixture, ['quantity' => 2]);
        $secondPayload['idempotency_key'] .= '-second';

        try {
            $this->service()->createDraft($secondPayload, $fixture['user_id']);
            $this->fail('Số lượng trả vượt quá số lượng mua đã được chấp nhận.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('vượt quá', $exception->errors()['return'][0]);
        }

        $this->assertSame(
            2,
            (int) DB::table('inventory_return_quantity_claims')
                ->where('original_document_item_id', $fixture['item_id'])
                ->value('claimed_quantity'),
        );
        $this->assertSame(1, DB::table('inventory_returns')
            ->where('original_document_id', $fixture['document_id'])
            ->count());
    }

    public function test_non_serial_post_rejects_quantity_greater_than_current_available_stock(): void
    {
        $fixture = $this->fixture(2, false);
        DB::table('stock_movements')->insert([
            [
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'document_id' => $fixture['document_id'],
                'user_id' => $fixture['user_id'],
                'type' => 'purchase',
                'condition' => 'new',
                'quantity_delta' => 2,
                'unit_cost' => 100000,
                'reference' => 'NHẬP-2',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $fixture['product_id'],
                'warehouse_id' => $fixture['warehouse_id'],
                'document_id' => null,
                'user_id' => $fixture['user_id'],
                'type' => 'sale',
                'condition' => 'new',
                'quantity_delta' => -1,
                'unit_cost' => 100000,
                'reference' => 'ĐÃ-XUẤT-1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $draft = $this->service()->createDraft(
            $this->payload($fixture, ['quantity' => 2]),
            $fixture['user_id'],
        );

        try {
            $this->service()->post($draft, $fixture['user_id']);
            $this->fail('Phiếu trả 2 sản phẩm đã được ghi nhận khi tồn khả dụng chỉ còn 1.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('chỉ còn 1', $exception->errors()['return'][0]);
        }

        $this->assertDatabaseHas('inventory_returns', [
            'id' => $draft->getKey(),
            'status' => InventoryReturn::STATUS_DRAFT,
            'posted_at' => null,
        ]);
        $this->assertDatabaseMissing('stock_movements', [
            'inventory_return_item_id' => $draft->items->first()->getKey(),
            'type' => 'supplier_return',
        ]);
    }

    private function payload(array $fixture, array $item): array
    {
        return [
            'idempotency_key' => 'supplier-return-'.$fixture['suffix'],
            'original_document_id' => $fixture['document_id'],
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'return_date' => now()->toDateString(),
            'reason' => 'Hàng lỗi khi nhận',
            'items' => [[
                'original_document_item_id' => $fixture['item_id'],
                ...$item,
            ]],
        ];
    }

    private function fixture(int $quantity, bool $withSerial): array
    {
        $now = now();
        $suffix = uniqid();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Supplier Return User',
            'email' => "supplier-return-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Supplier Return Warehouse $suffix",
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Supplier Return Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Supplier Return Product $suffix",
            'sku' => "SUPPLIER-RETURN-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'supplier',
            'type' => 'company',
            'name' => "Supplier Return Partner $suffix",
            'phone' => '0900000000',
            'address' => 'Địa chỉ kiểm thử',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $documentId = DB::table('documents')->insertGetId([
            'partner_id' => $partnerId,
            'created_by' => $userId,
            'warehouse_id' => $warehouseId,
            'type' => 'purchase',
            'code' => "SUPPLIER-RETURN-SOURCE-$suffix",
            'document_date' => $now->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'subtotal' => 100000 * $quantity,
            'tax_total' => 0,
            'grand_total' => 100000 * $quantity,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $itemId = DB::table('document_items')->insertGetId([
            'document_id' => $documentId,
            'product_id' => $productId,
            'quantity' => $quantity,
            'gross_unit_price' => 100000,
            'net_unit_price' => 100000,
            'vat_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 100000 * $quantity,
            'condition' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $serialId = null;
        if ($withSerial) {
            $serialId = DB::table('serial_numbers')->insertGetId([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'source_document_item_id' => $itemId,
                'serial' => "SUPPLIER-RETURN-SERIAL-$suffix",
                'condition' => 'new',
                'status' => 'available',
                'received_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return compact(
            'suffix',
            'userId',
            'warehouseId',
            'productId',
            'partnerId',
            'documentId',
            'itemId',
            'serialId',
        ) + [
            'user_id' => $userId,
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'partner_id' => $partnerId,
            'document_id' => $documentId,
            'item_id' => $itemId,
            'serial_id' => $serialId,
        ];
    }

    private function service(): SupplierReturnService
    {
        return app(SupplierReturnService::class);
    }

    private function warrantyCase(array $fixture, string $status): WarrantyCase
    {
        return WarrantyCase::query()->create([
            'code' => 'SUPPLIER-RETURN-WARRANTY-'.$status.'-'.$fixture['suffix'],
            'serial_number_id' => $fixture['serial_id'],
            'product_id' => $fixture['product_id'],
            'created_by' => $fixture['user_id'],
            'service_type' => 'repair_service',
            'eligibility' => 'pending_inspection',
            'status' => $status,
            'customer_name' => 'Khách kiểm thử',
            'customer_phone' => '0900000000',
            'serial_text' => DB::table('serial_numbers')
                ->where('id', $fixture['serial_id'])
                ->value('serial'),
            'received_date' => now()->toDateString(),
            'completed_at' => in_array($status, ['returned', 'refunded', 'rejected'], true) ? now() : null,
            'symptoms' => 'Kiểm thử chặn trả nhà cung cấp',
        ]);
    }
}
