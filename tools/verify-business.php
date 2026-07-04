<?php

use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warranty;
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
    $unit = Unit::query()->create(['name' => 'Verify pair ' . uniqid(), 'serial_factor' => 2]);
    $vat = VatTax::query()->create(['name' => 'VAT verify', 'rate' => 10, 'active' => true]);
    $category = ProductCategory::query()->create(['name' => 'Verify category ' . uniqid(), 'vat_rate' => 10, 'vat_tax_id' => $vat->id]);
    $warranty = Warranty::query()->firstOrCreate(['name' => 'Verify 12 months'], ['months' => 12]);
    $product = Product::query()->create(['name' => 'Verify product ' . uniqid(), 'sku' => 'VERIFY-' . uniqid(), 'unit_id' => $unit->id, 'product_category_id' => $category->id]);
    $supplier = Partner::query()->create(['role' => 'supplier', 'type' => 'individual', 'name' => 'Verify supplier', 'phone' => '0912345678', 'address' => 'Test']);
    $customer = Partner::query()->create(['role' => 'customer', 'type' => 'individual', 'name' => 'Verify customer', 'phone' => '0912345679', 'address' => 'Test']);
    $service = app(InventoryService::class);
    $purchase = $service->createDocument(['type' => 'purchase', 'partner_id' => $supplier->id, 'document_date' => today()->toDateString(), 'payment_method' => 'paid', 'payment_status' => 'paid', 'items' => [[
        'product_id' => $product->id, 'quantity' => 1, 'serials' => ['VERIFY-A', 'VERIFY-B'], 'unit_price' => 1100000, 'warranty_id' => $warranty->id, 'condition' => 'new',
    ]]], $user->id);
    if ($purchase->subtotal !== 1000000 || $purchase->tax_total !== 100000 || $purchase->grand_total !== 1100000) throw new RuntimeException('VAT inclusive calculation failed.');
    $sale = $service->createDocument(['type' => 'sale', 'partner_id' => $customer->id, 'document_date' => today()->toDateString(), 'payment_method' => 'paid', 'payment_status' => 'paid', 'items' => [[
        'product_id' => $product->id, 'quantity' => 1, 'serials' => ['VERIFY-A', 'VERIFY-B'], 'unit_price' => 2200000, 'warranty_id' => $warranty->id,
    ]]], $user->id);
    if ($product->fresh()->stock_quantity !== 0) throw new RuntimeException('Stock ledger did not return to zero.');
    if (SerialNumber::query()->where('product_id', $product->id)->where('status', 'sold')->count() !== 2) throw new RuntimeException('Serial sale status failed.');
    $service->deleteDocument($sale);
    if ($product->fresh()->stock_quantity !== 1 || SerialNumber::query()->where('product_id', $product->id)->where('status', 'available')->count() !== 2) throw new RuntimeException('Sale reversal failed.');
    $service->deleteDocument($purchase);
    if ($product->fresh()->stock_quantity !== 0 || SerialNumber::query()->where('product_id', $product->id)->exists()) throw new RuntimeException('Purchase reversal failed.');
    echo "Business verification passed: {$purchase->code}, {$sale->code}\n";
} finally {
    DB::rollBack();
}

