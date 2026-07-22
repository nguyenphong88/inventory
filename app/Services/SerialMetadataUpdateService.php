<?php

namespace App\Services;

use App\Models\InventoryDocument;
use App\Models\SerialNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SerialMetadataUpdateService
{
    public const MAX_BATCH = 200;
    public const FIELDS = ['purchase_warranty_months', 'purchase_warranty_started_at', 'manufacturer_warranty_provider', 'manufacturer_warranty_until', 'notes'];

    public function updateBulk(InventoryDocument $purchase, array $serialIds, array $metadata, string $reason): int
    {
        return DB::transaction(function () use ($purchase, $serialIds, $metadata, $reason): int {
            $lockedPurchase = InventoryDocument::query()->whereKey($purchase->getKey())->where('type', 'purchase')->lockForUpdate()->first();
            if (! $lockedPurchase) {
                throw ValidationException::withMessages(['purchase' => __('serial_metadata.errors.purchase')]);
            }
            $ids = array_values(array_unique(array_map('intval', $serialIds)));
            if ($ids === [] || count($ids) > self::MAX_BATCH) {
                throw ValidationException::withMessages(['serial_ids' => __('serial_metadata.errors.selection_limit', ['max' => self::MAX_BATCH])]);
            }
            $locked = $this->eligibleQuery()
                ->whereHas('sourceItem', fn (Builder $query) => $query->where('document_id', $lockedPurchase->getKey()))
                ->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $this->assertExpectedCount($locked->count(), count($ids));

            return $this->apply($locked, $metadata, $reason);
        });
    }

    private function eligibleQuery(): Builder
    {
        return SerialNumber::query()->where('status', 'available')->whereNotNull('source_document_item_id')->whereNotNull('received_at')
            ->whereHas('sourceItem.document', fn (Builder $query) => $query->where('type', 'purchase'));
    }

    private function apply(iterable $serials, array $metadata, string $reason): int
    {
        $changes = Arr::only($metadata, self::FIELDS);
        if ($changes === [] || trim($reason) === '') {
            throw ValidationException::withMessages(['metadata' => __('serial_metadata.errors.metadata_required')]);
        }

        $count = 0;
        foreach ($serials as $serial) {
            $this->assertPurchaseSnapshotComplete($serial, $changes);
            $before = $serial->only(self::FIELDS);
            $serial->fill($changes)->save();
            ActivityLogger::record('serial.metadata_updated', $serial, $before, $serial->fresh()->only(self::FIELDS), trim($reason));
            $count++;
        }

        return $count;
    }

    private function assertPurchaseSnapshotComplete(SerialNumber $serial, array $changes): void
    {
        if (! array_key_exists('purchase_warranty_months', $changes) && ! array_key_exists('purchase_warranty_started_at', $changes)) {
            return;
        }
        $months = $changes['purchase_warranty_months'] ?? $serial->purchase_warranty_months;
        $startedAt = $changes['purchase_warranty_started_at'] ?? $serial->purchase_warranty_started_at;
        if (($months === null) !== ($startedAt === null)) {
            throw ValidationException::withMessages(['purchase_warranty_months' => __('serial_metadata.errors.purchase_pair')]);
        }
    }

    private function assertExpectedCount(int $actual, int $expected, bool $minimum = false): void
    {
        if (($minimum && $actual < $expected) || (! $minimum && $actual !== $expected)) {
            throw ValidationException::withMessages(['serial_ids' => __('serial_metadata.errors.invalid_serials')]);
        }
    }
}
