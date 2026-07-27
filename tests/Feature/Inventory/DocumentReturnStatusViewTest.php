<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryReturn;
use App\Models\InventoryReturnItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentReturnStatusViewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_purchase_and_sale_without_returns_hide_return_status_and_history(): void
    {
        foreach (['purchase', 'sale'] as $type) {
            $fixture = $this->fixture($type);

            $this->actingAs(User::query()->findOrFail($fixture['userId']))
                ->get(route('documents.show', [$type, $fixture['documentId']]))
                ->assertOk()
                ->assertDontSee(__('ui.inventory_returns.return_status'))
                ->assertDontSee(__('ui.inventory_returns.history_heading'))
                ->assertDontSee(__('ui.inventory_returns.view_returns'));
        }
    }

    public function test_purchase_and_sale_with_posted_return_show_return_status_and_history(): void
    {
        foreach (['purchase', 'sale'] as $type) {
            $fixture = $this->fixture($type);
            $returnCode = $this->insertPostedReturn($fixture, $type);

            $this->actingAs(User::query()->findOrFail($fixture['userId']))
                ->get(route('documents.show', [$type, $fixture['documentId']]))
                ->assertOk()
                ->assertSee(__('ui.inventory_returns.return_status'))
                ->assertSee(__('ui.inventory_returns.history_heading'))
                ->assertSee(__('ui.inventory_returns.view_returns'))
                ->assertSee($returnCode);
        }
    }

    public function test_draft_or_voided_return_keeps_audit_history_without_marking_source_as_returned(): void
    {
        foreach (['purchase', 'sale'] as $type) {
            foreach ([InventoryReturn::STATUS_DRAFT, InventoryReturn::STATUS_VOIDED] as $status) {
                $fixture = $this->fixture($type);
                $returnCode = $this->insertPostedReturn($fixture, $type);
                DB::table('inventory_returns')->where('code', $returnCode)->update(['status' => $status]);

                $this->actingAs(User::query()->findOrFail($fixture['userId']))
                    ->get(route('documents.show', [$type, $fixture['documentId']]))
                    ->assertOk()
                    ->assertDontSee(__('ui.inventory_returns.return_status'))
                    ->assertDontSee(__('ui.inventory_returns.view_returns'))
                    ->assertSee(__('ui.inventory_returns.history_heading'))
                    ->assertSee($returnCode);
            }
        }
    }

    private function fixture(string $type): array
    {
        $now = now();
        $suffix = $type.'-'.uniqid();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Document Return View User',
            'email' => "document-return-view-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Document Return View Warehouse $suffix",
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Document Return View Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Document Return View Product $suffix",
            'sku' => "DOC-RETURN-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => $type === 'purchase' ? 'supplier' : 'customer',
            'type' => 'company',
            'name' => "Document Return View Partner $suffix",
            'phone' => '0900000000',
            'address' => 'Địa chỉ kiểm thử',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $documentId = DB::table('documents')->insertGetId([
            'partner_id' => $partnerId,
            'created_by' => $userId,
            'warehouse_id' => $warehouseId,
            'type' => $type,
            'code' => strtoupper($type)."-RETURN-VIEW-$suffix",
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
            'source_document_item_id' => $type === 'purchase' ? $itemId : null,
            'sale_document_item_id' => $type === 'sale' ? $itemId : null,
            'serial' => "DOC-RETURN-SERIAL-$suffix",
            'condition' => 'new',
            'status' => $type === 'purchase' ? 'available' : 'sold',
            'received_at' => $now,
            'sold_at' => $type === 'sale' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return compact('userId', 'warehouseId', 'productId', 'partnerId', 'documentId', 'itemId', 'serialId');
    }

    private function insertPostedReturn(array $fixture, string $documentType): string
    {
        $now = now();
        $code = ($documentType === 'purchase' ? 'THNCC' : 'KTH').'-VIEW-'.uniqid();
        $returnId = DB::table('inventory_returns')->insertGetId([
            'type' => $documentType === 'purchase' ? InventoryReturn::TYPE_SUPPLIER : InventoryReturn::TYPE_CUSTOMER,
            'status' => InventoryReturn::STATUS_POSTED,
            'code' => $code,
            'original_document_id' => $fixture['documentId'],
            'partner_id' => $fixture['partnerId'],
            'warehouse_id' => $fixture['warehouseId'],
            'created_by' => $fixture['userId'],
            'return_date' => $now->toDateString(),
            'reason' => 'Kiểm thử hiển thị trạng thái trả hàng',
            'posted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('inventory_return_items')->insert([
            'inventory_return_id' => $returnId,
            'original_document_item_id' => $fixture['itemId'],
            'product_id' => $fixture['productId'],
            'serial_number_id' => $fixture['serialId'],
            'quantity' => 1,
            'disposition' => $documentType === 'purchase'
                ? InventoryReturnItem::DISPOSITION_RETURNED_SUPPLIER
                : InventoryReturnItem::DISPOSITION_RESTOCK,
            'unit_amount' => 100000,
            'serial_claim_key' => InventoryReturnItem::serialClaimKey($fixture['itemId'], $fixture['serialId']),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $code;
    }
}
