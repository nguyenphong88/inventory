<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\AccountingAccount;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

DB::beginTransaction();
try {
    $user = User::query()->firstOrCreate(['email' => 'qa@example.test'], ['name' => 'QA', 'password' => bcrypt('password'), 'role' => 'admin']);
    $unit = Unit::query()->firstOrCreate(['name' => 'QA Unit'], ['serial_factor' => 1, 'active' => true]);
    AccountingAccount::query()->firstOrCreate(['type' => 'cash'], ['name' => 'QA Cash', 'opening_balance' => 0, 'active' => true]);
    $category = ProductCategory::query()->firstOrCreate(['name' => 'QA Category']);
    $warehouse = Warehouse::query()->where('is_default', true)->first() ?: Warehouse::query()->firstOrCreate(['name' => 'QA Warehouse'], ['location' => '', 'is_default' => true, 'active' => true]);
    $partner = Partner::query()->firstOrCreate(['phone' => '0900000000'], ['role' => 'supplier', 'type' => 'individual', 'name' => 'QA Supplier', 'address' => 'QA']);
    if (! in_array($partner->role, ['supplier', 'both'], true)) $partner->update(['role' => 'supplier']);

    $suffix = uniqid();
    $product = Product::query()->create([
        'name' => "Purchase warranty QA {$suffix}",
        'sku' => "PWQA-{$suffix}",
        'product_category_id' => $category->id,
        'unit_id' => $unit->id,
        'active' => true,
    ]);
    $serials = ["PWQA-A-{$suffix}", "PWQA-B-{$suffix}"];
    app(InventoryService::class)->createDocument([
        'type' => 'purchase',
        'partner_id' => $partner->id,
        'warehouse_id' => $warehouse->id,
        'document_date' => now()->toDateString(),
        'payment_method' => 'paid',
        'payment_channel' => null,
        'payment_status' => 'paid',
        'due_date' => null,
        'reference' => null,
        'shipping_method' => null,
        'shipping_cost' => 0,
        'shipments' => [],
        'note' => null,
        'items' => [[
            'product_id' => $product->id,
            'quantity' => 2,
            'serials' => implode("\n", $serials),
            'unit_price' => 100000,
            'warranty_id' => null,
            'condition' => 'used',
            'manufacturer_warranty_provider' => '',
            'manufacturer_warranty_until' => null,
            'manufacturer_warranties' => json_encode([
                $serials[0] => ['provider' => 'Hang A', 'until' => Carbon::now()->addMonths(3)->format('d/m/Y')],
                $serials[1] => ['provider' => 'Hang B', 'until' => Carbon::now()->addMonths(6)->format('d/m/Y')],
            ], JSON_UNESCAPED_UNICODE),
            'show_manufacturer_warranty' => false,
            'vat_tax_id' => null,
            'vat_rate' => 0,
        ]],
    ], $user->id);

    $providers = SerialNumber::query()->whereIn('serial', $serials)->pluck('manufacturer_warranty_provider', 'serial')->all();
    if (($providers[$serials[0]] ?? null) !== 'Hang A' || ($providers[$serials[1]] ?? null) !== 'Hang B') {
        throw new RuntimeException('Purchase serial warranty was not saved per serial.');
    }
    echo "Purchase serial warranty verification passed: manufacturer warranty can differ per received serial.\n";
} finally {
    DB::rollBack();
}

