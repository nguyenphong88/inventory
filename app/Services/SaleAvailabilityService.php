<?php

namespace App\Services;

use App\Models\DocumentItem;
use App\Models\InventoryDocument;
use App\Models\Product;
use App\Models\SerialNumber;
use Illuminate\Support\Collection;

class SaleAvailabilityService
{
    /**
     * @param  Collection<int, Product>  $products
     * @return array<int, array{new:int, used:int, total:int, serial_factor:int}>
     */
    public function forProducts(Collection $products, int $warehouseId, ?int $editingDocumentId = null): array
    {
        $products = (new Product)->newCollection($products->all());
        $products->loadMissing('unit');
        $productIds = $products->modelKeys();

        if ($productIds === []) {
            return [];
        }

        $physical = SerialNumber::query()
            ->select(['product_id', 'condition'])
            ->selectRaw('COUNT(*) as aggregate')
            ->whereIn('product_id', $productIds)
            ->sellable($warehouseId)
            ->groupBy('product_id', 'condition')
            ->get()
            ->keyBy(fn ($row) => $row->product_id.':'.$row->condition);

        $reserved = DocumentItem::query()
            ->join('documents', 'documents.id', '=', 'document_items.document_id')
            ->select(['document_items.product_id', 'document_items.condition'])
            ->selectRaw('SUM(document_items.quantity) as aggregate')
            ->where('documents.type', 'sale')
            ->where('documents.fulfillment_mode', 'warehouse')
            ->whereIn('documents.fulfillment_status', ['pending', 'picking', 'ready'])
            ->where('documents.warehouse_id', $warehouseId)
            ->whereIn('document_items.product_id', $productIds)
            ->when($editingDocumentId, fn ($query) => $query->where('documents.id', '!=', $editingDocumentId))
            ->groupBy('document_items.product_id', 'document_items.condition')
            ->get()
            ->keyBy(fn ($row) => $row->product_id.':'.$row->condition);

        $editingDocument = $editingDocumentId
            ? InventoryDocument::query()->where('type', 'sale')->find($editingDocumentId)
            : null;
        $ownSold = collect();

        if ($editingDocument?->fulfillment_mode === 'direct') {
            $ownSold = SerialNumber::query()
                ->join('document_items', 'document_items.id', '=', 'serial_numbers.sale_document_item_id')
                ->select(['serial_numbers.product_id', 'serial_numbers.condition'])
                ->selectRaw('COUNT(*) as aggregate')
                ->where('document_items.document_id', $editingDocument->id)
                ->whereIn('serial_numbers.product_id', $productIds)
                ->groupBy('serial_numbers.product_id', 'serial_numbers.condition')
                ->get()
                ->keyBy(fn ($row) => $row->product_id.':'.$row->condition);
        }

        return $products->mapWithKeys(function (Product $product) use ($physical, $reserved, $ownSold): array {
            $factor = max(1, (int) $product->unit?->serial_factor);
            $availability = [];

            foreach (['new', 'used'] as $condition) {
                $key = $product->id.':'.$condition;
                $serialCount = (int) ($physical->get($key)?->aggregate ?? 0)
                    + (int) ($ownSold->get($key)?->aggregate ?? 0);
                $reservedUnits = (int) ($reserved->get($key)?->aggregate ?? 0);
                $availability[$condition] = max(0, intdiv($serialCount, $factor) - $reservedUnits);
            }

            return [
                $product->id => [
                    ...$availability,
                    'total' => $availability['new'] + $availability['used'],
                    'serial_factor' => $factor,
                ],
            ];
        })->all();
    }

    /**
     * @return array{new:int, used:int, total:int, serial_factor:int}
     */
    public function forProduct(Product $product, int $warehouseId, ?int $editingDocumentId = null): array
    {
        return $this->forProducts(collect([$product]), $warehouseId, $editingDocumentId)[$product->id];
    }
}
