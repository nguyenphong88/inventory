<?php

namespace App\Services;

use App\Models\InventoryDocument;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\WarehouseFulfillmentSerial;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseFulfillmentService
{
    public function claim(InventoryDocument $document, int $userId): InventoryDocument
    {
        return DB::transaction(function () use ($document, $userId): InventoryDocument {
            $document = $this->lockedWarehouseSale($document);
            if (! in_array($document->fulfillment_status, ['pending', 'picking', 'ready'], true)) {
                $this->fail('document', 'status_not_claimable');
            }
            if ($document->warehouse_assigned_to && (int) $document->warehouse_assigned_to !== $userId) {
                $this->fail('document', 'assigned_to_other');
            }

            $before = $document->toArray();
            $document->update([
                'warehouse_assigned_to' => $userId,
                'warehouse_started_at' => $document->warehouse_started_at ?: now(),
                'fulfillment_status' => $document->fulfillment_status === 'ready' ? 'ready' : 'picking',
            ]);
            ActivityLogger::record('sale.warehouse_claimed', $document, $before, $document->fresh()->toArray());

            return $document->fresh(['warehouseAssignee']);
        }, 3);
    }

    public function scan(InventoryDocument $document, string $serialValue, int $userId): InventoryDocument
    {
        return DB::transaction(function () use ($document, $serialValue, $userId): InventoryDocument {
            $document = $this->lockedWarehouseSale($document);
            $this->assertAssignedTo($document, $userId);
            if (! in_array($document->fulfillment_status, ['picking', 'ready'], true)) {
                $this->fail('serial', 'status_not_scannable');
            }

            $serial = SerialNumber::query()
                ->where('serial', trim($serialValue))
                ->sellable((int) $document->warehouse_id)
                ->lockForUpdate()
                ->first();
            if (! $serial
                || (int) $serial->warehouse_id !== (int) $document->warehouse_id) {
                $this->fail('serial', 'serial_not_available');
            }
            if (WarehouseFulfillmentSerial::query()
                ->where('active_serial_number_id', $serial->id)
                ->exists()) {
                $this->fail('serial', 'serial_already_claimed');
            }

            $items = $document->items()
                ->with(['product.unit', 'fulfillmentSerials.serialNumber'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $item = $items->first(function ($item) use ($serial): bool {
                $required = (int) $item->quantity * max(1, (int) $item->product?->unit?->serial_factor);
                return (int) $item->product_id === (int) $serial->product_id
                    && $item->condition === $serial->condition
                    && $item->fulfillmentSerials->count() < $required;
            });
            if (! $item) {
                $this->fail('serial', 'serial_not_requested');
            }

            WarehouseFulfillmentSerial::query()->create([
                'document_item_id' => $item->id,
                'serial_number_id' => $serial->id,
                'active_serial_number_id' => $serial->id,
                'scanned_by' => $userId,
            ]);
            $document->update([
                'fulfillment_status' => $this->isComplete($document) ? 'ready' : 'picking',
            ]);
            ActivityLogger::record('sale.warehouse_serial_scanned', $document, null, [
                'serial' => $serial->serial,
                'document_item_id' => $item->id,
            ]);

            return $this->loadProgress($document->fresh());
        }, 3);
    }

    public function removeSerial(InventoryDocument $document, int $claimId, int $userId): InventoryDocument
    {
        return DB::transaction(function () use ($document, $claimId, $userId): InventoryDocument {
            $document = $this->lockedWarehouseSale($document);
            $this->assertAssignedTo($document, $userId);
            if (! in_array($document->fulfillment_status, ['picking', 'ready'], true)) {
                $this->fail('serial', 'status_not_scannable');
            }
            $itemIds = $document->items()->pluck('id');
            $claim = WarehouseFulfillmentSerial::query()
                ->whereKey($claimId)
                ->whereIn('document_item_id', $itemIds)
                ->lockForUpdate()
                ->firstOrFail();
            $claim->delete();
            $document->update(['fulfillment_status' => 'picking']);
            ActivityLogger::record('sale.warehouse_serial_removed', $document, null, ['claim_id' => $claimId]);

            return $this->loadProgress($document->fresh());
        }, 3);
    }

    public function syncItemSerials(
        InventoryDocument $document,
        int $itemId,
        array $serialValues,
        int $userId
    ): InventoryDocument {
        return DB::transaction(function () use ($document, $itemId, $serialValues, $userId): InventoryDocument {
            $document = $this->lockedWarehouseSale($document);
            $this->assertAssignedTo($document, $userId);
            if (! in_array($document->fulfillment_status, ['picking', 'ready'], true)) {
                $this->fail('serials', 'status_not_scannable');
            }

            $item = $document->items()
                ->with('product.unit')
                ->whereKey($itemId)
                ->lockForUpdate()
                ->firstOrFail();
            $required = (int) $item->quantity * max(1, (int) $item->product?->unit?->serial_factor);
            $serialValues = collect($serialValues)
                ->map(fn ($serial) => trim((string) $serial))
                ->filter()
                ->unique()
                ->values();
            if ($serialValues->count() !== $required) {
                $this->fail('serials', 'serial_count_mismatch');
            }

            $serials = SerialNumber::query()
                ->whereIn('serial', $serialValues)
                ->sellable((int) $document->warehouse_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($serials->count() !== $required
                || $serials->contains(fn ($serial) => (int) $serial->warehouse_id !== (int) $document->warehouse_id
                    || (int) $serial->product_id !== (int) $item->product_id
                    || $serial->condition !== $item->condition)) {
                $this->fail('serials', 'serial_not_requested');
            }

            $serialIds = $serials->pluck('id');
            $conflictExists = WarehouseFulfillmentSerial::query()
                ->whereIn('active_serial_number_id', $serialIds)
                ->where('document_item_id', '!=', $item->id)
                ->lockForUpdate()
                ->exists();
            if ($conflictExists) {
                $this->fail('serials', 'serial_already_claimed');
            }

            $currentClaims = WarehouseFulfillmentSerial::query()
                ->where('document_item_id', $item->id)
                ->whereNotNull('active_serial_number_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('serial_number_id');
            WarehouseFulfillmentSerial::query()
                ->where('document_item_id', $item->id)
                ->whereNotIn('serial_number_id', $serialIds)
                ->delete();
            foreach ($serialIds as $serialId) {
                if ($currentClaims->has($serialId)) {
                    continue;
                }
                WarehouseFulfillmentSerial::query()->create([
                    'document_item_id' => $item->id,
                    'serial_number_id' => $serialId,
                    'active_serial_number_id' => $serialId,
                    'scanned_by' => $userId,
                ]);
            }

            $document->update([
                'fulfillment_status' => $this->isComplete($document) ? 'ready' : 'picking',
            ]);
            ActivityLogger::record('sale.warehouse_item_serials_synced', $document, null, [
                'document_item_id' => $item->id,
                'serials' => $serialValues->all(),
            ]);

            return $this->loadProgress($document->fresh());
        }, 3);
    }

    public function fulfill(InventoryDocument $document, int $userId): InventoryDocument
    {
        return DB::transaction(function () use ($document, $userId): InventoryDocument {
            $document = $this->lockedWarehouseSale($document);
            $this->assertAssignedTo($document, $userId);
            if ($document->fulfillment_status === 'fulfilled') {
                return $this->loadProgress($document);
            }
            if ($document->fulfillment_status !== 'ready') {
                $this->fail('document', 'not_ready');
            }

            $items = $document->items()
                ->with(['product.unit', 'fulfillmentSerials.serialNumber'])
                ->orderBy('product_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            Product::query()
                ->whereKey($items->pluck('product_id')->unique()->sort()->values())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $serialIds = $items->flatMap->fulfillmentSerials->pluck('serial_number_id')->sort()->values();
            $serials = SerialNumber::query()
                ->whereKey($serialIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $index => $item) {
                $required = (int) $item->quantity * max(1, (int) $item->product?->unit?->serial_factor);
                if ($item->fulfillmentSerials->count() !== $required) {
                    $this->fail('document', 'not_ready');
                }
                foreach ($item->fulfillmentSerials as $claim) {
                    $serial = $serials->get($claim->serial_number_id);
                    if (! $serial
                        || $serial->status !== 'available'
                        || (int) $serial->warehouse_id !== (int) $document->warehouse_id
                        || (int) $serial->product_id !== (int) $item->product_id
                        || $serial->condition !== $item->condition) {
                        $this->fail("items.$index.serials", 'serial_changed');
                    }
                }
            }

            foreach ($items as $item) {
                $itemSerialIds = $item->fulfillmentSerials->pluck('serial_number_id');
                $updated = SerialNumber::query()
                    ->whereKey($itemSerialIds)
                    ->sellable((int) $document->warehouse_id)
                    ->update([
                        'sale_document_item_id' => $item->id,
                        'inventory_zone_id' => null,
                        'status' => 'sold',
                        'disposition' => null,
                        'sold_at' => now(),
                    ]);
                if ($updated !== $itemSerialIds->count()) {
                    $this->fail('document', 'serial_changed');
                }

                StockMovement::query()->create([
                    'product_id' => $item->product_id,
                    'warehouse_id' => $document->warehouse_id,
                    'document_id' => $document->id,
                    'user_id' => $userId,
                    'type' => 'sale',
                    'condition' => $item->condition,
                    'quantity_delta' => -(int) $item->quantity,
                    'unit_cost' => (int) $item->net_unit_price,
                    'reference' => $document->code,
                ]);
                ProductPrice::query()->create([
                    'product_id' => $item->product_id,
                    'document_item_id' => $item->id,
                    'type' => 'sale',
                    'price' => (int) $item->gross_unit_price,
                    'effective_at' => now(),
                ]);
            }

            $before = $document->toArray();
            $document->update([
                'fulfillment_status' => 'fulfilled',
                'fulfilled_at' => now(),
                'fulfilled_by' => $userId,
            ]);
            WarehouseFulfillmentSerial::query()
                ->whereIn('document_item_id', $items->pluck('id'))
                ->whereNotNull('active_serial_number_id')
                ->update([
                    'active_serial_number_id' => null,
                    'released_at' => now(),
                ]);
            app(AccountingService::class)->syncDocument($document->fresh(), $userId);
            ActivityLogger::record('sale.warehouse_fulfilled', $document, $before, $document->fresh()->toArray());

            return $this->loadProgress($document->fresh());
        }, 3);
    }

    public function release(InventoryDocument $document, int $userId, string $reason): InventoryDocument
    {
        return DB::transaction(function () use ($document, $userId, $reason): InventoryDocument {
            $document = $this->lockedWarehouseSale($document);
            if ($document->fulfillment_status === 'fulfilled') {
                $this->fail('document', 'fulfilled_locked');
            }
            $before = $document->toArray();
            WarehouseFulfillmentSerial::query()
                ->whereIn('document_item_id', $document->items()->pluck('id'))
                ->whereNotNull('active_serial_number_id')
                ->update([
                    'active_serial_number_id' => null,
                    'released_at' => now(),
                ]);
            $document->update([
                'fulfillment_status' => 'returned',
                'warehouse_assigned_to' => null,
                'warehouse_started_at' => null,
            ]);
            ActivityLogger::record('sale.warehouse_returned', $document, $before, [
                ...$document->fresh()->toArray(),
                'reason' => $reason,
                'returned_by' => $userId,
            ]);

            return $this->loadProgress($document->fresh());
        }, 3);
    }

    public function loadProgress(InventoryDocument $document): InventoryDocument
    {
        return $document->load([
            'partner',
            'warehouse',
            'warehouseAssignee',
            'fulfiller',
            'items.product.unit',
            'items.fulfillmentSerials.serialNumber',
            'items.fulfillmentSerials.scanner',
        ]);
    }

    private function lockedWarehouseSale(InventoryDocument $document): InventoryDocument
    {
        $document = InventoryDocument::query()->lockForUpdate()->findOrFail($document->id);
        if ($document->type !== 'sale' || $document->fulfillment_mode !== 'warehouse') {
            $this->fail('document', 'not_warehouse_sale');
        }

        return $document;
    }

    private function assertAssignedTo(InventoryDocument $document, int $userId): void
    {
        if ((int) $document->warehouse_assigned_to !== $userId) {
            $this->fail('document', 'claim_required');
        }
    }

    private function isComplete(InventoryDocument $document): bool
    {
        $items = $document->items()->with(['product.unit'])->get();
        $claimCounts = WarehouseFulfillmentSerial::query()
            ->whereIn('document_item_id', $items->pluck('id'))
            ->selectRaw('document_item_id, COUNT(*) AS total')
            ->groupBy('document_item_id')
            ->pluck('total', 'document_item_id');

        return $items->every(fn ($item) => (int) ($claimCounts[$item->id] ?? 0)
            === (int) $item->quantity * max(1, (int) $item->product?->unit?->serial_factor));
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([
            $field => __("ui.warehouse_fulfillment.$key"),
        ]);
    }
}
