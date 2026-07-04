<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Auth::login(User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail());
view()->share('errors', new ViewErrorBag());
$items = Product::query()->with(['category', 'unit'])->limit(3)->get();
$products = new LengthAwarePaginator($items, $items->count(), 30, 1, ['path' => route('products.index')]);
$html = view('products.index', [
    'products' => $products,
    'suggestions' => $items,
])->render();

foreach (['product-mobile-list', 'product-mobile-summary', 'product-mobile-detail', 'product-icon-button edit', 'product-desktop-table'] as $expected) {
    if (! str_contains($html, $expected)) throw new RuntimeException('Product mobile UI missing: ' . $expected);
}
if ($items->isNotEmpty() && ! str_contains($html, 'aria-controls="product-detail-' . $items->first()->id . '"')) {
    throw new RuntimeException('Expandable product details are not linked correctly.');
}

echo "Product mobile UI verification passed for {$items->count()} products.\n";

