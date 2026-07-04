<?php

use App\Http\Controllers\DocumentController;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$user = User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail();
Auth::login($user);
view()->share('errors', new ViewErrorBag());
$product = Product::query()->firstOrFail();
$supplier = Partner::query()->whereIn('role', ['supplier', 'both'])->firstOrFail();
$warehouse = Warehouse::query()->where('active', true)->firstOrFail();
$controller = app(DocumentController::class);
$method = new ReflectionMethod($controller, 'validatedDocument');
$method->setAccessible(true);

$base = [
    'partner_id' => $supplier->id,
    'warehouse_id' => $warehouse->id,
    'document_date' => '13/06/2026',
    'reference' => null,
    'note' => null,
    'items' => [[
        'product_id' => $product->id,
        'quantity' => 1,
        'serials' => 'PAYMENT-TEST',
        'unit_price' => 100000,
        'condition' => 'new',
    ]],
];

$validate = function (array $payload) use ($method, $controller, $user): array {
    $request = Request::create('/documents/purchase', 'POST', $payload);
    $request->setUserResolver(fn () => $user);
    app()->instance('request', $request);
    return $method->invoke($controller, $request, 'purchase');
};

$paid = $validate($base + ['payment_method' => 'paid', 'payment_status' => 'unpaid']);
if ($paid['payment_status'] !== 'paid' || $paid['due_date'] !== null) {
    throw new RuntimeException('Immediate payment was not normalized to paid.');
}

$debt = $validate($base + ['payment_method' => 'debt', 'payment_status' => 'paid', 'debt_days' => 30]);
if ($debt['payment_status'] !== 'unpaid' || $debt['due_date'] !== '2026-07-13') {
    throw new RuntimeException('Debt payment status or due date is incorrect.');
}

echo "Payment logic verification passed: immediate=paid, debt due 13/07/2026.\n";

