<?php

use App\Http\Controllers\SessionConflictController;
use App\Models\LoginSessionRequest;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use App\Models\VatTax;
use App\Models\Warehouse;
use App\Models\Warranty;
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

$payload = [
    'type' => 'sale', 'document' => null,
    'partners' => Partner::query()->whereIn('role', ['customer', 'both'])->get(),
    'products' => Product::query()->with(['unit', 'category'])->get(),
    'warranties' => Warranty::query()->get(),
    'warehouses' => Warehouse::query()->where('active', true)->get(),
    'vatTaxes' => VatTax::query()->where('active', true)->get(),
];
$form = view('documents.form', $payload)->render();
foreach (['class="payment-fields full', 'Sá»‘ ngÃ y Ä‘Æ°á»£c cÃ´ng ná»£', 'NgÃ y Ä‘áº¿n háº¡n tráº£ ná»£'] as $expected) {
    if (! str_contains($form, $expected)) throw new RuntimeException('Payment UI missing: ' . $expected);
}

$index = file_get_contents(resource_path('views/documents/index.blade.php'));
foreach (['document-actions', 'payment-confirm', 'XÃ¡c nháº­n thanh toÃ¡n'] as $expected) {
    if (! str_contains($index, $expected)) throw new RuntimeException('Document action UI missing: ' . $expected);
}

$loginRequest = new LoginSessionRequest(['expires_at' => now()->addMilliseconds(14950)]);
$method = new ReflectionMethod(app(SessionConflictController::class), 'remainingSeconds');
$method->setAccessible(true);
$remaining = $method->invoke(app(SessionConflictController::class), $loginRequest);
if (! is_int($remaining) || $remaining < 14 || $remaining > 15) {
    throw new RuntimeException('Countdown is not a valid whole-second value.');
}

echo "UI polish verification passed: aligned payments/actions and integer countdown.\n";

