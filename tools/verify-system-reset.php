<?php

use App\Services\SystemDataResetService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Schema;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$service = app(SystemDataResetService::class);
$counts = $service->counts();
$required = [
    'products', 'product_categories', 'units', 'warranties', 'partners', 'documents', 'document_items',
    'serial_numbers', 'stock_movements', 'warehouses', 'warehouse_transfers', 'equipment_usages',
    'accounting_accounts', 'accounting_transactions', 'warranty_cases', 'managed_files', 'settings',
];

foreach ($required as $table) {
    if (Schema::hasTable($table) && ! array_key_exists($table, $counts)) {
        throw new RuntimeException("Reset list is missing table: {$table}");
    }
}

if (array_key_exists('users', $counts) || array_key_exists('sessions', $counts)) {
    throw new RuntimeException('Reset list must preserve users and the current session.');
}

echo 'System reset verification passed: '.count($counts)." data tables covered; users and current session preserved.\n";

