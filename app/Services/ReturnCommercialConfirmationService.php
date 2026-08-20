<?php

namespace App\Services;

use App\Models\InventoryReturn;
use App\Models\InventoryReturnItem;
use App\Models\InventoryZone;
use App\Models\SerialNumber;
use Illuminate\Support\Facades\DB;

/**
 * Confirms the commercial effect of a customer return only after warehouse
 * inspection has resolved that serial. Receipt into quarantine is intentionally
 * not a revenue event; a multi-serial return is recognized one confirmed line
 * at a time.
 */
class ReturnCommercialConfirmationService
{
    public function confirmIfInspectionComplete(int $returnItemId, int $actorId): ?InventoryReturn
    {
        return DB::transaction(function () use ($returnItemId, $actorId): ?InventoryReturn {
            $item = InventoryReturnItem::query()->lockForUpdate()->findOrFail($returnItemId);
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($item->inventory_return_id);

            if ($return->type !== InventoryReturn::TYPE_CUSTOMER
                || ! $return->isPosted()
                || $item->commercial_confirmed_at !== null) {
                return $return;
            }

            if (! $item->serial_number_id) {
                return null;
            }
            $serial = SerialNumber::query()->with('inventoryZone')->lockForUpdate()->findOrFail($item->serial_number_id);
            if (! $this->hasResolvedWarehouseOutcome($serial)) {
                return null;
            }

            $before = [
                'commercial_confirmed_at' => null,
                'commercial_total' => (int) $return->commercial_total,
                'financial_status' => $return->financial_status,
            ];
            $item->update([
                'commercial_confirmed_at' => now(),
                'commercial_confirmed_by' => $actorId,
            ]);
            $return->update([
                'commercial_confirmed_at' => $return->commercial_confirmed_at ?: now(),
                'commercial_confirmed_by' => $return->commercial_confirmed_by ?: $actorId,
            ]);
            $return = app(ReturnAccountingService::class)->recordCommercialCredit($return, $actorId);
            app(ReturnAccountingService::class)->refreshDocumentForReturn($return);

            ActivityLogger::record(
                'customer_return.commercial_confirmed',
                $return,
                $before,
                [
                    'commercial_confirmed_at' => $item->commercial_confirmed_at?->toDateTimeString(),
                    'commercial_confirmed_by' => $actorId,
                    'inventory_return_item_id' => $item->getKey(),
                    'commercial_total' => (int) $return->commercial_total,
                    'return_date' => $return->return_date?->toDateString(),
                    'return_shipping_bearer' => $return->return_shipping_bearer,
                    'return_shipping_amount' => (int) $return->return_shipping_amount,
                    'financial_status' => $return->financial_status,
                ],
            );

            return $return->fresh('items');
        }, 3);
    }

    private function hasResolvedWarehouseOutcome(SerialNumber $serial): bool
    {
        if ($serial->status === 'available'
            && $serial->disposition === null
            && $serial->inventoryZone?->code === InventoryZone::SELLABLE) {
            return true;
        }

        return $serial->status === 'defective'
            && $serial->inventoryZone?->code === InventoryZone::DEFECTIVE;
    }
}
