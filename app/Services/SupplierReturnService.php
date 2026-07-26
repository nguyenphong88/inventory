<?php

namespace App\Services;

use App\Models\DocumentItem;
use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use App\Models\InventoryReturnItem;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\WarrantyCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierReturnService
{
    public function createDraft(array $data, int $userId): InventoryReturn
    {
        return DB::transaction(function () use ($data, $userId): InventoryReturn {
            $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
            if ($idempotencyKey !== '') {
                $existing = InventoryReturn::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();
                if ($existing) {
                    if ((int) $existing->created_by !== $userId
                        || $existing->type !== InventoryReturn::TYPE_SUPPLIER
                        || (int) $existing->original_document_id !== (int) ($data['original_document_id'] ?? 0)) {
                        $this->fail('Khóa chống gửi trùng không khớp với yêu cầu trả hàng này.');
                    }
                    return $existing->load('items');
                }
            }

            $purchase = InventoryDocument::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['original_document_id']);
            $this->assertPurchaseHeader($purchase, $data);
            if (trim((string) ($data['reason'] ?? '')) === '') {
                $this->fail('Cần nhập lý do trả hàng.');
            }
            if (empty($data['items']) || ! is_array($data['items'])) {
                $this->fail('Phiếu trả hàng phải có ít nhất một sản phẩm.');
            }

            $return = InventoryReturn::query()->create([
                'type' => InventoryReturn::TYPE_SUPPLIER,
                'status' => InventoryReturn::STATUS_DRAFT,
                'code' => $this->newCode(),
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'original_document_id' => $purchase->getKey(),
                'partner_id' => $purchase->partner_id,
                'warehouse_id' => $purchase->warehouse_id,
                'created_by' => $userId,
                'return_date' => $data['return_date'],
                'reason' => trim((string) $data['reason']),
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $payload) {
                $sourceItem = DocumentItem::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $payload['original_document_item_id']);
                if ((int) $sourceItem->document_id !== (int) $purchase->getKey()) {
                    $this->fail('Dòng sản phẩm không thuộc phiếu mua nguồn.');
                }

                $requestedSerialIds = collect($payload['serial_number_ids'] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->values();
                $serialIds = $requestedSerialIds->unique()->values();
                if ($requestedSerialIds->count() !== $serialIds->count()) {
                    $this->fail('Danh sách serial trả hàng có giá trị trùng lặp.');
                }

                if ($serialIds->isNotEmpty()) {
                    $this->createSerializedItems($return, $purchase, $sourceItem, $serialIds->all(), $payload);
                    continue;
                }

                $this->createQuantityItem($return, $sourceItem, $payload);
            }

            return $return->load('items');
        }, 3);
    }

    public function post(InventoryReturn|int $return, int $userId): InventoryReturn
    {
        $returnId = $return instanceof InventoryReturn ? $return->getKey() : $return;

        return DB::transaction(function () use ($returnId, $userId): InventoryReturn {
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($returnId);
            if ($return->type !== InventoryReturn::TYPE_SUPPLIER) {
                $this->fail('Chứng từ không phải phiếu trả hàng nhà cung cấp.');
            }
            if ($return->isPosted()) {
                return $return->load('items');
            }
            if (! $return->isDraft()) {
                $this->fail('Chỉ phiếu trả hàng ở trạng thái nháp mới được ghi nhận.');
            }

            $purchase = InventoryDocument::query()
                ->lockForUpdate()
                ->findOrFail($return->original_document_id);
            $this->assertPurchaseHeader($purchase, [
                'partner_id' => $return->partner_id,
                'warehouse_id' => $return->warehouse_id,
            ]);

            $items = InventoryReturnItem::query()
                ->where('inventory_return_id', $return->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($items->isEmpty()) {
                $this->fail('Phiếu trả hàng phải có ít nhất một sản phẩm.');
            }

            foreach ($items as $item) {
                $sourceItem = DocumentItem::query()->lockForUpdate()->findOrFail($item->original_document_item_id);
                if ((int) $sourceItem->document_id !== (int) $purchase->getKey()
                    || (int) $sourceItem->product_id !== (int) $item->product_id) {
                    $this->fail('Dữ liệu dòng trả hàng không còn khớp với phiếu mua nguồn.');
                }

                if ($item->serial_number_id) {
                    $serial = SerialNumber::query()->lockForUpdate()->findOrFail($item->serial_number_id);
                    $this->assertAvailableSourceSerial($serial, $purchase, $sourceItem);
                    $serial->update(['status' => 'returned_supplier']);
                } else {
                    $this->assertQuantityAvailableForReturn($return, $sourceItem, $item->quantity);
                }

                StockMovement::query()->create([
                    'product_id' => $item->product_id,
                    'warehouse_id' => $return->warehouse_id,
                    'inventory_return_item_id' => $item->getKey(),
                    'user_id' => $userId,
                    'type' => 'supplier_return',
                    'condition' => $sourceItem->condition,
                    'quantity_delta' => -$item->quantity,
                    'unit_cost' => (int) $sourceItem->net_unit_price,
                    'reference' => $return->code,
                ]);
            }

            app(ReturnAccountingService::class)->recordCommercialCredit($return, $userId);
            $return->update([
                'status' => InventoryReturn::STATUS_POSTED,
                'posted_at' => now(),
            ]);
            app(ReturnAccountingService::class)->refreshDocumentForReturn($return);

            ActivityLogger::record(
                'supplier_return.posted',
                $return,
                ['status' => InventoryReturn::STATUS_DRAFT],
                $return->fresh()->toArray(),
            );

            return $return->fresh('items');
        }, 3);
    }

    public function void(InventoryReturn|int $return, int $userId, string $reason): InventoryReturn
    {
        $returnId = $return instanceof InventoryReturn ? $return->getKey() : $return;
        $reason = trim($reason);
        if ($reason === '') {
            $this->fail('Cần nhập lý do hủy phiếu trả nhà cung cấp.');
        }

        return DB::transaction(function () use ($returnId, $userId, $reason): InventoryReturn {
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($returnId);
            if ($return->type !== InventoryReturn::TYPE_SUPPLIER) {
                $this->fail('Chứng từ không phải phiếu trả hàng nhà cung cấp.');
            }
            if ($return->isVoided()) {
                return $return->load('items');
            }

            $wasPosted = $return->isPosted();
            if (! $wasPosted && ! $return->isDraft()) {
                $this->fail('Chỉ phiếu nháp hoặc đã ghi nhận mới có thể hủy.');
            }

            $items = InventoryReturnItem::query()
                ->where('inventory_return_id', $return->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($items as $item) {
                if ($item->serial_number_id) {
                    $serial = SerialNumber::query()->lockForUpdate()->findOrFail($item->serial_number_id);
                    if ($wasPosted) {
                        if ($serial->status !== 'returned_supplier') {
                            $this->fail("Serial {$serial->serial} đã thay đổi trạng thái, không thể hủy phiếu trả.");
                        }
                        $serial->update(['status' => 'available']);
                    }
                    $item->update(['serial_claim_key' => null]);
                } else {
                    $this->releaseQuantityClaim($item->original_document_item_id, $item->quantity);
                }

                if ($wasPosted) {
                    $movement = StockMovement::query()
                        ->where('inventory_return_item_id', $item->getKey())
                        ->where('type', 'supplier_return')
                        ->lockForUpdate()
                        ->firstOrFail();
                    if (StockMovement::query()->where('reversal_of_stock_movement_id', $movement->getKey())->exists()) {
                        $this->fail('Biến động kho của phiếu trả này đã được hoàn tác.');
                    }
                    StockMovement::query()->create([
                        'product_id' => $movement->product_id,
                        'warehouse_id' => $movement->warehouse_id,
                        'inventory_return_item_id' => $item->getKey(),
                        'reversal_of_stock_movement_id' => $movement->getKey(),
                        'user_id' => $userId,
                        'type' => 'supplier_return_void',
                        'condition' => $movement->condition,
                        'quantity_delta' => -$movement->quantity_delta,
                        'unit_cost' => $movement->unit_cost,
                        'reference' => $return->code.'-HUY',
                    ]);
                }
            }

            app(ReturnAccountingService::class)->reverseFinancials($return, $userId);
            $before = $return->toArray();
            $return->update([
                'status' => InventoryReturn::STATUS_VOIDED,
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => $reason,
            ]);
            app(ReturnAccountingService::class)->refreshDocumentForReturn($return);
            ActivityLogger::record('supplier_return.voided', $return, $before, $return->fresh()->toArray());

            return $return->fresh('items');
        }, 3);
    }

    private function createSerializedItems(
        InventoryReturn $return,
        InventoryDocument $purchase,
        DocumentItem $sourceItem,
        array $serialIds,
        array $payload,
    ): void {
        $serials = SerialNumber::query()
            ->whereIn('id', $serialIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        if ($serials->count() !== count($serialIds)) {
            $this->fail('Không tìm thấy đầy đủ serial cần trả.');
        }

        foreach ($serials as $serial) {
            $this->assertAvailableSourceSerial($serial, $purchase, $sourceItem);
            $claim = InventoryReturnItem::serialClaimKey($sourceItem->getKey(), $serial->getKey());
            if (InventoryReturnItem::query()->where('serial_claim_key', $claim)->exists()) {
                $this->fail("Serial {$serial->serial} đã có trong một phiếu trả hàng khác.");
            }

            $return->items()->create([
                'original_document_item_id' => $sourceItem->getKey(),
                'product_id' => $sourceItem->product_id,
                'serial_number_id' => $serial->getKey(),
                'quantity' => 1,
                'disposition' => InventoryReturnItem::DISPOSITION_RETURNED_SUPPLIER,
                'unit_amount' => (int) $sourceItem->gross_unit_price,
                'serial_claim_key' => $claim,
                'note' => $payload['note'] ?? null,
            ]);
        }
    }

    private function createQuantityItem(
        InventoryReturn $return,
        DocumentItem $sourceItem,
        array $payload,
    ): void {
        if (SerialNumber::query()->where('source_document_item_id', $sourceItem->getKey())->exists()) {
            $this->fail('Dòng mua có quản lý serial; cần chọn chính xác từng serial cần trả.');
        }

        $quantity = (int) ($payload['quantity'] ?? 0);
        if ($quantity < 1) {
            $this->fail('Số lượng trả phải lớn hơn 0.');
        }

        DB::table('inventory_return_quantity_claims')->insertOrIgnore([
            'original_document_item_id' => $sourceItem->getKey(),
            'claimed_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $claim = DB::table('inventory_return_quantity_claims')
            ->where('original_document_item_id', $sourceItem->getKey())
            ->lockForUpdate()
            ->first();
        $claimed = (int) $claim->claimed_quantity;
        if ($claimed + $quantity > (int) $sourceItem->quantity) {
            $this->fail('Tổng số lượng trả vượt quá số lượng trên phiếu mua nguồn.');
        }
        DB::table('inventory_return_quantity_claims')
            ->where('original_document_item_id', $sourceItem->getKey())
            ->update([
                'claimed_quantity' => $claimed + $quantity,
                'updated_at' => now(),
            ]);

        $return->items()->create([
            'original_document_item_id' => $sourceItem->getKey(),
            'product_id' => $sourceItem->product_id,
            'quantity' => $quantity,
            'disposition' => InventoryReturnItem::DISPOSITION_RETURNED_SUPPLIER,
            'unit_amount' => (int) $sourceItem->gross_unit_price,
            'note' => $payload['note'] ?? null,
        ]);
    }

    private function assertPurchaseHeader(InventoryDocument $purchase, array $data): void
    {
        if ($purchase->type !== 'purchase') {
            $this->fail('Phiếu nguồn phải là phiếu mua hàng.');
        }
        if (isset($data['partner_id']) && (int) $data['partner_id'] !== (int) $purchase->partner_id) {
            $this->fail('Nhà cung cấp không khớp với phiếu mua nguồn.');
        }
        if (isset($data['warehouse_id']) && (int) $data['warehouse_id'] !== (int) $purchase->warehouse_id) {
            $this->fail('Kho trả hàng không khớp với kho của phiếu mua nguồn.');
        }
    }

    private function assertAvailableSourceSerial(
        SerialNumber $serial,
        InventoryDocument $purchase,
        DocumentItem $sourceItem,
    ): void {
        if ((int) $serial->source_document_item_id !== (int) $sourceItem->getKey()
            || (int) $serial->product_id !== (int) $sourceItem->product_id) {
            $this->fail("Serial {$serial->serial} không thuộc dòng mua nguồn.");
        }
        if ($serial->status !== 'available') {
            $this->fail("Serial {$serial->serial} không còn sẵn sàng để trả.");
        }
        if ((int) $serial->warehouse_id !== (int) $purchase->warehouse_id) {
            $this->fail("Serial {$serial->serial} không còn ở kho của phiếu mua nguồn.");
        }

        $openWarrantyCase = WarrantyCase::query()
            ->whereIn('status', WarrantyCaseService::OPEN_STATUSES)
            ->where(function ($query) use ($serial): void {
                $query->where('serial_number_id', $serial->getKey())
                    ->orWhereHas('items', fn ($items) => $items->where('serial_number_id', $serial->getKey()));
            })
            ->lockForUpdate()
            ->first();
        if ($openWarrantyCase) {
            $this->fail(
                "Serial {$serial->serial} đang được tiếp nhận trong hồ sơ {$openWarrantyCase->code}; "
                .'cần hoàn tất hoặc hủy hồ sơ bảo hành/sửa dịch vụ trước khi trả nhà cung cấp.'
            );
        }
    }

    private function assertQuantityAvailableForReturn(
        InventoryReturn $return,
        DocumentItem $sourceItem,
        int $quantity,
    ): void {
        Product::query()->lockForUpdate()->findOrFail($sourceItem->product_id);
        $movements = StockMovement::query()
            ->where('product_id', $sourceItem->product_id)
            ->where('warehouse_id', $return->warehouse_id)
            ->where('condition', $sourceItem->condition)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['quantity_delta']);
        $available = (int) $movements->sum('quantity_delta');

        if ($available < $quantity) {
            $this->fail(
                "Tồn khả dụng chỉ còn {$available}, không đủ để trả {$quantity} sản phẩm cho nhà cung cấp."
            );
        }
    }

    private function releaseQuantityClaim(int $sourceItemId, int $quantity): void
    {
        $claim = DB::table('inventory_return_quantity_claims')
            ->where('original_document_item_id', $sourceItemId)
            ->lockForUpdate()
            ->first();
        if (! $claim) {
            $this->fail('Không tìm thấy dữ liệu giữ chỗ số lượng của phiếu trả.');
        }
        $remaining = max(0, (int) $claim->claimed_quantity - $quantity);
        DB::table('inventory_return_quantity_claims')
            ->where('original_document_item_id', $sourceItemId)
            ->update(['claimed_quantity' => $remaining, 'updated_at' => now()]);
    }

    private function newCode(): string
    {
        return 'TNCC-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['return' => $message]);
    }
}
