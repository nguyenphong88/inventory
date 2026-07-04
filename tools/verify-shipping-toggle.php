<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\InventoryDocument;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

function assertTrue(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$user = User::query()->first() ?? new User(['name' => 'Admin', 'role' => 'admin']);
Auth::setUser($user);
View::share('errors', new ViewErrorBag());

$warehouse = new Warehouse(['name' => 'Kho máº·c Ä‘á»‹nh', 'is_default' => true, 'active' => true]);
$warehouse->id = 1;

$payload = [
    'type' => 'sale',
    'document' => null,
    'partners' => collect(),
    'products' => collect(),
    'warranties' => collect(),
    'vatTaxes' => collect(),
    'warehouses' => collect([$warehouse]),
    'shippingMethods' => collect(),
    'users' => collect([$user]),
];

config(['inventory.shipping_enabled' => true]);
$form = View::make('documents.form', $payload)->render();
assertTrue(str_contains($form, 'id="shipment-list"'), 'Document form should show shipment block when enabled.');
assertTrue(str_contains($form, 'data-ship-name="charge_amount"'), 'Document form should show shipment charge when enabled.');

$accounting = file_get_contents(base_path('resources/views/accounting/index.blade.php'));
assertTrue(str_contains($accounting, 'Chi phÃ­ váº­n chuyá»ƒn'), 'Accounting suggestions should show shipping category when enabled.');

config(['inventory.shipping_enabled' => false]);
$form = View::make('documents.form', $payload)->render();
assertTrue(! str_contains($form, 'id="shipment-list"'), 'Document form should hide shipment block when disabled.');
assertTrue(! str_contains($form, 'data-ship-name="charge_amount"'), 'Document form should hide shipment charge when disabled.');

$warrantyForm = View::make('warranty-cases.form', [
    'products' => collect(),
    'categories' => collect(),
    'units' => collect(),
    'customers' => collect(),
    'users' => collect(),
    'shippingMethods' => collect(),
])->render();
assertTrue(! str_contains($warrantyForm, 'id="shipment-list"'), 'Warranty intake should hide shipment block when disabled.');
assertTrue(! str_contains($warrantyForm, 'data-ship-name="charge_amount"'), 'Warranty intake should hide shipment charge when disabled.');

assertTrue(str_contains($accounting, "config('inventory.shipping_enabled')"), 'Accounting shipping category should be guarded by the shipping toggle.');

$document = new InventoryDocument(['grand_total' => 1500000, 'shipping_cost' => 200000]);
$method = new ReflectionMethod(AccountingService::class, 'payableTotal');
$method->setAccessible(true);
assertTrue($method->invoke(new AccountingService(), $document) === 1300000, 'Accounting total should exclude shipping when disabled.');

config(['inventory.shipping_enabled' => true]);
assertTrue($method->invoke(new AccountingService(), $document) === 1500000, 'Accounting total should include shipping when enabled.');

echo "OK shipping toggle\n";

