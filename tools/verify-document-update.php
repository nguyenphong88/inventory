<?php

use App\Models\InventoryDocument;
use App\Services\InventoryService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$document = InventoryDocument::query()->where('type', 'sale')->latest('id')->firstOrFail();
$document->load(['items.soldSerials']);
$data = [
    'type' => $document->type,
    'partner_id' => $document->partner_id,
    'document_date' => $document->document_date->toDateString(),
    'payment_method' => $document->payment_method,
    'payment_status' => $document->payment_status === 'overdue' ? 'unpaid' : $document->payment_status,
    'due_date' => $document->due_date?->toDateString(),
    'reference' => $document->reference,
    'note' => $document->note,
    'items' => $document->items->map(fn ($item) => [
        'product_id' => $item->product_id,
        'quantity' => $item->quantity,
        'serials' => $item->soldSerials->pluck('serial')->all(),
        'unit_price' => $item->gross_unit_price,
        'warranty_id' => $item->warranty_id,
        'condition' => $item->condition,
        'manufacturer_warranty_provider' => $item->manufacturer_warranty_provider,
        'manufacturer_warranty_until' => $item->manufacturer_warranty_until?->toDateString(),
        'show_manufacturer_warranty' => $item->show_manufacturer_warranty,
        'vat_rate' => $item->vat_rate,
    ])->all(),
];

DB::beginTransaction();
try {
    app(InventoryService::class)->updateDocument($document, $data, (int) $document->created_by);
    echo "Document update verification passed: {$document->code}\n";
} finally {
    DB::rollBack();
}

