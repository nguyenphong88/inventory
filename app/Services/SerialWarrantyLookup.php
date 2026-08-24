<?php

namespace App\Services;

use App\Data\SerialWarrantyData;
use App\Data\WarrantyPeriodData;
use App\Models\InventoryReturnItem;
use App\Models\SerialNumber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

final class SerialWarrantyLookup
{
    public const ACTIVE = 'active';
    public const EXPIRED = 'expired';
    public const NONE = 'none';
    public const SOLD = 'sold';
    public const UNSOLD = 'unsold';
    public const CUSTOMER_ASSET = 'customer_asset';

    public function forSerial(SerialNumber $serial, ?CarbonImmutable $today = null, ?InventoryReturnItem $recentCustomerReturn = null): SerialWarrantyData
    {
        $today ??= CarbonImmutable::today();

        return new SerialWarrantyData(
            $this->purchasePeriod($serial, $today),
            $this->manufacturerPeriod($serial, $today),
            $serial->sourceItem?->document?->type === 'purchase' ? $serial->sourceItem->document->partner?->name : null,
            $serial->ownership === 'customer_asset'
                ? self::CUSTOMER_ASSET
                : ($serial->saleItem?->document ? self::SOLD : self::UNSOLD),
            $recentCustomerReturn !== null,
            $serial->status ?: 'available',
            $serial->warehouse?->name,
            $serial->inventoryZone?->name,
            $serial->inventoryZone?->code,
            $recentCustomerReturn?->inventoryReturn?->code,
            $recentCustomerReturn?->inventoryReturn?->return_date?->format('d/m/Y'),
            $recentCustomerReturn?->disposition,
        );
    }

    public function forMany(EloquentCollection $serials, ?CarbonImmutable $today = null, ?Collection $recentCustomerReturns = null): Collection
    {
        $serials->loadMissing(['sourceItem.document.partner', 'sourceItem.warranty', 'saleItem.document', 'warehouse', 'inventoryZone']);

        return $serials->mapWithKeys(fn (SerialNumber $serial): array => [
            $serial->getKey() => $this->forSerial($serial, $today, $recentCustomerReturns?->get($serial->getKey())),
        ]);
    }

    private function purchasePeriod(SerialNumber $serial, CarbonImmutable $today): WarrantyPeriodData
    {
        if ($serial->received_at && $serial->purchase_warranty_months && $serial->purchase_warranty_started_at) {
            $start = CarbonImmutable::instance($serial->purchase_warranty_started_at)->startOfDay();
            $months = (int) $serial->purchase_warranty_months;

            return $this->period($start, $start->addMonthsNoOverflow($months), $today, $months);
        }

        $item = $serial->sourceItem;
        $months = (int) ($item?->warranty?->months ?? 0);
        if (! $serial->received_at || $item?->document?->type !== 'purchase' || $months < 1) {
            return new WarrantyPeriodData(self::NONE);
        }

        $start = CarbonImmutable::instance($item->document->document_date ?? $serial->received_at)->startOfDay();
        $end = $start->addMonthsNoOverflow($months);

        return $this->period($start, $end, $today, $months);
    }

    private function manufacturerPeriod(SerialNumber $serial, CarbonImmutable $today): WarrantyPeriodData
    {
        if (! $serial->manufacturer_warranty_until) {
            return new WarrantyPeriodData(self::NONE, provider: $serial->manufacturer_warranty_provider);
        }

        $end = CarbonImmutable::instance($serial->manufacturer_warranty_until)->startOfDay();

        return $this->period(null, $end, $today, provider: $serial->manufacturer_warranty_provider);
    }

    private function period(?CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $today, ?int $months = null, ?string $provider = null): WarrantyPeriodData
    {
        $active = $end->greaterThanOrEqualTo($today->startOfDay());

        return new WarrantyPeriodData(
            $active ? self::ACTIVE : self::EXPIRED,
            $start,
            $end,
            $months,
            $active ? $today->startOfDay()->diffInDays($end) : 0,
            $provider,
        );
    }
}
