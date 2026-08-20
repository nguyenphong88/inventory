<?php

namespace App\Services;

use App\Models\DocumentItem;
use App\Models\InventoryDocument;
use App\Models\InventoryZone;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\SerialBatch;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\VatTax;
use App\Models\Warehouse;
use App\Support\SerialUniqueness;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    private const MAX_MONEY = 999999999999;

    public function createDocument(array $data, int $userId): InventoryDocument
    {
        return DB::transaction(function () use ($data, $userId): InventoryDocument {
            $warehouseSale = $data['type'] === 'sale'
                && ($data['fulfillment_mode'] ?? 'direct') === 'warehouse';
            $document = InventoryDocument::query()->create([
                ...$this->headerData($data),
                'fulfillment_mode' => $warehouseSale ? 'warehouse' : 'direct',
                'fulfillment_status' => $warehouseSale ? 'pending' : 'not_required',
                'created_by' => $userId,
                'code' => $this->nextCode($data['type']),
                'subtotal' => 0,
                'tax_total' => 0,
                'grand_total' => 0,
            ]);

            $warehouseSale
                ? $this->writePendingWarehouseSaleItems($document, $data)
                : $this->writeItems($document, $data, $userId);
            app(ShipmentService::class)->replaceForDocument($document, $data['shipments'] ?? []);
            if (! $warehouseSale) {
                app(AccountingService::class)->syncDocument($document->fresh(), $userId);
            }
            ActivityLogger::record($data['type'] . '.created', $document, null, $document->fresh()->toArray());

            return $document->fresh(['items', 'partner']);
        }, 3);
    }

    public function updateDocument(InventoryDocument $document, array $data, int $userId): InventoryDocument
    {
        return DB::transaction(function () use ($document, $data, $userId): InventoryDocument {
            $document = InventoryDocument::query()->lockForUpdate()->findOrFail($document->getKey());
            $document->load(['items.sourceSerials', 'items.soldSerials']);
            $before = $document->toArray();
            if ($document->fulfillment_mode === 'warehouse'
                && ! in_array($document->fulfillment_status, ['pending', 'returned'], true)) {
                throw ValidationException::withMessages([
                    'document' => __('ui.warehouse_fulfillment.edit_locked'),
                ]);
            }

            if ($document->type === 'sale') {
                $warrantyCases = $this->lockedSaleWarrantyCases($document);
                if ($warrantyCases->isNotEmpty()) {
                    $this->assertProtectedSaleHistoryUnchanged($document, $data, $warrantyCases);
                    $document->update($this->warrantySafeHeaderData($data));
                    app(ShipmentService::class)->replaceForDocument($document, $data['shipments'] ?? []);
                    app(AccountingService::class)->syncDocument($document->fresh(), $userId);
                    ActivityLogger::record('document.updated', $document, $before, $document->fresh()->toArray());

                    return $document->fresh(['items', 'partner']);
                }
            }

            $this->reverseDocument($document, false);
            $warehouseSale = $data['type'] === 'sale'
                && ($data['fulfillment_mode'] ?? 'direct') === 'warehouse';
            $document->update([
                ...$this->headerData($data),
                'fulfillment_mode' => $warehouseSale ? 'warehouse' : 'direct',
                'fulfillment_status' => $warehouseSale ? 'pending' : 'not_required',
                'warehouse_assigned_to' => null,
                'warehouse_started_at' => null,
                'fulfilled_at' => null,
                'fulfilled_by' => null,
                'subtotal' => 0,
                'tax_total' => 0,
                'grand_total' => 0,
            ]);

            $warehouseSale
                ? $this->writePendingWarehouseSaleItems($document, $data)
                : $this->writeItems($document, $data, $userId);
            app(ShipmentService::class)->replaceForDocument($document, $data['shipments'] ?? []);
            if (! $warehouseSale) {
                app(AccountingService::class)->syncDocument($document->fresh(), $userId);
            }
            ActivityLogger::record('document.updated', $document, $before, $document->fresh()->toArray());

            return $document->fresh(['items', 'partner']);
        }, 3);
    }

    public function deleteDocument(InventoryDocument $document): void
    {
        DB::transaction(function () use ($document): void {
            $document = InventoryDocument::query()->lockForUpdate()->findOrFail($document->getKey());
            $document->load(['items.sourceSerials', 'items.soldSerials']);
            $before = $document->toArray();
            if ($document->fulfillment_mode === 'warehouse'
                && ! in_array($document->fulfillment_status, ['pending', 'returned'], true)) {
                throw ValidationException::withMessages([
                    'document' => __('ui.warehouse_fulfillment.delete_locked'),
                ]);
            }

            $this->reverseDocument($document, true);
            $document->delete();
            ActivityLogger::record('document.deleted', $document, $before, null);
        }, 3);
    }

    private function writeItems(InventoryDocument $document, array $data, int $userId): void
    {
        $subtotal = $taxTotal = $grandTotal = 0;
        if ($document->type === 'sale') {
            $productIds = collect($data['items'])
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values();
            Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->get();
        }
        $reservationToken = null;
        $reservedSerials = [];
        if ($document->type === 'sale') {
            $reservedSerials = collect($data['items'])
                ->flatMap(fn ($item) => $this->normalizeSerials($item['serials'] ?? []))
                ->unique()
                ->values()
                ->all();
        }

        foreach ($data['items'] as $index => $payload) {
            $product = Product::query()
                ->with(['unit', 'category.vatTax'])
                ->lockForUpdate()
                ->findOrFail($payload['product_id']);

            if ($document->type === 'quotation') {
                [$lineNet, $taxAmount, $lineGross] = $this->writeQuotationItem($document, $product, $payload);
                $subtotal += $lineNet;
                $taxTotal += $taxAmount;
                $grandTotal += $lineGross;
                continue;
            }

            $serials = $this->normalizeSerials($payload['serials'] ?? []);
            $requiredSerials = (int) $payload['quantity'] * $this->serialFactorForProduct($product, $index);
            $this->validateSerialCount($serials, $requiredSerials, $index);

            if ($document->type === 'sale') {
                $this->assertDirectSaleCapacity(
                    $document,
                    $product,
                    $condition = config('inventory.used_goods_enabled')
                        ? ($payload['condition'] ?? 'new')
                        : 'new',
                    (int) $payload['quantity'],
                    $requiredSerials,
                    $index,
                );
                $metadata = $this->saleSerialMetadata($product, $serials, $index, (int) $document->warehouse_id);
                $reservationToken = app(SerialReservationService::class)->claimForCommit(
                    $serials,
                    'sale',
                    $userId,
                    $reservationToken ?? ($data['_serial_reservation_token'] ?? null),
                );
                $condition = $metadata['condition'];
                $payload['manufacturer_warranty_provider'] = $metadata['manufacturer_warranty_provider'];
                $payload['manufacturer_warranty_until'] = $metadata['manufacturer_warranty_until'];
                $payload['show_manufacturer_warranty'] = (bool) ($payload['show_manufacturer_warranty'] ?? false)
                    && $condition === 'used'
                    && filled($metadata['manufacturer_warranty_until']);
            } else {
                $condition = config('inventory.used_goods_enabled') ? ($payload['condition'] ?? 'new') : 'new';
                if ($document->type === 'purchase') {
                    $payload['show_manufacturer_warranty'] = $condition === 'used';
                }
            }

            $vatTax = $this->resolveVatTax($product, $condition, $payload);
            $vatRate = (float) ($vatTax?->rate ?? 0);
            $grossUnitPrice = (int) $payload['unit_price'];
            $netUnitPrice = $vatRate > 0 ? (int) round($grossUnitPrice / (1 + $vatRate / 100)) : $grossUnitPrice;
            $lineGross = $grossUnitPrice * (int) $payload['quantity'];
            $lineNet = $netUnitPrice * (int) $payload['quantity'];
            $taxAmount = $lineGross - $lineNet;

            $this->ensureLineTotalWithinLimit($lineGross);

            $item = $document->items()->create([
                ...$payload,
                'condition' => $condition,
                'gross_unit_price' => $grossUnitPrice,
                'net_unit_price' => $netUnitPrice,
                'vat_tax_id' => $vatTax?->getKey(),
                'vat_name' => $vatTax?->name,
                'vat_rate' => $vatRate,
                'tax_amount' => $taxAmount,
                'line_total' => $lineGross,
            ]);

            $document->type === 'purchase'
                ? $this->receiveSerials($item, $product, $serials, $payload, $userId)
                : $this->sellSerials($item, $serials, $index);

            StockMovement::query()->create([
                'product_id' => $product->getKey(),
                'warehouse_id' => $document->warehouse_id,
                'document_id' => $document->getKey(),
                'user_id' => $userId,
                'type' => $document->type,
                'condition' => $condition,
                'quantity_delta' => $document->type === 'purchase' ? (int) $payload['quantity'] : -(int) $payload['quantity'],
                'unit_cost' => $netUnitPrice,
                'reference' => $document->code,
            ]);

            ProductPrice::query()->create([
                'product_id' => $product->getKey(),
                'document_item_id' => $item->getKey(),
                'type' => $document->type,
                'price' => $grossUnitPrice,
                'effective_at' => now(),
            ]);

            $subtotal += $lineNet;
            $taxTotal += $taxAmount;
            $grandTotal += $lineGross;
        }

        if (config('inventory.shipping_enabled')) {
            $grandTotal += (int) $document->shipping_cost;
        }

        $this->ensureDocumentTotalWithinLimit($subtotal, $taxTotal, $grandTotal);

        $document->update([
            'subtotal' => $subtotal,
            'tax_total' => $taxTotal,
            'grand_total' => $grandTotal,
        ]);

        if ($reservationToken) {
            app(SerialReservationService::class)->release($reservedSerials, $userId, $reservationToken);
        }
    }

    private function writePendingWarehouseSaleItems(InventoryDocument $document, array $data): void
    {
        $productIds = collect($data['items'])
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();
        Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->get();

        $subtotal = $taxTotal = $grandTotal = 0;
        foreach ($data['items'] as $index => $payload) {
            $product = Product::query()->with(['unit', 'category.vatTax'])->findOrFail($payload['product_id']);
            $condition = config('inventory.used_goods_enabled')
                ? ($payload['condition'] ?? 'new')
                : 'new';
            $quantity = (int) $payload['quantity'];
            $factor = $this->serialFactorForProduct($product, $index);

            $availableSerials = SerialNumber::query()
                ->where('product_id', $product->getKey())
                ->sellable((int) $document->warehouse_id)
                ->where('condition', $condition)
                ->lockForUpdate()
                ->count();
            $reservedQuantity = DocumentItem::query()
                ->join('documents', 'documents.id', '=', 'document_items.document_id')
                ->where('documents.type', 'sale')
                ->where('documents.fulfillment_mode', 'warehouse')
                ->whereIn('documents.fulfillment_status', ['pending', 'picking', 'ready'])
                ->where('documents.warehouse_id', $document->warehouse_id)
                ->where('document_items.product_id', $product->getKey())
                ->where('document_items.condition', $condition)
                ->sum('document_items.quantity');
            $availableQuantity = intdiv((int) $availableSerials, $factor) - (int) $reservedQuantity;
            if ($availableQuantity < $quantity) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => __('ui.warehouse_fulfillment.insufficient_stock', [
                        'product' => $product->name,
                        'available' => max(0, $availableQuantity),
                    ]),
                ]);
            }

            $vatTax = $this->resolveVatTax($product, $condition, $payload);
            $vatRate = (float) ($vatTax?->rate ?? 0);
            $grossUnitPrice = (int) $payload['unit_price'];
            $netUnitPrice = $vatRate > 0 ? (int) round($grossUnitPrice / (1 + $vatRate / 100)) : $grossUnitPrice;
            $lineGross = $grossUnitPrice * $quantity;
            $lineNet = $netUnitPrice * $quantity;
            $taxAmount = $lineGross - $lineNet;
            $this->ensureLineTotalWithinLimit($lineGross);

            $document->items()->create([
                ...$payload,
                'condition' => $condition,
                'gross_unit_price' => $grossUnitPrice,
                'net_unit_price' => $netUnitPrice,
                'vat_tax_id' => $vatTax?->getKey(),
                'vat_name' => $vatTax?->name,
                'vat_rate' => $vatRate,
                'tax_amount' => $taxAmount,
                'line_total' => $lineGross,
            ]);
            $subtotal += $lineNet;
            $taxTotal += $taxAmount;
            $grandTotal += $lineGross;
        }

        if (config('inventory.shipping_enabled')) {
            $grandTotal += (int) $document->shipping_cost;
        }
        $this->ensureDocumentTotalWithinLimit($subtotal, $taxTotal, $grandTotal);
        $document->update([
            'subtotal' => $subtotal,
            'tax_total' => $taxTotal,
            'grand_total' => $grandTotal,
        ]);
    }

    private function writeQuotationItem(InventoryDocument $document, Product $product, array $payload): array
    {
        $condition = config('inventory.used_goods_enabled') ? ($payload['condition'] ?? 'new') : 'new';
        $vatTax = $this->resolveVatTax($product, $condition, $payload);
        $vatRate = (float) ($vatTax?->rate ?? 0);
        $grossUnitPrice = (int) $payload['unit_price'];
        $netUnitPrice = $vatRate > 0 ? (int) round($grossUnitPrice / (1 + $vatRate / 100)) : $grossUnitPrice;
        $lineGross = $grossUnitPrice * (int) $payload['quantity'];
        $lineNet = $netUnitPrice * (int) $payload['quantity'];
        $taxAmount = $lineGross - $lineNet;

        $this->ensureLineTotalWithinLimit($lineGross);

        $document->items()->create([
            ...$payload,
            'condition' => $condition,
            'gross_unit_price' => $grossUnitPrice,
            'net_unit_price' => $netUnitPrice,
            'vat_tax_id' => $vatTax?->id,
            'vat_name' => $vatTax?->name,
            'vat_rate' => $vatRate,
            'tax_amount' => $taxAmount,
            'line_total' => $lineGross,
        ]);

        return [$lineNet, $taxAmount, $lineGross];
    }

    private function resolveVatTax(Product $product, string $condition, array $payload): ?VatTax
    {
        if (! config('inventory.vat_enabled') || $condition !== 'new') {
            return null;
        }

        $vatTaxId = $payload['vat_tax_id'] ?? $product->category?->vat_tax_id;

        return $vatTaxId ? VatTax::query()->where('active', true)->find($vatTaxId) : null;
    }

    private function ensureLineTotalWithinLimit(int $lineGross): void
    {
        if ($lineGross > self::MAX_MONEY) {
            throw ValidationException::withMessages([
                'items' => __('ui.inventory_service.line_total_too_large'),
            ]);
        }
    }

    private function ensureDocumentTotalWithinLimit(int $subtotal, int $taxTotal, int $grandTotal): void
    {
        foreach ([$subtotal, $taxTotal, $grandTotal] as $amount) {
            if ($amount > self::MAX_MONEY) {
                throw ValidationException::withMessages([
                    'document' => __('ui.inventory_service.document_total_too_large'),
                ]);
            }
        }
    }

    private function reverseDocument(InventoryDocument $document, bool $deleting): void
    {
        if ($document->type === 'quotation') {
            $document->items()->delete();
            return;
        }

        if ($document->type === 'purchase') {
            foreach ($document->items as $index => $item) {
                if ($item->sourceSerials()->where('status', '!=', 'available')->exists()
                    || $item->sourceSerials()->where('warehouse_id', '!=', $document->warehouse_id)->exists()) {
                    throw ValidationException::withMessages([
                        'document' => __('ui.inventory_service.purchase_document_locked', [
                            'action' => $deleting
                                ? __('ui.inventory_service.action_delete')
                                : __('ui.inventory_service.action_edit'),
                            'line' => $index + 1,
                        ]),
                    ]);
                }

                $item->sourceSerials()->delete();
            }
        } else {
            $warrantyCases = $this->lockedSaleWarrantyCases($document);

            if ($warrantyCases->isNotEmpty()) {
                $this->throwSaleWarrantyLock($warrantyCases, $deleting);
            }

            $soldSerials = $document->items->flatMap->soldSerials;
            $sellableZone = InventoryZone::ensureSystemZones((int) $document->warehouse_id)[InventoryZone::SELLABLE];
            SerialNumber::query()->whereKey($soldSerials->pluck('id'))->update([
                'sale_document_item_id' => null,
                'inventory_zone_id' => $sellableZone->getKey(),
                'status' => 'available',
                'disposition' => null,
                'sold_at' => null,
            ]);
        }

        StockMovement::query()->where('document_id', $document->id)->delete();
        $document->items()->delete();
    }

    private function lockedSaleWarrantyCases(InventoryDocument $document)
    {
        $itemIds = $document->items->pluck('id');
        $soldSerials = SerialNumber::query()
            ->whereIn('sale_document_item_id', $itemIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $document->items->each(function (DocumentItem $item) use ($soldSerials): void {
            $item->setRelation('soldSerials', $soldSerials->where('sale_document_item_id', $item->id)->values());
        });

        $warrantyItemCases = DB::table('warranty_case_items')
            ->where('sale_document_id', $document->getKey());
        if ($soldSerials->isNotEmpty()) {
            $warrantyItemCases->orWhereIn('serial_number_id', $soldSerials->pluck('id'))
                ->orWhereIn('replacement_serial_id', $soldSerials->pluck('id'));
        }
        $warrantyItemCaseIds = $warrantyItemCases
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('warranty_case_id')
            ->unique();

        $warrantyCases = DB::table('warranty_cases')
            ->where(function ($query) use ($document, $soldSerials): void {
                $query->where('sale_document_id', $document->getKey());
                if ($soldSerials->isNotEmpty()) {
                    $query->orWhereIn('serial_number_id', $soldSerials->pluck('id'))
                        ->orWhereIn('replacement_serial_id', $soldSerials->pluck('id'));
                }
            });
        if ($warrantyItemCaseIds->isNotEmpty()) {
            $warrantyCases->orWhereIn('id', $warrantyItemCaseIds);
        }

        return $warrantyCases
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'code']);
    }

    private function assertProtectedSaleHistoryUnchanged(InventoryDocument $document, array $data, $warrantyCases): void
    {
        $immutableHeaderChanged = (int) ($data['partner_id'] ?? 0) !== (int) $document->partner_id
            || (int) ($data['warehouse_id'] ?? Warehouse::defaultId()) !== (int) $document->warehouse_id
            || (string) ($data['document_date'] ?? '') !== $document->document_date?->format('Y-m-d')
            || (int) ($data['shipping_cost'] ?? 0) !== (int) $document->shipping_cost;

        $submittedItems = collect($data['items'] ?? [])->map(function (array $item): string {
            $serials = $this->normalizeSerials($item['serials'] ?? []);
            sort($serials, SORT_NATURAL);

            return json_encode([
                'product_id' => (int) ($item['product_id'] ?? 0),
                'quantity' => (int) ($item['quantity'] ?? 0),
                'serials' => $serials,
                'unit_price' => (int) ($item['unit_price'] ?? 0),
                'warranty_id' => (int) ($item['warranty_id'] ?? 0),
            ], JSON_UNESCAPED_UNICODE);
        })->sort()->values()->all();

        $storedItems = $document->items->map(function (DocumentItem $item): string {
            $serials = $item->soldSerials->pluck('serial')->map(fn ($serial) => trim((string) $serial))->all();
            sort($serials, SORT_NATURAL);

            return json_encode([
                'product_id' => (int) $item->product_id,
                'quantity' => (int) $item->quantity,
                'serials' => $serials,
                'unit_price' => (int) $item->gross_unit_price,
                'warranty_id' => (int) ($item->warranty_id ?? 0),
            ], JSON_UNESCAPED_UNICODE);
        })->sort()->values()->all();

        if ($immutableHeaderChanged || $submittedItems !== $storedItems) {
            $this->throwSaleWarrantyLock($warrantyCases, false);
        }
    }

    private function warrantySafeHeaderData(array $data): array
    {
        return collect($data)->only([
            'salesperson_id',
            'payment_method',
            'payment_channel',
            'payment_status',
            'due_date',
            'reference',
            'shipping_method',
            'note',
        ])->all();
    }

    private function throwSaleWarrantyLock($warrantyCases, bool $deleting): never
    {
        throw ValidationException::withMessages([
            'document' => __('ui.inventory_service.sale_document_warranty_locked', [
                'action' => $deleting
                    ? __('ui.inventory_service.action_delete')
                    : __('ui.inventory_service.action_edit_items'),
                'cases' => $warrantyCases->pluck('code')->filter()->implode(', '),
            ]),
        ]);
    }

    private function headerData(array $data): array
    {
        $data['warehouse_id'] = (int) ($data['warehouse_id'] ?? Warehouse::defaultId());

        return collect($data)->only([
            'partner_id',
            'salesperson_id',
            'warehouse_id',
            'type',
            'fulfillment_mode',
            'document_date',
            'payment_method',
            'payment_channel',
            'payment_status',
            'due_date',
            'valid_until',
            'reference',
            'shipping_method',
            'shipping_cost',
            'note',
        ])->all();
    }

    protected function validateSerialCount(array $serials, int $required, int $index): void
    {
        if (count($serials) !== $required) {
            throw ValidationException::withMessages([
                "items.$index.serials" => __('ui.inventory_service.serial_count_required', [
                    'required' => $required,
                    'current' => count($serials),
                ]),
            ]);
        }

        if (SerialUniqueness::hasDuplicates($serials)) {
            throw ValidationException::withMessages([
                "items.$index.serials" => __('ui.inventory_service.duplicate_serial_in_line'),
            ]);
        }
    }

    private function serialFactorForProduct(Product $product, int $index): int
    {
        $factor = (int) ($product->unit?->serial_factor ?? 0);
        if ($factor < 1) {
            throw ValidationException::withMessages([
                "items.$index.product_id" => __('ui.inventory_service.product_unit_missing', [
                    'product' => $product->name,
                ]),
            ]);
        }

        return $factor;
    }

    protected function saleSerialMetadata(Product $product, array $serials, int $index, ?int $warehouseId = null): array
    {
        $records = SerialNumber::query()
            ->where('product_id', $product->getKey())
            ->whereIn('serial', $serials)
            ->sellable($warehouseId)
            ->whereDoesntHave('activeFulfillmentClaims')
            ->lockForUpdate()
            ->get();

        if ($records->count() !== count($serials)) {
            $missing = array_values(array_diff($serials, $records->pluck('serial')->all()));
            throw ValidationException::withMessages([
                "items.$index.serials" => __('ui.inventory_service.serials_not_available', [
                    'serials' => implode(', ', $missing),
                ]),
            ]);
        }

        $conditions = $records->pluck('condition')->unique();
        if ($conditions->count() !== 1) {
            throw ValidationException::withMessages([
                "items.$index.serials" => __('ui.inventory_service.mixed_condition_serials'),
            ]);
        }

        $condition = $conditions->first();
        if (! config('inventory.used_goods_enabled') && $condition === 'used') {
            throw ValidationException::withMessages([
                "items.$index.serials" => __('ui.inventory_service.used_goods_disabled'),
            ]);
        }

        $validWarranty = $records->first(
            fn (SerialNumber $serial) => $condition === 'used'
                && $serial->manufacturer_warranty_until?->isFuture()
        );

        return [
            'condition' => $condition,
            'manufacturer_warranty_provider' => $validWarranty?->manufacturer_warranty_provider,
            'manufacturer_warranty_until' => $validWarranty?->manufacturer_warranty_until?->toDateString(),
        ];
    }

    private function assertDirectSaleCapacity(
        InventoryDocument $document,
        Product $product,
        string $condition,
        int $quantity,
        int $requiredSerials,
        int $index,
    ): void {
        $availableSerials = SerialNumber::query()
            ->where('product_id', $product->getKey())
            ->sellable((int) $document->warehouse_id)
            ->where('condition', $condition)
            ->count();
        $reservedQuantity = DocumentItem::query()
            ->join('documents', 'documents.id', '=', 'document_items.document_id')
            ->where('documents.type', 'sale')
            ->where('documents.fulfillment_mode', 'warehouse')
            ->whereIn('documents.fulfillment_status', ['pending', 'picking', 'ready'])
            ->where('documents.warehouse_id', $document->warehouse_id)
            ->where('document_items.product_id', $product->getKey())
            ->where('document_items.condition', $condition)
            ->sum('document_items.quantity');
        $factor = max(1, intdiv($requiredSerials, max(1, $quantity)));
        $availableQuantity = intdiv((int) $availableSerials, $factor) - (int) $reservedQuantity;

        if ($reservedQuantity > 0 && $availableQuantity < $quantity) {
            throw ValidationException::withMessages([
                "items.$index.quantity" => __('ui.warehouse_fulfillment.insufficient_stock', [
                    'product' => $product->name,
                    'available' => max(0, $availableQuantity),
                ]),
            ]);
        }
    }

    protected function receiveSerials(DocumentItem $item, Product $product, array $serials, array $payload, int $userId): void
    {
        $existing = SerialNumber::query()
            ->whereIn('serial', $serials)
            ->pluck('serial')
            ->all();

        if ($existing) {
            throw ValidationException::withMessages([
                'items' => __('ui.inventory_service.serials_already_exist', [
                    'serials' => implode(', ', $existing),
                ]),
            ]);
        }

        $warrantyMap = $this->purchaseSerialWarrantyMap($payload, $serials);
        foreach ($serials as $serial) {
            SerialNumber::query()->create([
                'product_id' => $product->getKey(),
                'warehouse_id' => $item->document->warehouse_id,
                'source_document_item_id' => $item->getKey(),
                'serial' => $serial,
                'condition' => $payload['condition'] ?? 'new',
                'status' => 'available',
                'manufacturer_warranty_provider' => $warrantyMap[$serial]['provider'] ?? null,
                'manufacturer_warranty_until' => $warrantyMap[$serial]['until'] ?? null,
                'received_at' => now(),
            ]);
        }

        $this->commitQuickSerialBatches($payload, $product, $serials, $userId);
    }

    protected function commitQuickSerialBatches(array $payload, Product $product, array $serials, int $userId): void
    {
        $ids = collect(preg_split('/[,\s]+/', (string) ($payload['quick_serial_batch_ids'] ?? '')))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return;
        }

        $serialSet = array_flip($serials);
        $batches = SerialBatch::query()
            ->pending()
            ->where('created_by', $userId)
            ->where('product_id', $product->getKey())
            ->whereIn('id', $ids)
            ->lockForUpdate()
            ->get();

        if ($batches->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'items' => __('ui.inventory_service.quick_batch_not_found'),
            ]);
        }

        foreach ($batches as $batch) {
            $batchSerials = array_filter((array) $batch->serials);
            if (count(array_diff($batchSerials, array_keys($serialSet))) > 0) {
                throw ValidationException::withMessages([
                    'items' => __('ui.inventory_service.quick_batch_mismatch'),
                ]);
            }
        }

        SerialBatch::query()->whereIn('id', $ids)->update(['assigned_to_stock' => true]);
    }

    protected function purchaseSerialWarrantyMap(array $payload, array $serials): array
    {
        if (($payload['condition'] ?? 'new') !== 'used') {
            return [];
        }

        $quickBatchIds = collect(preg_split('/[,\s]+/', (string) ($payload['quick_serial_batch_ids'] ?? '')))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        if ($quickBatchIds->isNotEmpty()) {
            return [];
        }

        $raw = [];
        if (filled($payload['manufacturer_warranties'] ?? null)) {
            $decoded = json_decode((string) $payload['manufacturer_warranties'], true);
            if (! is_array($decoded)) {
                throw ValidationException::withMessages([
                    'items' => __('ui.inventory_service.invalid_serial_warranty_json'),
                ]);
            }

            $raw = $decoded;
        }

        $map = [];
        foreach ($serials as $serial) {
            $meta = is_array($raw[$serial] ?? null) ? $raw[$serial] : [];
            $provider = trim((string) ($meta['provider'] ?? ''));
            $until = trim((string) ($meta['until'] ?? ''));

            if ($provider === '' && $until === '') {
                $provider = trim((string) ($payload['manufacturer_warranty_provider'] ?? ''));
                $until = filled($payload['manufacturer_warranty_until'] ?? null)
                    ? Carbon::parse($payload['manufacturer_warranty_until'])->format('d/m/Y')
                    : '';
            }

            if ($provider === '' && $until === '') {
                continue;
            }

            if ($provider === '' || $until === '') {
                throw ValidationException::withMessages([
                    'items' => __('ui.inventory_service.serial_warranty_missing_fields', [
                        'serial' => $serial,
                    ]),
                ]);
            }

            $until = $this->normalizeWarrantyDate($until);
            $date = Carbon::createFromFormat('d/m/Y', $until);
            if (! $date->isFuture()) {
                throw ValidationException::withMessages([
                    'items' => __('ui.inventory_service.serial_warranty_date_future', [
                        'serial' => $serial,
                    ]),
                ]);
            }

            $map[$serial] = ['provider' => $provider, 'until' => $date->toDateString()];
        }

        return $map;
    }

    protected function normalizeWarrantyDate(string $value): string
    {
        $value = trim($value);
        $digits = preg_replace('/\D+/', '', $value);
        if (! preg_match('/[\/\-.]/', $value) && in_array(strlen((string) $digits), [6, 8], true)) {
            $day = substr((string) $digits, 0, 2);
            $month = substr((string) $digits, 2, 2);
            $year = substr((string) $digits, 4);
            if (strlen($year) === 2) {
                $year = ((int) $year >= 70 ? '19' : '20') . $year;
            }

            return $day . '/' . $month . '/' . $year;
        }

        $parts = preg_split('/[\/\-.]/', $value);
        if (count($parts) !== 3) {
            return $value;
        }

        [$day, $month, $year] = array_map('trim', $parts);
        if (strlen($year) === 2) {
            $year = ((int) $year >= 70 ? '19' : '20') . $year;
        }

        return str_pad($day, 2, '0', STR_PAD_LEFT) . '/' . str_pad($month, 2, '0', STR_PAD_LEFT) . '/' . $year;
    }

    protected function sellSerials(DocumentItem $item, array $serials, int $index): void
    {
        $warehouseId = (int) $item->document()->value('warehouse_id');
        $updated = SerialNumber::query()
            ->where('product_id', $item->product_id)
            ->sellable($warehouseId)
            ->whereDoesntHave('activeFulfillmentClaims')
            ->whereIn('serial', $serials)
            ->update([
                'sale_document_item_id' => $item->getKey(),
                'inventory_zone_id' => null,
                'status' => 'sold',
                'disposition' => null,
                'sold_at' => now(),
            ]);

        if ($updated !== count($serials)) {
            throw ValidationException::withMessages([
                "items.$index.serials" => __('ui.inventory_service.serials_not_available', [
                    'serials' => implode(', ', $serials),
                ]),
            ]);
        }
    }

    protected function normalizeSerials(array|string $serials): array
    {
        $items = is_array($serials) ? $serials : preg_split('/[\r\n,]+/', $serials);

        return array_values(array_filter(array_map('trim', $items ?: [])));
    }

    protected function nextCode(string $type): string
    {
        $prefix = match ($type) {
            'purchase' => 'MH',
            'quotation' => 'BG',
            default => 'BH',
        };

        $numbers = InventoryDocument::query()
            ->where('type', $type)
            ->lockForUpdate()
            ->pluck('code')
            ->map(function (string $code) use ($prefix): int {
                return preg_match('/^' . $prefix . '(\d+)$/', $code, $matches) ? (int) $matches[1] : 0;
            });

        $next = ((int) $numbers->max()) + 1;

        return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
