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
$payload = [
    'type' => 'purchase',
    'document' => null,
    'partners' => Partner::query()->whereIn('role', ['supplier', 'both'])->get(),
    'products' => Product::query()->with(['unit', 'category'])->get(),
    'warranties' => Warranty::query()->get(),
    'warehouses' => Warehouse::query()->where('active', true)->get(),
    'vatTaxes' => VatTax::query()->where('active', true)->get(),
];

config(['inventory.vat_enabled' => true]);
$enabled = view('documents.form', $payload)->render();
foreach (['Danh sÃ¡ch VAT', 'class="vat-tax"', 'Tá»•ng thanh toÃ¡n sau VAT dá»± kiáº¿n', 'ÄÆ¡n giÃ¡ thanh toÃ¡n'] as $expected) {
    if (! str_contains($enabled, $expected)) throw new RuntimeException('VAT enabled UI missing: ' . $expected);
}

config(['inventory.vat_enabled' => false]);
$disabled = view('documents.form', $payload)->render();
if (str_contains($disabled, 'class="vat-tax"') || str_contains($disabled, '>Danh sÃ¡ch VAT</a>')) {
    throw new RuntimeException('VAT controls are visible while VAT is disabled.');
}

config(['inventory.vat_enabled' => true]);
$tax = VatTax::query()->first() ?? new VatTax(['name' => 'VAT', 'rate' => 10, 'active' => true]);
$taxForm = view('vat-taxes.form', [
    'tax' => $tax,
    'categories' => \App\Models\ProductCategory::query()->with('vatTax')->get(),
    'selectedCategoryIds' => $tax->exists ? $tax->categories()->pluck('id')->all() : [],
])->render();
if (! str_contains($taxForm, 'category_ids[]')) throw new RuntimeException('VAT category assignment UI missing.');

echo "VAT UI verification passed for enabled/disabled states and category assignment.\n";

