<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryReturn;
use App\Models\InventoryReturnItem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventoryReturnFoundationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_return_tables_expose_required_lifecycle_and_lock_fields(): void
    {
        $this->assertTrue(Schema::hasColumns('inventory_returns', [
            'type',
            'status',
            'code',
            'original_document_id',
            'partner_id',
            'warehouse_id',
            'created_by',
            'return_date',
            'reason',
            'posted_at',
            'voided_at',
        ]));
        $this->assertTrue(Schema::hasColumns('inventory_return_items', [
            'inventory_return_id',
            'original_document_item_id',
            'product_id',
            'serial_number_id',
            'quantity',
            'disposition',
            'unit_amount',
            'serial_claim_key',
        ]));
    }

    public function test_models_keep_origin_and_lifecycle_explicit(): void
    {
        $supplierReturn = new InventoryReturn([
            'type' => InventoryReturn::TYPE_SUPPLIER,
            'status' => InventoryReturn::STATUS_DRAFT,
            'return_date' => '2026-07-26',
        ]);
        $customerReturn = new InventoryReturn([
            'type' => InventoryReturn::TYPE_CUSTOMER,
            'status' => InventoryReturn::STATUS_POSTED,
        ]);

        $this->assertSame('purchase', $supplierReturn->expectedOriginalDocumentType());
        $this->assertTrue($supplierReturn->isDraft());
        $this->assertSame('sale', $customerReturn->expectedOriginalDocumentType());
        $this->assertTrue($customerReturn->isPosted());
        $this->assertSame(
            '15:27',
            InventoryReturnItem::serialClaimKey(15, 27),
        );
        $this->assertSame('2026-07-26', $supplierReturn->return_date->toDateString());
    }

    public function test_database_rejects_duplicate_active_serial_claim(): void
    {
        $fixture = $this->fixture();
        $firstReturnId = $this->insertReturn($fixture, 'TH-NCC-A');
        $secondReturnId = $this->insertReturn($fixture, 'TH-NCC-B');
        $claim = InventoryReturnItem::serialClaimKey($fixture['item_id'], $fixture['serial_id']);

        $this->insertReturnItem($firstReturnId, $fixture, $claim);

        $this->expectException(QueryException::class);
        $this->insertReturnItem($secondReturnId, $fixture, $claim);
    }

    public function test_original_document_cannot_be_deleted_while_return_history_exists(): void
    {
        $fixture = $this->fixture();
        $this->insertReturn($fixture, 'TH-NCC-LOCK');

        $this->expectException(QueryException::class);
        DB::table('documents')->where('id', $fixture['document_id'])->delete();
    }

    private function insertReturn(array $fixture, string $code): int
    {
        return DB::table('inventory_returns')->insertGetId([
            'type' => InventoryReturn::TYPE_SUPPLIER,
            'status' => InventoryReturn::STATUS_DRAFT,
            'code' => $code.'-'.uniqid(),
            'original_document_id' => $fixture['document_id'],
            'partner_id' => $fixture['partner_id'],
            'warehouse_id' => $fixture['warehouse_id'],
            'created_by' => $fixture['user_id'],
            'return_date' => now()->toDateString(),
            'reason' => 'Hàng lỗi khi nhập',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertReturnItem(int $returnId, array $fixture, string $claim): void
    {
        DB::table('inventory_return_items')->insert([
            'inventory_return_id' => $returnId,
            'original_document_item_id' => $fixture['item_id'],
            'product_id' => $fixture['product_id'],
            'serial_number_id' => $fixture['serial_id'],
            'quantity' => 1,
            'disposition' => InventoryReturnItem::DISPOSITION_RETURNED_SUPPLIER,
            'unit_amount' => 100000,
            'serial_claim_key' => $claim,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function fixture(): array
    {
        $now = now();
        $suffix = uniqid();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Return Foundation User',
            'email' => "return-foundation-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Return Foundation Warehouse $suffix",
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Return Foundation Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Return Foundation Product $suffix",
            'sku' => "RETURN-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'supplier',
            'type' => 'company',
            'name' => "Return Foundation Supplier $suffix",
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
            'code' => "RETURN-SOURCE-$suffix",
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
            'net_unit_price' => 100000,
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
            'source_document_item_id' => $itemId,
            'serial' => "RETURN-SERIAL-$suffix",
            'condition' => 'new',
            'status' => 'available',
            'received_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user_id' => $userId,
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'partner_id' => $partnerId,
            'document_id' => $documentId,
            'item_id' => $itemId,
            'serial_id' => $serialId,
        ];
    }
}
