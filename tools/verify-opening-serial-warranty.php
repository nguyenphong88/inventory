<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\ProductController;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

DB::beginTransaction();
try {
    $user = User::query()->firstOrCreate(['email' => 'qa@example.test'], ['name' => 'QA', 'password' => bcrypt('password'), 'role' => 'admin']);
    auth()->login($user);
    Route::get('/products', fn () => 'ok')->name('products.index');
    $unit = Unit::query()->firstOrCreate(['name' => 'QA Unit'], ['serial_factor' => 1, 'active' => true]);
    $category = ProductCategory::query()->firstOrCreate(['name' => 'QA Category']);
    $warehouse = Warehouse::query()->where('is_default', true)->first() ?: Warehouse::query()->firstOrCreate(['name' => 'QA Warehouse'], ['location' => '', 'is_default' => true, 'active' => true]);
    $suffix = uniqid();
    $serials = ["QA-SN-A-{$suffix}", "QA-SN-B-{$suffix}"];
    $request = Request::create('/products', 'POST', [
        'name' => "Warranty opening QA {$suffix}",
        'sku' => "WQA-{$suffix}",
        'product_category_id' => $category->id,
        'unit_id' => $unit->id,
        'opening_stock' => 2,
        'opening_warehouse_id' => $warehouse->id,
        'opening_condition' => 'used',
        'opening_serials' => implode("\n", $serials),
        'opening_serial_warranties' => json_encode([
            $serials[0] => ['provider' => 'NPP A', 'until' => Carbon::now()->addMonths(3)->format('d/m/Y')],
            $serials[1] => ['provider' => 'NPP B', 'until' => Carbon::now()->addMonths(6)->format('d/m/Y')],
        ], JSON_UNESCAPED_UNICODE),
    ]);
    $request->setUserResolver(fn () => $user);
    app(ProductController::class)->store($request);
    $records = SerialNumber::query()->whereIn('serial', $serials)->orderBy('serial')->get();
    if ($records->count() !== 2 || $records->pluck('manufacturer_warranty_provider')->sort()->values()->all() !== ['NPP A', 'NPP B']) {
        throw new RuntimeException('Opening serial warranty was not saved per serial.');
    }
    echo "Opening serial warranty verification passed: manufacturer warranty can differ per serial.\n";
} finally {
    DB::rollBack();
}

