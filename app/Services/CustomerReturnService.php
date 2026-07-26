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

class CustomerReturnService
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
                        || $existing->type !== InventoryReturn::TYPE_CUSTOMER
                        || (int) $existing->original_document_id !== (int) ($data['original_document_id'] ?? 0)
                        || (int) $existing->warranty_case_id !== (int) ($data['warranty_case_id'] ?? 0)) {
                        $this->fail('Khóa chống gửi trùng không khớp với yêu cầu khách trả hàng này.');
                    }

                    return $existing->load('items');
                }
            }

            $sale = InventoryDocument::query()->lockForUpdate()->findOrFail((int) $data['original_document_id']);
            $this->assertSaleHeader($sale, $data);
            if (trim((string) ($data['reason'] ?? '')) === '') {
                $this->fail('Cần nhập lý do khách trả hàng.');
            }
            if (empty($data['items']) || ! is_array($data['items'])) {
                $this->fail('Phiếu khách trả phải có ít nhất một sản phẩm.');
            }

            $return = InventoryReturn::query()->create([
                'type' => InventoryReturn::TYPE_CUSTOMER,
                'status' => InventoryReturn::STATUS_DRAFT,
                'code' => $this->newCode(),
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'original_document_id' => $sale->getKey(),
                'warranty_case_id' => $data['warranty_case_id'] ?? null,
                'partner_id' => $sale->partner_id,
                'warehouse_id' => $sale->warehouse_id,
                'created_by' => $userId,
                'return_date' => $data['return_date'],
                'reason' => trim((string) $data['reason']),
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $payload) {
                $sourceItem = DocumentItem::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $payload['original_document_item_id']);
                if ((int) $sourceItem->document_id !== (int) $sale->getKey()) {
                    $this->fail('Dòng sản phẩm không thuộc phiếu bán nguồn.');
                }

                $requestedSerialIds = collect($payload['serial_number_ids'] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->values();
                $serialIds = $requestedSerialIds->unique()->values();
                if ($requestedSerialIds->count() !== $serialIds->count()) {
                    $this->fail('Danh sách serial khách trả có giá trị trùng lặp.');
                }

                if ($serialIds->isNotEmpty()) {
                    $this->createSerializedItems($return, $sale, $sourceItem, $serialIds->all(), $payload);
                } else {
                    $this->createQuantityItem($return, $sourceItem, $payload);
                }
            }

            $this->lockAndValidateWarrantyCase(
                $return,
                InventoryReturnItem::query()
                    ->where('inventory_return_id', $return->getKey())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(),
            );

            return $return->load('items');
        }, 3);
    }

    public function post(InventoryReturn|int $return, int $userId): InventoryReturn
    {
        $returnId = $return instanceof InventoryReturn ? $return->getKey() : $return;

        return DB::transaction(function () use ($returnId, $userId): InventoryReturn {
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($returnId);
            if ($return->type !== InventoryReturn::TYPE_CUSTOMER) {
                $this->fail('Chứng từ không phải phiếu khách trả hàng.');
            }
            if ($return->isPosted()) {
                return $return->load('items');
            }
            if (! $return->isDraft()) {
                $this->fail('Chỉ phiếu khách trả ở trạng thái nháp mới được ghi nhận.');
            }

            $sale = InventoryDocument::query()->lockForUpdate()->findOrFail($return->original_document_id);
            $this->assertSaleHeader($sale, [
                'partner_id' => $return->partner_id,
                'warehouse_id' => $return->warehouse_id,
            ]);
            $items = InventoryReturnItem::query()
                ->where('inventory_return_id', $return->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($items->isEmpty()) {
                $this->fail('Phiếu khách trả phải có ít nhất một sản phẩm.');
            }

            $linkedCase = $this->lockAndValidateWarrantyCase($return, $items);
            if ($linkedCase) {
                $return->update([
                    'warranty_case_snapshot' => $this->warrantySnapshot($linkedCase),
                ]);
            }

            foreach ($items as $item) {
                $sourceItem = DocumentItem::query()->lockForUpdate()->findOrFail($item->original_document_item_id);
                if ((int) $sourceItem->document_id !== (int) $sale->getKey()
                    || (int) $sourceItem->product_id !== (int) $item->product_id) {
                    $this->fail('Dữ liệu dòng khách trả không còn khớp với phiếu bán nguồn.');
                }

                if ($item->serial_number_id) {
                    $serial = SerialNumber::query()->lockForUpdate()->findOrFail($item->serial_number_id);
                    $this->assertSoldSourceSerial($serial, $sourceItem);
                    $item->update(['previous_sold_at' => $serial->sold_at]);
                    $serial->update([
                        'status' => $item->disposition === InventoryReturnItem::DISPOSITION_QUARANTINE
                            ? 'quarantine'
                            : 'available',
                    ]);
                }

                StockMovement::query()->create([
                    'product_id' => $item->product_id,
                    'warehouse_id' => $return->warehouse_id,
                    'inventory_return_item_id' => $item->getKey(),
                    'user_id' => $userId,
                    'type' => 'customer_return',
                    'condition' => $sourceItem->condition,
                    'quantity_delta' => $item->disposition === InventoryReturnItem::DISPOSITION_QUARANTINE
                        ? 0
                        : $item->quantity,
                    'unit_cost' => (int) $sourceItem->net_unit_price,
                    'reference' => $return->code,
                ]);
            }

            if ($linkedCase) {
                $from = $linkedCase->status;
                $linkedCase->forceFill([
                    'status' => 'refunded',
                    'resolution' => 'refunded',
                    'completed_at' => now(),
                ])->save();
                $event = $linkedCase->events()->create([
                    'user_id' => $userId,
                    'from_status' => $from,
                    'to_status' => 'refunded',
                    'action' => 'customer_return_converted',
                    'note' => "Chuyển hồ sơ bảo hành thành phiếu khách trả {$return->code}.",
                    'metadata' => [
                        'inventory_return_id' => $return->getKey(),
                        'inventory_return_code' => $return->code,
                    ],
                ]);
                $snapshot = $return->warranty_case_snapshot;
                $snapshot['conversion'] = [
                    'event_id' => $event->getKey(),
                    'case_updated_at' => $linkedCase->updated_at?->format('Y-m-d H:i:s'),
                ];
                $return->update(['warranty_case_snapshot' => $snapshot]);
            }

            app(ReturnAccountingService::class)->recordCommercialCredit($return, $userId);
            $return->update(['status' => InventoryReturn::STATUS_POSTED, 'posted_at' => now()]);
            app(ReturnAccountingService::class)->refreshDocumentForReturn($return);
            ActivityLogger::record(
                'customer_return.posted',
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
            $this->fail('Cần nhập lý do hủy phiếu khách trả.');
        }

        return DB::transaction(function () use ($returnId, $userId, $reason): InventoryReturn {
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($returnId);
            if ($return->type !== InventoryReturn::TYPE_CUSTOMER) {
                $this->fail('Chứng từ không phải phiếu khách trả hàng.');
            }
            if ($return->isVoided()) {
                return $return->load('items');
            }
            $wasPosted = $return->isPosted();
            if (! $wasPosted && ! $return->isDraft()) {
                $this->fail('Chỉ phiếu nháp hoặc đã ghi nhận mới có thể hủy.');
            }

            $linkedCase = $this->lockWarrantyCaseForVoid($return, $wasPosted);

            $items = InventoryReturnItem::query()
                ->where('inventory_return_id', $return->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            foreach ($items as $item) {
                if ($item->serial_number_id) {
                    $serial = SerialNumber::query()->lockForUpdate()->findOrFail($item->serial_number_id);
                    if ($wasPosted) {
                        if ((int) $serial->sale_document_item_id !== (int) $item->original_document_item_id
                            || (int) $serial->warehouse_id !== (int) $return->warehouse_id
                            || ! in_array($serial->status, ['available', 'quarantine'], true)) {
                            $this->fail("Serial {$serial->serial} đã được bán lại hoặc thay đổi trạng thái, không thể hủy.");
                        }
                        $serial->update([
                            'status' => 'sold',
                            'sold_at' => $item->previous_sold_at,
                        ]);
                    }
                    $item->update(['serial_claim_key' => null]);
                } else {
                    if ($wasPosted) {
                        $this->assertReturnedQuantityStillAvailable($return, $item);
                    }
                    $this->releaseQuantityClaim($item->original_document_item_id, $item->quantity);
                }

                if ($wasPosted) {
                    $movement = StockMovement::query()
                        ->where('inventory_return_item_id', $item->getKey())
                        ->where('type', 'customer_return')
                        ->lockForUpdate()
                        ->firstOrFail();
                    if (StockMovement::query()->where('reversal_of_stock_movement_id', $movement->getKey())->exists()) {
                        $this->fail('Biến động kho của phiếu khách trả đã được hoàn tác.');
                    }
                    StockMovement::query()->create([
                        'product_id' => $movement->product_id,
                        'warehouse_id' => $movement->warehouse_id,
                        'inventory_return_item_id' => $item->getKey(),
                        'reversal_of_stock_movement_id' => $movement->getKey(),
                        'user_id' => $userId,
                        'type' => 'customer_return_void',
                        'condition' => $movement->condition,
                        'quantity_delta' => -$movement->quantity_delta,
                        'unit_cost' => $movement->unit_cost,
                        'reference' => $return->code.'-HUY',
                    ]);
                }
            }

            if ($linkedCase) {
                $this->restoreWarrantyCase($return, $linkedCase, $userId);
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
            ActivityLogger::record('customer_return.voided', $return, $before, $return->fresh()->toArray());

            return $return->fresh('items');
        }, 3);
    }

    private function assertReturnedQuantityStillAvailable(
        InventoryReturn $return,
        InventoryReturnItem $item,
    ): void {
        $sourceItem = DocumentItem::query()
            ->lockForUpdate()
            ->findOrFail($item->original_document_item_id);
        if ((int) $sourceItem->product_id !== (int) $item->product_id) {
            $this->fail('Dữ liệu dòng khách trả không còn khớp với phiếu bán nguồn.');
        }

        Product::query()->lockForUpdate()->findOrFail($item->product_id);
        $available = (int) StockMovement::query()
            ->where('product_id', $item->product_id)
            ->where('warehouse_id', $return->warehouse_id)
            ->where('condition', $sourceItem->condition)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['quantity_delta'])
            ->sum('quantity_delta');

        if ($available < (int) $item->quantity) {
            $this->fail(
                "Tồn khả dụng chỉ còn {$available}, hàng khách trả đã được xuất tiếp nên không thể hủy phiếu."
            );
        }
    }

    private function createSerializedItems(
        InventoryReturn $return,
        InventoryDocument $sale,
        DocumentItem $sourceItem,
        array $serialIds,
        array $payload,
    ): void {
        $serials = SerialNumber::query()->whereIn('id', $serialIds)->orderBy('id')->lockForUpdate()->get();
        if ($serials->count() !== count($serialIds)) {
            $this->fail('Không tìm thấy đầy đủ serial khách trả.');
        }
        $disposition = (string) ($payload['disposition'] ?? InventoryReturnItem::DISPOSITION_RESTOCK);
        if (! in_array($disposition, [
            InventoryReturnItem::DISPOSITION_RESTOCK,
            InventoryReturnItem::DISPOSITION_QUARANTINE,
        ], true)) {
            $this->fail('Cách xử lý hàng khách trả không hợp lệ.');
        }

        foreach ($serials as $serial) {
            $this->assertSoldSourceSerial($serial, $sourceItem);
            $this->assertWarrantyCaseSelection($return, $sale, $serial);
            if ((int) $serial->warehouse_id !== (int) $sale->warehouse_id) {
                $this->fail("Serial {$serial->serial} không thuộc kho của phiếu bán nguồn.");
            }
            $claim = InventoryReturnItem::serialClaimKey($sourceItem->getKey(), $serial->getKey());
            if (InventoryReturnItem::query()->where('serial_claim_key', $claim)->exists()) {
                $this->fail("Serial {$serial->serial} đã có trong một phiếu khách trả khác.");
            }
            $return->items()->create([
                'original_document_item_id' => $sourceItem->getKey(),
                'product_id' => $sourceItem->product_id,
                'serial_number_id' => $serial->getKey(),
                'quantity' => 1,
                'disposition' => $disposition,
                'unit_amount' => (int) $sourceItem->gross_unit_price,
                'serial_claim_key' => $claim,
                'previous_sold_at' => $serial->sold_at,
                'note' => $payload['note'] ?? null,
            ]);
        }
    }

    private function createQuantityItem(InventoryReturn $return, DocumentItem $sourceItem, array $payload): void
    {
        if (SerialNumber::query()->where('sale_document_item_id', $sourceItem->getKey())->exists()) {
            $this->fail('Dòng bán có quản lý serial; cần chọn chính xác từng serial khách trả.');
        }
        if (($payload['disposition'] ?? InventoryReturnItem::DISPOSITION_RESTOCK) !== InventoryReturnItem::DISPOSITION_RESTOCK) {
            $this->fail('Sản phẩm không quản lý serial chỉ có thể nhập lại kho bán được.');
        }
        $quantity = (int) ($payload['quantity'] ?? 0);
        if ($quantity < 1) {
            $this->fail('Số lượng khách trả phải lớn hơn 0.');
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
            $this->fail('Tổng số lượng khách trả vượt quá số lượng trên phiếu bán nguồn.');
        }
        DB::table('inventory_return_quantity_claims')
            ->where('original_document_item_id', $sourceItem->getKey())
            ->update(['claimed_quantity' => $claimed + $quantity, 'updated_at' => now()]);

        $return->items()->create([
            'original_document_item_id' => $sourceItem->getKey(),
            'product_id' => $sourceItem->product_id,
            'quantity' => $quantity,
            'disposition' => InventoryReturnItem::DISPOSITION_RESTOCK,
            'unit_amount' => (int) $sourceItem->gross_unit_price,
            'note' => $payload['note'] ?? null,
        ]);
    }

    private function assertSaleHeader(InventoryDocument $sale, array $data): void
    {
        if ($sale->type !== 'sale') {
            $this->fail('Phiếu nguồn phải là phiếu bán hàng.');
        }
        if (isset($data['partner_id']) && (int) $data['partner_id'] !== (int) $sale->partner_id) {
            $this->fail('Khách hàng không khớp với phiếu bán nguồn.');
        }
        if (isset($data['warehouse_id']) && (int) $data['warehouse_id'] !== (int) $sale->warehouse_id) {
            $this->fail('Kho nhận lại không khớp với kho của phiếu bán nguồn.');
        }
    }

    private function assertSoldSourceSerial(SerialNumber $serial, DocumentItem $sourceItem): void
    {
        if ((int) $serial->sale_document_item_id !== (int) $sourceItem->getKey()
            || (int) $serial->product_id !== (int) $sourceItem->product_id) {
            $this->fail("Serial {$serial->serial} không thuộc dòng bán nguồn.");
        }
        if ($serial->status !== 'sold') {
            $this->fail("Serial {$serial->serial} không ở trạng thái đã bán để nhận lại.");
        }
    }

    private function assertWarrantyCaseSelection(
        InventoryReturn $return,
        InventoryDocument $sale,
        SerialNumber $serial,
    ): void {
        $openCases = WarrantyCase::query()
            ->whereIn('status', WarrantyCaseService::OPEN_STATUSES)
            ->where(function ($query) use ($serial): void {
                $query->where('serial_number_id', $serial->getKey())
                    ->orWhereHas('items', fn ($items) => $items->where('serial_number_id', $serial->getKey()));
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($openCases->isEmpty()) {
            if ($return->warranty_case_id) {
                $this->fail("Serial {$serial->serial} không thuộc hồ sơ bảo hành đang mở đã chọn.");
            }

            return;
        }

        $linkedCase = $openCases->firstWhere('id', (int) $return->warranty_case_id);
        if (! $linkedCase) {
            $codes = $openCases->pluck('code')->join(', ');
            $this->fail(
                "Serial {$serial->serial} đang ở hồ sơ bảo hành {$codes}. "
                .'Cần chọn đúng hồ sơ để chuyển thành phiếu khách trả.'
            );
        }
        if ((int) $linkedCase->sale_document_id !== (int) $sale->getKey()) {
            $this->fail("Hồ sơ bảo hành {$linkedCase->code} không thuộc phiếu bán nguồn.");
        }
    }

    private function lockAndValidateWarrantyCase(
        InventoryReturn $return,
        $items,
    ): ?WarrantyCase {
        $serialIds = $items->pluck('serial_number_id')->filter()->map(fn ($id) => (int) $id)->values();
        if ($return->warranty_case_id && $serialIds->isEmpty()) {
            $this->fail('Chỉ có thể liên kết hồ sơ bảo hành khi phiếu khách trả có serial.');
        }

        $linkedCase = $return->warranty_case_id
            ? WarrantyCase::query()->lockForUpdate()->findOrFail($return->warranty_case_id)
            : null;
        if ($linkedCase) {
            if (! in_array($linkedCase->status, WarrantyCaseService::OPEN_STATUSES, true)
                || (int) $linkedCase->sale_document_id !== (int) $return->original_document_id) {
                $this->fail("Hồ sơ bảo hành {$linkedCase->code} không còn hợp lệ để chuyển thành phiếu khách trả.");
            }
            $caseSerialIds = $linkedCase->items()
                ->whereNotNull('serial_number_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('serial_number_id')
                ->push($linkedCase->serial_number_id)
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique();
            if ($serialIds->diff($caseSerialIds)->isNotEmpty()
                || $caseSerialIds->diff($serialIds)->isNotEmpty()) {
                $this->fail(
                    "Phiếu khách trả phải gồm đầy đủ và đúng các serial của hồ sơ bảo hành {$linkedCase->code}."
                );
            }
        }

        foreach ($serialIds as $serialId) {
            $serial = SerialNumber::query()->lockForUpdate()->findOrFail($serialId);
            $this->assertWarrantyCaseSelection(
                $return,
                InventoryDocument::query()->findOrFail($return->original_document_id),
                $serial,
            );
        }

        return $linkedCase;
    }

    private function warrantySnapshot(WarrantyCase $case): array
    {
        return [
            'status' => $case->status,
            'resolution' => $case->resolution,
            'refund_amount' => $case->refund_amount,
            'completed_at' => $case->completed_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function lockWarrantyCaseForVoid(InventoryReturn $return, bool $wasPosted): ?WarrantyCase
    {
        if (! $wasPosted || ! $return->warranty_case_id) {
            return null;
        }

        $case = WarrantyCase::query()->lockForUpdate()->findOrFail($return->warranty_case_id);
        $snapshot = $return->warranty_case_snapshot;
        $conversion = $snapshot['conversion'] ?? [];
        $eventId = (int) ($conversion['event_id'] ?? 0);
        $latestEventId = (int) $case->events()->orderByDesc('id')->lockForUpdate()->value('id');
        if ($case->status !== 'refunded'
            || $case->resolution !== 'refunded'
            || $case->updated_at?->format('Y-m-d H:i:s') !== ($conversion['case_updated_at'] ?? null)
            || $latestEventId !== $eventId) {
            $this->fail(
                "Hồ sơ bảo hành {$case->code} đã thay đổi sau khi chuyển thành phiếu khách trả, không thể hủy tự động."
            );
        }

        return $case;
    }

    private function restoreWarrantyCase(InventoryReturn $return, WarrantyCase $case, int $userId): void
    {
        $snapshot = $return->warranty_case_snapshot;
        $from = $case->status;
        $case->forceFill([
            'status' => $snapshot['status'],
            'resolution' => $snapshot['resolution'],
            'refund_amount' => $snapshot['refund_amount'],
            'completed_at' => $snapshot['completed_at'],
        ])->save();
        $case->events()->create([
            'user_id' => $userId,
            'from_status' => $from,
            'to_status' => $case->status,
            'action' => 'customer_return_conversion_voided',
            'note' => "Khôi phục hồ sơ bảo hành do hủy phiếu khách trả {$return->code}.",
            'metadata' => ['inventory_return_id' => $return->getKey()],
        ]);
    }

    private function releaseQuantityClaim(int $sourceItemId, int $quantity): void
    {
        $claim = DB::table('inventory_return_quantity_claims')
            ->where('original_document_item_id', $sourceItemId)
            ->lockForUpdate()
            ->first();
        if (! $claim) {
            $this->fail('Không tìm thấy dữ liệu giữ chỗ số lượng của phiếu khách trả.');
        }
        DB::table('inventory_return_quantity_claims')
            ->where('original_document_item_id', $sourceItemId)
            ->update([
                'claimed_quantity' => max(0, (int) $claim->claimed_quantity - $quantity),
                'updated_at' => now(),
            ]);
    }

    private function newCode(): string
    {
        return 'KTH-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['return' => $message]);
    }
}
