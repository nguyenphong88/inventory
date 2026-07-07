<?php

use App\Models\Partner;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\VatTax;
use App\Models\Warehouse;
use App\Models\Warranty;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Auth::login(User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail());
view()->share('errors', new ViewErrorBag());

foreach (['purchase', 'sale'] as $type) {
    $roles = $type === 'purchase' ? ['supplier', 'both'] : ['customer', 'both'];
    $html = view('documents.form', [
        'type' => $type,
        'document' => null,
        'partners' => Partner::query()->whereIn('role', $roles)->get(),
        'products' => Product::query()->with(['unit', 'category'])->get(),
        'warranties' => Warranty::query()->get(),
        'warehouses' => Warehouse::query()->where('active', true)->get(),
        'vatTaxes' => VatTax::query()->where('active', true)->get(),
    ])->render();

    foreach (['document-item-count', __('ui.documents.items_count', ['count' => '']), "list.children.length"] as $expected) {
        if (! str_contains($html, $expected)) throw new RuntimeException("{$type} form missing item counter: {$expected}");
    }
}

echo "Document item counter verification passed for purchase and sale forms.\n";

