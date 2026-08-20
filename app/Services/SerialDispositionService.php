<?php

namespace App\Services;

use App\Models\InventoryReturnItem;
use App\Models\InventoryZone;
use App\Models\SerialNumber;
use App\Models\SerialStateTransition;
use App\Models\SerialTerminalDisposition;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SerialDispositionService
{
    public const DEFECTIVE_DISPOSITIONS = ['repair', 'supplier_warranty', 'liquidation', 'scrap'];

    /**
     * Final, inventory-affecting exits from the defective zone. These are
     * intentionally immutable: correcting a completed exit requires a new,
     * separately audited receiving document, never resurrecting a serial here.
     */
    public function finalizeDefective(int $serialId, array $data, int $actorId): SerialTerminalDisposition
    {
        $type = (string) ($data['type'] ?? '');
        if (! in_array($type, [
            SerialTerminalDisposition::TYPE_SUPPLIER_RETURN,
            SerialTerminalDisposition::TYPE_LIQUIDATION,
            SerialTerminalDisposition::TYPE_SCRAP,
        ], true)) {
            $this->fail('Hướng xuất kho hàng lỗi không hợp lệ.');
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        $key = trim((string) ($data['idempotency_key'] ?? ''));
        if ($reason === '' || $key === '') {
            $this->fail('Cần nhập lý do và khóa chống gửi trùng khi xuất kho hàng lỗi.');
        }

        return DB::transaction(function () use ($serialId, $data, $actorId, $type, $reason, $key): SerialTerminalDisposition {
            $existing = SerialTerminalDisposition::query()->where('idempotency_key', $key)->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->serial_number_id !== $serialId || $existing->type !== $type) {
                    $this->fail('Khóa chống gửi trùng đã thuộc chứng từ xuất kho hàng lỗi khác.');
                }
                return $existing;
            }

            $serial = SerialNumber::query()->with(['inventoryZone', 'sourceItem.document'])->lockForUpdate()->findOrFail($serialId);
            $this->assertStoreStock($serial);
            if (SerialTerminalDisposition::query()->where('serial_number_id', $serialId)->lockForUpdate()->exists()) {
                $this->fail('Serial đã có chứng từ xuất kho hàng lỗi và không thể xuất lần hai.');
            }
            if ($serial->status !== 'defective' || $serial->inventoryZone?->code !== InventoryZone::DEFECTIVE) {
                $this->fail('Chỉ serial đang ở Kho hàng lỗi mới được xuất kết thúc.');
            }
            if ($type === SerialTerminalDisposition::TYPE_SUPPLIER_RETURN
                && ! $this->hasValidPurchaseSource($serial)) {
                $this->fail('Trả nhà cung cấp yêu cầu serial còn liên kết hợp lệ với phiếu mua nguồn.');
            }

            $sourceItem = $serial->sourceItem;
            $sourceDocument = $sourceItem?->document;
            $terminal = SerialTerminalDisposition::query()->create([
                'code' => $this->terminalCode($type),
                'serial_number_id' => $serial->getKey(),
                'warehouse_id' => $serial->warehouse_id,
                'source_document_id' => $sourceDocument?->getKey(),
                'source_document_item_id' => $sourceItem?->getKey(),
                'partner_id' => $type === SerialTerminalDisposition::TYPE_SUPPLIER_RETURN ? $sourceDocument?->partner_id : null,
                'type' => $type,
                'reason' => $reason,
                'note' => trim((string) ($data['note'] ?? '')) ?: null,
                'authorized_by' => $actorId,
                'processed_at' => now(),
                'idempotency_key' => $key,
            ]);

            $action = match ($type) {
                SerialTerminalDisposition::TYPE_SUPPLIER_RETURN => 'defective_supplier_returned',
                SerialTerminalDisposition::TYPE_LIQUIDATION => 'defective_liquidated',
                default => 'defective_scrapped',
            };
            $status = match ($type) {
                SerialTerminalDisposition::TYPE_SUPPLIER_RETURN => 'returned_supplier',
                SerialTerminalDisposition::TYPE_LIQUIDATION => 'liquidated',
                default => 'scrapped',
            };
            $movementType = match ($type) {
                SerialTerminalDisposition::TYPE_SUPPLIER_RETURN => 'defective_supplier_return',
                SerialTerminalDisposition::TYPE_LIQUIDATION => 'liquidation',
                default => 'scrap',
            };
            $cost = (int) ($sourceItem?->net_unit_price ?? 0);

            $this->transition(
                $serialId,
                $action,
                $key,
                $actorId,
                $reason,
                function (SerialNumber $locked) use ($terminal, $status, $movementType, $cost): array {
                    return [
                        'serial' => ['inventory_zone_id' => null, 'status' => $status, 'disposition' => null],
                        'zone' => null,
                        'inspection_result' => 'terminal',
                        'movement_type' => $movementType,
                        'quantity_delta' => -1,
                        'unit_cost' => $cost,
                        'reference' => $terminal->code,
                        'serial_terminal_disposition_id' => $terminal->getKey(),
                    ];
                },
            );

            return $terminal->fresh();
        }, 3);
    }

    public function receiveCustomerReturn(
        int $serialId,
        InventoryReturnItem $returnItem,
        int $warehouseId,
        int $actorId,
        string $reason,
    ): SerialStateTransition {
        $transition = $this->transition(
            $serialId,
            'customer_return_quarantined',
            'customer-return:'.$returnItem->getKey(),
            $actorId,
            $reason,
            function (SerialNumber $serial) use ($returnItem, $warehouseId): array {
                $this->assertStoreStock($serial);
                if ($serial->status !== 'sold') {
                    $this->fail('Serial phải ở trạng thái đã bán trước khi nhận khách hoàn.');
                }
                $zone = InventoryZone::ensureSystemZones($warehouseId)[InventoryZone::QUARANTINE];

                return [
                    'serial' => [
                        'warehouse_id' => $warehouseId,
                        'inventory_zone_id' => $zone->getKey(),
                        'status' => 'quarantine',
                        'disposition' => null,
                    ],
                    'zone' => $zone,
                    'inspection_result' => 'pending',
                    'movement_type' => 'customer_return',
                    'quantity_delta' => 0,
                    'inventory_return_item_id' => $returnItem->getKey(),
                    'unit_cost' => (int) $returnItem->unit_amount,
                    'reference' => $returnItem->inventoryReturn?->code,
                ];
            },
            $returnItem->getKey(),
        );

        return $transition;
    }

    public function voidCustomerReturn(
        int $serialId,
        InventoryReturnItem $returnItem,
        int $warehouseId,
        int $actorId,
        string $reason,
    ): SerialStateTransition {
        $transition = $this->transition(
            $serialId,
            'customer_return_voided',
            'customer-return-void:'.$returnItem->getKey(),
            $actorId,
            $reason,
            function (SerialNumber $serial) use ($returnItem, $warehouseId): array {
                $this->assertAwaitingInspection($serial);
                if ((int) $serial->warehouse_id !== $warehouseId
                    || (int) $serial->sale_document_item_id !== (int) $returnItem->original_document_item_id) {
                    $this->fail('Serial đã đổi kho hoặc nguồn bán nên không thể hủy phiếu khách trả.');
                }
                $latest = SerialStateTransition::query()
                    ->where('serial_number_id', $serial->getKey())
                    ->latest('id')
                    ->first();
                if (! $latest
                    || $latest->action !== 'customer_return_quarantined'
                    || (int) $latest->inventory_return_item_id !== (int) $returnItem->getKey()) {
                    $this->fail('Serial đã có xử lý hậu kiểm nên không thể hủy phiếu khách trả.');
                }
                $movement = StockMovement::query()
                    ->where('serial_state_transition_id', $latest->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                return [
                    'serial' => [
                        'inventory_zone_id' => null,
                        'status' => 'sold',
                        'disposition' => null,
                        'sold_at' => $returnItem->previous_sold_at,
                    ],
                    'zone' => null,
                    'inspection_result' => null,
                    'movement_type' => 'customer_return_void',
                    'quantity_delta' => 0,
                    'inventory_return_item_id' => $returnItem->getKey(),
                    'reversal_of_stock_movement_id' => $movement->getKey(),
                    'unit_cost' => $movement->unit_cost,
                    'reference' => $returnItem->inventoryReturn?->code.'-HUY',
                ];
            },
            $returnItem->getKey(),
        );

        return $transition;
    }

    public function returnToSupplier(
        int $serialId,
        InventoryReturnItem $returnItem,
        int $warehouseId,
        int $actorId,
        string $reason,
        int $unitCost,
        string $reference,
    ): SerialStateTransition {
        return $this->transition(
            $serialId,
            'supplier_returned',
            'supplier-return:'.$returnItem->getKey(),
            $actorId,
            $reason,
            function (SerialNumber $serial) use ($returnItem, $warehouseId, $unitCost, $reference): array {
                $this->assertStoreStock($serial);
                if ($serial->status !== 'available'
                    || $serial->disposition !== null
                    || $serial->inventoryZone?->code !== InventoryZone::SELLABLE
                    || (int) $serial->warehouse_id !== $warehouseId) {
                    $this->fail('Serial không thuộc khu bán được của kho trả nhà cung cấp.');
                }

                return [
                    'serial' => ['inventory_zone_id' => null, 'status' => 'returned_supplier', 'disposition' => null],
                    'zone' => null,
                    'inspection_result' => null,
                    'movement_type' => 'supplier_return',
                    'quantity_delta' => -1,
                    'inventory_return_item_id' => $returnItem->getKey(),
                    'unit_cost' => $unitCost,
                    'reference' => $reference,
                ];
            },
            $returnItem->getKey(),
        );
    }

    public function voidSupplierReturn(
        int $serialId,
        InventoryReturnItem $returnItem,
        int $warehouseId,
        int $actorId,
        string $reason,
    ): SerialStateTransition {
        return $this->transition(
            $serialId,
            'supplier_return_voided',
            'supplier-return-void:'.$returnItem->getKey(),
            $actorId,
            $reason,
            function (SerialNumber $serial) use ($returnItem, $warehouseId): array {
                $this->assertStoreStock($serial);
                if ($serial->status !== 'returned_supplier' || $serial->inventory_zone_id !== null) {
                    $this->fail('Serial đã thay đổi trạng thái nên không thể hủy phiếu trả nhà cung cấp.');
                }
                $latest = SerialStateTransition::query()
                    ->where('serial_number_id', $serial->getKey())
                    ->latest('id')
                    ->first();
                if (! $latest
                    || $latest->action !== 'supplier_returned'
                    || (int) $latest->inventory_return_item_id !== (int) $returnItem->getKey()) {
                    $this->fail('Serial đã có xử lý tiếp theo nên không thể hủy phiếu trả nhà cung cấp.');
                }
                $movement = StockMovement::query()
                    ->where('serial_state_transition_id', $latest->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $zone = InventoryZone::ensureSystemZones($warehouseId)[InventoryZone::SELLABLE];

                return [
                    'serial' => [
                        'warehouse_id' => $warehouseId,
                        'inventory_zone_id' => $zone->getKey(),
                        'status' => 'available',
                        'disposition' => null,
                    ],
                    'zone' => $zone,
                    'inspection_result' => null,
                    'movement_type' => 'supplier_return_void',
                    'quantity_delta' => 1,
                    'inventory_return_item_id' => $returnItem->getKey(),
                    'reversal_of_stock_movement_id' => $movement->getKey(),
                    'unit_cost' => $movement->unit_cost,
                    'reference' => $returnItem->inventoryReturn?->code.'-HUY',
                ];
            },
            $returnItem->getKey(),
        );
    }

    public function passInspection(int $serialId, array $data, int $actorId): SerialStateTransition
    {
        $condition = (string) ($data['condition'] ?? '');
        if (! in_array($condition, ['new', 'used'], true)) {
            $this->fail('Kết quả đạt phải xác định hàng mới hoặc hàng cũ.');
        }
        if ($condition === 'new' && ! filter_var($data['new_criteria_confirmed'] ?? false, FILTER_VALIDATE_BOOL)) {
            $this->fail('Cần xác nhận serial đáp ứng đầy đủ tiêu chí hàng mới.');
        }
        if ($condition === 'used' && ! config('inventory.used_goods_enabled')) {
            $this->fail('Chức năng bán hàng cũ đang tắt; không thể đưa serial hàng cũ về khu bán được.');
        }

        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $this->assertActiveWarehouse($warehouseId);
        $returnItemId = $this->customerReturnItemAwaitingInspectionId($serialId);

        $transition = $this->transition(
            $serialId,
            'inspection_passed',
            (string) ($data['idempotency_key'] ?? ''),
            $actorId,
            (string) ($data['reason'] ?? ''),
            function (SerialNumber $serial) use ($warehouseId, $condition): array {
                $this->assertAwaitingInspection($serial);
                $zone = InventoryZone::ensureSystemZones($warehouseId)[InventoryZone::SELLABLE];

                return [
                    'serial' => [
                        'warehouse_id' => $warehouseId,
                        'inventory_zone_id' => $zone->getKey(),
                        'condition' => $condition,
                        'status' => 'available',
                        'disposition' => null,
                    ],
                    'zone' => $zone,
                    'inspection_result' => 'passed',
                    'movement_type' => 'inspection_release',
                    'quantity_delta' => 1,
                    'unit_cost' => 0,
                    'reference' => 'Hậu kiểm đạt',
                ];
            },
            $returnItemId,
        );

        $this->confirmCustomerReturnCommercialEffect($transition, $actorId);

        return $transition;
    }

    public function failInspection(int $serialId, array $data, int $actorId): SerialStateTransition
    {
        $disposition = (string) ($data['disposition'] ?? '');
        if (! in_array($disposition, self::DEFECTIVE_DISPOSITIONS, true)) {
            $this->fail('Hàng không đạt phải có hướng xử lý hợp lệ.');
        }
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $this->assertActiveWarehouse($warehouseId);
        $returnItemId = $this->customerReturnItemAwaitingInspectionId($serialId);

        $transition = $this->transition(
            $serialId,
            'inspection_failed',
            (string) ($data['idempotency_key'] ?? ''),
            $actorId,
            (string) ($data['reason'] ?? ''),
            function (SerialNumber $serial) use ($warehouseId, $disposition): array {
                $this->assertAwaitingInspection($serial);
                $zone = InventoryZone::ensureSystemZones($warehouseId)[InventoryZone::DEFECTIVE];

                return [
                    'serial' => [
                        'warehouse_id' => $warehouseId,
                        'inventory_zone_id' => $zone->getKey(),
                        'status' => 'defective',
                        'disposition' => $disposition,
                    ],
                    'zone' => $zone,
                    'inspection_result' => 'failed',
                    'movement_type' => 'inspection_blocked',
                    'quantity_delta' => 0,
                    'unit_cost' => 0,
                    'reference' => 'Hậu kiểm không đạt',
                ];
            },
            $returnItemId,
        );

        $this->confirmCustomerReturnCommercialEffect($transition, $actorId);

        return $transition;
    }

    public function returnToQuarantine(int $serialId, array $data, int $actorId): SerialStateTransition
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $this->assertActiveWarehouse($warehouseId);

        return $this->transition(
            $serialId,
            'defective_returned_for_inspection',
            (string) ($data['idempotency_key'] ?? ''),
            $actorId,
            (string) ($data['reason'] ?? ''),
            function (SerialNumber $serial) use ($warehouseId): array {
                $this->assertStoreStock($serial);
                if ($serial->status !== 'defective'
                    || ! in_array($serial->disposition, ['repair', 'supplier_warranty'], true)
                    || $serial->inventoryZone?->code !== InventoryZone::DEFECTIVE) {
                    $this->fail('Chỉ hàng sửa chữa hoặc gửi bảo hành đã hoàn về mới được đưa lại khu chờ kiểm tra.');
                }
                $zone = InventoryZone::ensureSystemZones($warehouseId)[InventoryZone::QUARANTINE];

                return [
                    'serial' => [
                        'warehouse_id' => $warehouseId,
                        'inventory_zone_id' => $zone->getKey(),
                        'status' => 'quarantine',
                        'disposition' => null,
                    ],
                    'zone' => $zone,
                    'inspection_result' => 'pending',
                    'movement_type' => 'defective_return',
                    'quantity_delta' => 0,
                    'unit_cost' => 0,
                    'reference' => 'Hoàn về chờ kiểm tra',
                ];
            },
        );
    }

    private function transition(
        int $serialId,
        string $action,
        string $idempotencyKey,
        int $actorId,
        string $reason,
        callable $resolve,
        ?int $returnItemId = null,
    ): SerialStateTransition {
        $key = trim($idempotencyKey);
        $reason = trim($reason);
        if ($key === '') {
            $this->fail('Thiếu khóa chống gửi trùng thao tác serial.');
        }
        if ($reason === '') {
            $this->fail('Cần nhập lý do xử lý serial.');
        }

        return DB::transaction(function () use (
            $serialId, $action, $key, $actorId, $reason, $resolve, $returnItemId
        ): SerialStateTransition {
            $existing = SerialStateTransition::query()
                ->where('idempotency_key', $key)
                ->lockForUpdate()
                ->first();
            if ($existing) {
                if ((int) $existing->serial_number_id !== $serialId || $existing->action !== $action) {
                    $this->fail('Khóa chống gửi trùng đã thuộc thao tác serial khác.');
                }

                return $existing;
            }

            $serial = SerialNumber::query()->with('inventoryZone')->lockForUpdate()->findOrFail($serialId);
            $before = $this->state($serial);
            $resolved = $resolve($serial);
            $serial->update($resolved['serial']);
            $serial->refresh()->load('inventoryZone');
            $after = $this->state($serial);

            $transition = SerialStateTransition::query()->create([
                'serial_number_id' => $serial->getKey(),
                'inventory_return_item_id' => $resolved['inventory_return_item_id'] ?? $returnItemId,
                'serial_terminal_disposition_id' => $resolved['serial_terminal_disposition_id'] ?? null,
                'warehouse_id' => $serial->warehouse_id,
                'from_zone_id' => $before['inventory_zone_id'],
                'to_zone_id' => $after['inventory_zone_id'],
                'actor_id' => $actorId,
                'action' => $action,
                'inspection_result' => $resolved['inspection_result'] ?? null,
                'before_state' => $before,
                'after_state' => $after,
                'reason' => $reason,
                'idempotency_key' => $key,
            ]);

            StockMovement::query()->create([
                'product_id' => $serial->product_id,
                'warehouse_id' => $serial->warehouse_id,
                'inventory_return_item_id' => $resolved['inventory_return_item_id'] ?? $returnItemId,
                'serial_state_transition_id' => $transition->getKey(),
                'reversal_of_stock_movement_id' => $resolved['reversal_of_stock_movement_id'] ?? null,
                'user_id' => $actorId,
                'type' => $resolved['movement_type'],
                'condition' => $serial->condition,
                'quantity_delta' => (int) $resolved['quantity_delta'],
                'unit_cost' => (int) ($resolved['unit_cost'] ?? 0),
                'reference' => $resolved['reference'] ?? null,
            ]);

            DB::table('activity_logs')->insert([
                'user_id' => $actorId,
                'action' => 'serial.'.$action,
                'subject_type' => SerialNumber::class,
                'subject_id' => $serial->getKey(),
                'before' => json_encode($before, JSON_UNESCAPED_UNICODE),
                'after' => json_encode($after, JSON_UNESCAPED_UNICODE),
                'reason' => $reason,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $transition->fresh();
        }, 3);
    }

    private function confirmCustomerReturnCommercialEffect(SerialStateTransition $transition, int $actorId): void
    {
        if ($transition->inventory_return_item_id) {
            app(ReturnCommercialConfirmationService::class)->confirmIfInspectionComplete(
                (int) $transition->inventory_return_item_id,
                $actorId,
            );
        }
    }

    private function customerReturnItemAwaitingInspectionId(int $serialId): ?int
    {
        $transition = SerialStateTransition::query()
            ->where('serial_number_id', $serialId)
            ->where('action', 'customer_return_quarantined')
            ->latest('id')
            ->first(['inventory_return_item_id']);

        return $transition?->inventory_return_item_id ? (int) $transition->inventory_return_item_id : null;
    }

    private function assertAwaitingInspection(SerialNumber $serial): void
    {
        $this->assertStoreStock($serial);
        if ($serial->status !== 'quarantine'
            || $serial->disposition !== null
            || $serial->inventoryZone?->code !== InventoryZone::QUARANTINE) {
            $this->fail('Serial không ở khu chờ kiểm tra hoặc đã được xử lý.');
        }
    }

    private function assertStoreStock(SerialNumber $serial): void
    {
        if ($serial->ownership !== 'store_stock') {
            $this->fail('Tài sản của khách không được chuyển thành hàng tồn có thể bán.');
        }
    }

    private function assertActiveWarehouse(int $warehouseId): void
    {
        if ($warehouseId < 1 || ! Warehouse::query()->whereKey($warehouseId)->where('active', true)->exists()) {
            $this->fail('Kho đích không hợp lệ hoặc đã ngừng hoạt động.');
        }
    }

    private function hasValidPurchaseSource(SerialNumber $serial): bool
    {
        $source = $serial->sourceItem;
        return $source !== null
            && $source->product_id === $serial->product_id
            && $source->document !== null
            && $source->document->type === 'purchase'
            && $source->document->partner_id !== null;
    }

    private function terminalCode(string $type): string
    {
        $prefix = match ($type) {
            SerialTerminalDisposition::TYPE_SUPPLIER_RETURN => 'TNCC',
            SerialTerminalDisposition::TYPE_LIQUIDATION => 'TL',
            default => 'TH',
        };
        return $prefix.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
    }

    private function state(SerialNumber $serial): array
    {
        return [
            'warehouse_id' => $serial->warehouse_id,
            'inventory_zone_id' => $serial->inventory_zone_id,
            'zone' => $serial->inventoryZone?->code,
            'status' => $serial->status,
            'condition' => $serial->condition,
            'disposition' => $serial->disposition,
            'ownership' => $serial->ownership,
            'sale_document_item_id' => $serial->sale_document_item_id,
            'sold_at' => $serial->sold_at?->toISOString(),
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['serial' => $message]);
    }
}
