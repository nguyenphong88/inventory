<?php

namespace Tests\Feature\Inventory;

use App\Models\DocumentItem;
use App\Models\SerialNumber;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SerialSaleGuardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_available_serial_is_assigned_to_sale_item(): void
    {
        [$availableItem, $serialId] = $this->saleFixture('available');

        $this->service()->claimSerials($availableItem, ['SERIAL-AVAILABLE'], 0);

        $this->assertDatabaseHas('serial_numbers', [
            'id' => $serialId,
            'sale_document_item_id' => $availableItem->getKey(),
            'status' => 'sold',
        ]);
    }

    public function test_stale_serial_cannot_be_reassigned_to_another_sale_item(): void
    {
        [$targetItem, $serialId, $originalItem] = $this->saleFixture('sold');

        try {
            $this->service()->claimSerials($targetItem, ['SERIAL-SOLD'], 1);
            $this->fail('A sold serial was reassigned to another document item.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.1.serials', $exception->errors());
        }

        $this->assertDatabaseHas('serial_numbers', [
            'id' => $serialId,
            'sale_document_item_id' => $originalItem->getKey(),
            'status' => 'sold',
        ]);
    }

    private function saleFixture(string $serialStatus): array
    {
        $now = now();
        $warehouseId = (int) DB::table('warehouses')->where('is_default', true)->value('id');
        $userId = DB::table('users')->insertGetId([
            'name' => 'Serial Test User',
            'email' => 'serial-test-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Unit '.uniqid(),
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => 'Serial Product '.uniqid(),
            'sku' => 'SERIAL-'.uniqid(),
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => 'customer',
            'type' => 'individual',
            'name' => 'Serial Test Partner',
            'phone' => '0900000000',
            'address' => 'Test address',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $documentId = DB::table('documents')->insertGetId([
            'partner_id' => $partnerId,
            'created_by' => $userId,
            'warehouse_id' => $warehouseId,
            'type' => 'sale',
            'code' => 'TEST-'.uniqid(),
            'document_date' => $now->toDateString(),
            'payment_method' => 'paid',
            'payment_status' => 'paid',
            'subtotal' => 0,
            'tax_total' => 0,
            'grand_total' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $originalItem = $this->createItem($documentId, $productId);
        $targetItem = $this->createItem($documentId, $productId);
        $serial = $serialStatus === 'sold' ? 'SERIAL-SOLD' : 'SERIAL-AVAILABLE';
        $serialId = DB::table('serial_numbers')->insertGetId([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'sale_document_item_id' => $serialStatus === 'sold' ? $originalItem->getKey() : null,
            'serial' => $serial,
            'condition' => 'new',
            'status' => $serialStatus,
            'received_at' => $now,
            'sold_at' => $serialStatus === 'sold' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$targetItem, $serialId, $originalItem];
    }

    private function createItem(int $documentId, int $productId): DocumentItem
    {
        return DocumentItem::query()->create([
            'document_id' => $documentId,
            'product_id' => $productId,
            'quantity' => 1,
            'gross_unit_price' => 0,
            'net_unit_price' => 0,
            'vat_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 0,
            'condition' => 'new',
        ]);
    }

    private function service(): object
    {
        return new class extends InventoryService {
            public function claimSerials(DocumentItem $item, array $serials, int $index): void
            {
                $this->sellSerials($item, $serials, $index);
            }
        };
    }
}
