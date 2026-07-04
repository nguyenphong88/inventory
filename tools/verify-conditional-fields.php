<?php

use App\Models\Partner;
use App\Models\Product;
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

$individual = new Partner(['role' => 'customer', 'type' => 'individual']);
$partnerHtml = view('partners.form', ['partner' => $individual])->render();
if (preg_match_all('/<label[^>]*class="company-field"[^>]*\shidden\s*[^>]*>/', $partnerHtml) !== 2) {
    throw new RuntimeException('Individual partner company fields are not hidden initially.');
}

$payload = [
    'type' => 'sale', 'document' => null,
    'partners' => Partner::query()->whereIn('role', ['customer', 'both'])->get(),
    'products' => Product::query()->with(['unit', 'category'])->get(),
    'warranties' => Warranty::query()->get(),
    'warehouses' => Warehouse::query()->where('active', true)->get(),
    'vatTaxes' => VatTax::query()->where('active', true)->get(),
];
$documentHtml = view('documents.form', $payload)->render();
foreach (['company-only', 'debt-days-field', 'due-date-field'] as $field) {
    if (! preg_match('/<label[^>]*(?:class="[^"]*'.preg_quote($field, '/').'[^"]*"|id="'.preg_quote($field, '/').'")[^>]*\shidden\s*[^>]*>/', $documentHtml)) {
        throw new RuntimeException('Conditional field missing initial hidden state: ' . $field);
    }
}
if (str_contains($documentHtml, 'payment-status-display')) {
    throw new RuntimeException('Payment status display must not appear in document form.');
}

$css = file_get_contents(public_path('css/app.css'));
if (! str_contains($css, '[hidden]{display:none!important}')) {
    throw new RuntimeException('Global hidden rule is missing.');
}

echo "Conditional field verification passed for partner and payment forms.\n";

