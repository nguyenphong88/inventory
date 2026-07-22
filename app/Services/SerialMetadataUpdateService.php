<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SerialNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SerialMetadataUpdateService
{
    public const MAX_BATCH = 200;
    public const FIELDS = ['purchase_warranty_months', 'purchase_warranty_started_at', 'manufacturer_warranty_provider', 'manufacturer_warranty_until', 'notes'];

    public function updateSingle(SerialNumber $serial, array $metadata, string $reason): int
    {
        return DB::transaction(function () use ($serial, $metadata, $reason): int {
            $locked = $this->eligibleQuery()->whereKey($serial->getKey())->lockForUpdate()->get();
            $this->assertExpectedCount($locked->count(), 1);

            return $this->apply($locked, $metadata, $reason);
        });
    }

    public function updateBulk(Product $product, string $mode, array $serialIds, array $metadata, string $reason): int
    {
        return DB::transaction(function () use ($product, $mode, $serialIds, $metadata, $reason): int {
            $query = $this->eligibleQuery()->where('product_id', $product->getKey())->orderBy('id');
            if ($mode === 'selected') {
                $ids = array_values(array_unique(array_map('intval', $serialIds)));
                if ($ids === [] || count($ids) > self::MAX_BATCH) {
                    throw ValidationException::withMessages(['serial_ids' => __('serial_metadata.errors.selection_limit', ['max' => self::MAX_BATCH])]);
                }
                $locked = $query->whereKey($ids)->lockForUpdate()->get();
                $this->assertExpectedCount($locked->count(), count($ids));
            } elseif ($mode === 'all_sold') {
                $locked = $query->limit(self::MAX_BATCH + 1)->lockForUpdate()->get();
                if ($locked->count() > self::MAX_BATCH) {
                    throw ValidationException::withMessages(['mode' => __('serial_metadata.errors.all_limit', ['max' => self::MAX_BATCH])]);
                }
                $this->assertExpectedCount($locked->count(), 1, minimum: true);
            } else {
                throw ValidationException::withMessages(['mode' => __('serial_metadata.errors.mode')]);
            }

            return $this->apply($locked, $metadata, $reason);
        });
    }

    private function eligibleQuery(): Builder
    {
        return SerialNumber::query()->where('status', 'sold')->whereNotNull('received_at');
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
