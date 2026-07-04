<?php

use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use App\Models\VatTax;
use App\Services\InventoryService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::beginTransaction();
try {
    config(['inventory.vat_enabled' => true, 'inventory.used_goods_enabled' => true]);
    $user = User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail();
    $unit = Unit::query()->create(['name' => 'VAT unit ' . uniqid(), 'serial_factor' => 1]);
    $vat8 = VatTax::query()->create(['name' => 'VAT test', 'rate' => 8, 'active' => true]);
    $vat10 = VatTax::query()->create(['name' => 'VAT test', 'rate' => 10, 'active' => true]);
    $category8 = ProductCategory::query()->create(['name' => 'VAT category 8 ' . uniqid(), 'vat_tax_id' => $vat8->id, 'vat_rate' => 8]);
    $category10 = ProductCategory::query()->create(['name' => 'VAT category 10 ' . uniqid(), 'vat_tax_id' => $vat10->id, 'vat_rate' => 10]);
    $new8 = Product::query()->create(['name' => 'VAT product 8 ' . uniqid(), 'sku' => 'VAT8-' . uniqid(), 'unit_id' => $unit->id, 'product_category_id' => $category8->id]);
    $new10 = Product::query()->create(['name' => 'VAT product 10 ' . uniqid(), 'sku' => 'VAT10-' . uniqid(), 'unit_id' => $unit->id, 'product_category_id' => $category10->id]);
    $used = Product::query()->create(['name' => 'VAT used product ' . uniqid(), 'sku' => 'VATU-' . uniqid(), 'unit_id' => $unit->id, 'product_category_id' => $category10->id]);
    $supplier = Partner::query()->create(['role' => 'supplier', 'type' => 'individual', 'name' => 'VAT supplier', 'phone' => '0900000001', 'address' => 'Test']);

    $document = app(InventoryService::class)->createDocument([
        'type' => 'purchase', 'partner_id' => $supplier->id, 'document_date' => today()->toDateString(),
        'payment_method' => 'paid', 'payment_status' => 'paid',
        'items' => [
            ['product_id' => $new8->id, 'quantity' => 1, 'serials' => ['VAT-8'], 'unit_price' => 108000, 'condition' => 'new', 'vat_tax_id' => $vat8->id],
            ['product_id' => $new10->id, 'quantity' => 1, 'serials' => ['VAT-10'], 'unit_price' => 110000, 'condition' => 'new', 'vat_tax_id' => $vat10->id],
            ['product_id' => $used->id, 'quantity' => 1, 'serials' => ['VAT-USED'], 'unit_price' => 100000, 'condition' => 'used', 'vat_tax_id' => $vat10->id],
        ],
    ], $user->id)->load(['items.product.unit', 'items.sourceSerials', 'partner', 'creator']);

    if ($document->subtotal !== 300000 || $document->tax_total !== 18000 || $document->grand_total !== 318000) {
        throw new RuntimeException('Mixed VAT totals are incorrect.');
    }
    if ($document->items->last()->vat_tax_id !== null || (float) $document->items->last()->vat_rate !== 0.0) {
        throw new RuntimeException('Used goods incorrectly received VAT.');
    }

    config(['inventory.vat_enabled' => false]);
    $vatDisabled = app(InventoryService::class)->createDocument([
        'type' => 'purchase', 'partner_id' => $supplier->id, 'document_date' => today()->toDateString(),
        'payment_method' => 'paid', 'payment_status' => 'paid',
        'items' => [[
            'product_id' => $new10->id, 'quantity' => 1, 'serials' => ['VAT-OFF'], 'unit_price' => 110000,
            'condition' => 'new', 'vat_tax_id' => $vat10->id,
        ]],
    ], $user->id);
    if ($vatDisabled->subtotal !== 110000 || $vatDisabled->tax_total !== 0 || $vatDisabled->grand_total !== 110000) {
        throw new RuntimeException('VAT was calculated while the feature was disabled.');
    }

    config(['inventory.vat_enabled' => true]);
    $html = view('documents.print', [
        'document' => $document, 'type' => 'purchase', 'amountInWords' => 'ba trÄƒm mÆ°á»i tÃ¡m nghÃ¬n Ä‘á»“ng',
        'autoPrint' => false, 'settings' => collect(), 'logoDataUri' => null,
    ])->render();
    foreach (['VAT test 8%', 'VAT test 10%', '100.000Ä‘', '318.000Ä‘'] as $expected) {
        if (! str_contains($html, $expected)) throw new RuntimeException('Print output missing: ' . $expected);
    }
    echo "VAT verification passed: {$document->code}, subtotal 300.000, VAT 18.000, total 318.000\n";
} finally {
    DB::rollBack();
}

