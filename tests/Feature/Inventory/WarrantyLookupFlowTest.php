<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Services\SerialWarrantyLookup;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarrantyLookupFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_lookup_mobile_camera_submits_the_existing_serial_form(): void
    {
        $view = file_get_contents(resource_path('views/warranty/index.blade.php'));
        $css = file_get_contents(public_path('css/graphite-catalog-v2.css'));

        $this->assertStringContainsString('id="warranty-lookup-form" method="GET"', $view);
        $this->assertStringContainsString('id="warranty-lookup-serial" name="serial"', $view);
        $this->assertStringContainsString('id="warranty-lookup-camera"', $view);
        $this->assertStringContainsString("trigger: document.getElementById('warranty-lookup-camera')", $view);
        $this->assertStringContainsString('input.form.requestSubmit();', $view);
        $this->assertStringContainsString("status: 'success'", $view);
        $this->assertStringContainsString('keepOpen: false', $view);
        $this->assertMatchesRegularExpression(
            '/\.graphite-warranty-lookup \.mobile-code-scan-trigger\s*\{\s*display:\s*none !important;/',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(max-width:\s*700px\).*?\.graphite-warranty-lookup \.mobile-code-scan-trigger\s*\{\s*display:\s*inline-flex !important;/s',
            $css,
        );
    }

    public function test_received_serials_are_found_across_inventory_lifecycle(): void
    {
        $fixture = $this->fixture();
        $serials = [
            'purchase' => $this->serial($fixture, 'PURCHASE', 'available', $fixture['active_source_item_id']),
            'opening' => $this->serial($fixture, 'OPENING', 'available'),
            'current' => $this->serial($fixture, 'CURRENT', 'available', $fixture['active_source_item_id']),
            'sold' => $this->serial($fixture, 'SOLD', 'sold', $fixture['active_source_item_id'], $fixture['sale_item_id']),
            'in_use' => $this->serial($fixture, 'IN-USE', 'in_use', $fixture['active_source_item_id']),
            'transferred' => $this->serial($fixture, 'TRANSFERRED', 'available', $fixture['active_source_item_id'], null, $fixture['to_warehouse_id']),
        ];
        DB::table('warehouse_transfers')->insert([
            'product_id' => $fixture['product_id'], 'from_warehouse_id' => $fixture['warehouse_id'], 'to_warehouse_id' => $fixture['to_warehouse_id'],
            'created_by' => $fixture['admin_id'], 'quantity' => 1, 'serials' => json_encode([$serials['transferred']]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail($fixture['admin_id']));
        foreach ($serials as $serial) {
            $this->get(route('warranty.index', ['serial' => $serial]))
                ->assertOk()
                ->assertViewHas('results', fn ($results) => $results->contains('serial', $serial));
        }
    }

    public function test_unreceived_and_unknown_serials_are_not_returned(): void
    {
        $fixture = $this->fixture();
        $unreceived = $this->serial($fixture, 'UNRECEIVED', 'available', received: false);
        $this->actingAs(User::query()->findOrFail($fixture['admin_id']));

        foreach ([$unreceived, 'UNKNOWN-'.uniqid()] as $serial) {
            $this->get(route('warranty.index', ['serial' => $serial]))
                ->assertOk()
                ->assertViewHas('results', fn ($results) => $results->isEmpty());
        }
    }

    public function test_lookup_renders_purchase_sale_and_manufacturer_warranty_states(): void
    {
        $fixture = $this->fixture();
        $active = $this->serial($fixture, 'ACTIVE', 'sold', $fixture['active_source_item_id'], $fixture['sale_item_id'], manufacturerUntil: now()->addDays(30)->toDateString());
        $expired = $this->serial($fixture, 'EXPIRED', 'available', $fixture['expired_source_item_id'], manufacturerUntil: now()->subDay()->toDateString());
        $none = $this->serial($fixture, 'NONE', 'available');
        $this->actingAs(User::query()->findOrFail($fixture['admin_id']));

        $this->get(route('warranty.index', ['serial' => $active]))
            ->assertOk()
            ->assertSee(__('ui.warranty_lookup.sold'))
            ->assertSee($fixture['buyer_name'])
            ->assertSee($fixture['buyer_phone'])
            ->assertSee($fixture['supplier_name'])
            ->assertSee($fixture['sale_warranty_name'])
            ->assertViewHas('warranties', fn ($items) => $items->first()->purchase->status === SerialWarrantyLookup::ACTIVE
                && $items->first()->manufacturer->status === SerialWarrantyLookup::ACTIVE
                && $items->first()->saleStatus === SerialWarrantyLookup::SOLD);
        $this->get(route('warranty.index', ['serial' => $expired]))
            ->assertViewHas('warranties', fn ($items) => $items->first()->purchase->status === SerialWarrantyLookup::EXPIRED
                && $items->first()->manufacturer->status === SerialWarrantyLookup::EXPIRED);
        $this->get(route('warranty.index', ['serial' => $none]))
            ->assertSee(__('ui.warranty_lookup.unsold'))
            ->assertSee(__('ui.warranty_lookup.supplier_none'))
            ->assertDontSee($fixture['buyer_name'])
            ->assertDontSee($fixture['buyer_phone'])
            ->assertViewHas('warranties', fn ($items) => $items->first()->purchase->status === SerialWarrantyLookup::NONE
                && $items->first()->manufacturer->status === SerialWarrantyLookup::NONE
                && $items->first()->saleStatus === SerialWarrantyLookup::UNSOLD
                && $items->first()->supplierName === null);
    }

    public function test_lookup_requires_warranty_view_permission(): void
    {
        $fixture = $this->fixture();
        $this->get(route('warranty.index'))->assertRedirect(route('login'));

        $employee = User::query()->create([
            'name' => 'Warranty Lookup Employee', 'email' => 'warranty-lookup-employee-'.uniqid().'@example.test',
            'password' => bcrypt('password'), 'role' => 'employee', 'active' => true,
        ]);
        DB::table('user_permissions')->insert([
            'user_id' => $employee->id,
            'module' => config('permissions.custom_marker.module', '__custom__'),
            'action' => config('permissions.custom_marker.action', 'permissions'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($employee)->get(route('warranty.index'))->assertForbidden();
    }

    private function fixture(): array
    {
        $now = now();
        $adminId = DB::table('users')->insertGetId(['name' => 'Warranty Lookup Admin', 'email' => 'warranty-lookup-'.uniqid().'@example.test', 'password' => bcrypt('password'), 'role' => 'super_admin', 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
        $categoryId = DB::table('product_categories')->insertGetId(['name' => 'Warranty Lookup Category '.uniqid(), 'vat_rate' => 0, 'created_at' => $now, 'updated_at' => $now]);
        $unitId = DB::table('units')->insertGetId(['name' => 'Warranty Lookup Unit '.uniqid(), 'serial_factor' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $warehouseId = DB::table('warehouses')->insertGetId(['name' => 'Warranty Lookup Warehouse '.uniqid(), 'is_default' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
        $toWarehouseId = DB::table('warehouses')->insertGetId(['name' => 'Warranty Lookup Destination '.uniqid(), 'is_default' => false, 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
        $productId = DB::table('products')->insertGetId(['product_category_id' => $categoryId, 'unit_id' => $unitId, 'name' => 'Warranty Lookup Product '.uniqid(), 'sku' => 'LOOKUP-'.uniqid(), 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
        $activeWarrantyId = DB::table('warranties')->insertGetId(['name' => 'Purchase warranty active', 'months' => 12, 'created_at' => $now, 'updated_at' => $now]);
        $expiredWarrantyId = DB::table('warranties')->insertGetId(['name' => 'Purchase warranty expired', 'months' => 6, 'created_at' => $now, 'updated_at' => $now]);
        $saleWarrantyName = 'Store warranty '.uniqid();
        $saleWarrantyId = DB::table('warranties')->insertGetId(['name' => $saleWarrantyName, 'months' => 12, 'created_at' => $now, 'updated_at' => $now]);
        $buyerName = 'Warranty Buyer '.uniqid();
        $buyerPhone = '0901234567';
        $buyerId = DB::table('partners')->insertGetId(['role' => 'customer', 'type' => 'individual', 'name' => $buyerName, 'phone' => $buyerPhone, 'address' => 'Địa chỉ kiểm thử', 'created_at' => $now, 'updated_at' => $now]);
        $supplierName = 'Warranty Supplier '.uniqid();
        $supplierId = DB::table('partners')->insertGetId(['role' => 'supplier', 'type' => 'company', 'name' => $supplierName, 'phone' => '0281234567', 'address' => 'Địa chỉ nhà cung cấp', 'created_at' => $now, 'updated_at' => $now]);
        $activeDocumentId = $this->document($adminId, $warehouseId, 'purchase', now()->subMonths(3)->toDateString(), $supplierId);
        $expiredDocumentId = $this->document($adminId, $warehouseId, 'purchase', now()->subYear()->toDateString(), $supplierId);
        $saleDocumentId = $this->document($adminId, $warehouseId, 'sale', now()->subMonth()->toDateString(), $buyerId);

        return [
            'admin_id' => $adminId, 'product_id' => $productId, 'warehouse_id' => $warehouseId, 'to_warehouse_id' => $toWarehouseId,
            'active_source_item_id' => $this->item($activeDocumentId, $productId, $activeWarrantyId),
            'expired_source_item_id' => $this->item($expiredDocumentId, $productId, $expiredWarrantyId),
            'sale_item_id' => $this->item($saleDocumentId, $productId, $saleWarrantyId),
            'sale_warranty_name' => $saleWarrantyName, 'buyer_name' => $buyerName, 'buyer_phone' => $buyerPhone, 'supplier_name' => $supplierName,
        ];
    }

    private function document(int $userId, int $warehouseId, string $type, string $date, ?int $partnerId = null): int
    {
        return DB::table('documents')->insertGetId([
            'partner_id' => $partnerId, 'created_by' => $userId, 'warehouse_id' => $warehouseId, 'type' => $type,
            'code' => strtoupper($type).'-LOOKUP-'.uniqid(), 'document_date' => $date, 'payment_method' => 'paid', 'payment_status' => 'paid',
            'subtotal' => 100000, 'tax_total' => 0, 'grand_total' => 100000, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function item(int $documentId, int $productId, int $warrantyId): int
    {
        return DB::table('document_items')->insertGetId([
            'document_id' => $documentId, 'product_id' => $productId, 'warranty_id' => $warrantyId, 'quantity' => 1,
            'gross_unit_price' => 100000, 'net_unit_price' => 100000, 'vat_rate' => 0, 'tax_amount' => 0, 'line_total' => 100000,
            'condition' => 'new', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function serial(array $fixture, string $prefix, string $status, ?int $sourceItemId = null, ?int $saleItemId = null, ?int $warehouseId = null, bool $received = true, ?string $manufacturerUntil = null): string
    {
        $serial = $prefix.'-'.uniqid();
        DB::table('serial_numbers')->insert([
            'product_id' => $fixture['product_id'], 'warehouse_id' => $warehouseId ?? $fixture['warehouse_id'],
            'source_document_item_id' => $sourceItemId, 'sale_document_item_id' => $saleItemId, 'serial' => $serial,
            'condition' => 'new', 'status' => $status, 'manufacturer_warranty_provider' => $manufacturerUntil ? 'Hãng kiểm thử' : null,
            'manufacturer_warranty_until' => $manufacturerUntil, 'received_at' => $received ? now() : null,
            'sold_at' => $saleItemId ? now()->subMonth() : null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $serial;
    }
}
