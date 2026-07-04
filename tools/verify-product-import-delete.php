<?php

use App\Http\Controllers\ProductController;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::beginTransaction();
try {
    $admin = User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail();
    Auth::login($admin);
    $warehouseId = Warehouse::defaultId();
    $unit = Unit::query()->firstOrFail();
    $product = Product::query()->create([
        'name' => 'Verify imported product ' . uniqid(),
        'sku' => 'VERIFY-IMPORT-' . uniqid(),
        'unit_id' => $unit->id,
    ]);
    StockMovement::query()->create([
        'product_id' => $product->id,
        'warehouse_id' => $warehouseId,
        'user_id' => $admin->id,
        'type' => 'opening',
        'quantity_delta' => 1,
        'reference' => 'IMPORT-' . $product->id,
    ]);
    SerialNumber::query()->create([
        'product_id' => $product->id,
        'warehouse_id' => $warehouseId,
        'serial' => 'VERIFY-IMPORT-SERIAL-' . uniqid(),
        'condition' => 'used',
        'status' => 'available',
    ]);
    ProductPrice::query()->create([
        'product_id' => $product->id,
        'type' => 'sale',
        'price' => 1000000,
        'effective_at' => now(),
    ]);

    app(ProductController::class)->destroy($product);
    if (Product::query()->whereKey($product->id)->exists()) throw new RuntimeException('Opening-only product was not deleted.');
    if (StockMovement::query()->where('product_id', $product->id)->exists()) throw new RuntimeException('Opening movement was not removed.');
    if (SerialNumber::query()->where('product_id', $product->id)->exists()) throw new RuntimeException('Opening serial was not removed.');
    if (ProductPrice::query()->where('product_id', $product->id)->exists()) throw new RuntimeException('Unused price was not removed.');

    $importView = file_get_contents(dirname(__DIR__) . '/resources/views/products/import.blade.php');
    foreach (['condition_col', 'default_condition', 'TÃ¬nh tráº¡ng máº·c Ä‘á»‹nh'] as $expected) {
        if (! str_contains($importView, $expected)) throw new RuntimeException('Import condition control is missing: ' . $expected);
    }
    $controllerSource = file_get_contents(dirname(__DIR__) . '/app/Http/Controllers/ProductImportController.php');
    if (! str_contains($controllerSource, "'condition' => \$condition")) throw new RuntimeException('Imported serial condition is not persisted.');

    echo "Product import/delete verification passed: explicit condition and safe opening-stock deletion.\n";
} finally {
    DB::rollBack();
}

