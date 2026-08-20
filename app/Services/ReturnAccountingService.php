<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingTransaction;
use App\Models\DocumentItem;
use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use App\Models\InventoryReturnItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnAccountingService
{
    public function recordCommercialCredit(InventoryReturn|int $return, int $userId): InventoryReturn
    {
        $returnId = $return instanceof InventoryReturn ? $return->getKey() : $return;

        return DB::transaction(function () use ($returnId, $userId): InventoryReturn {
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($returnId);
            if ($return->type === InventoryReturn::TYPE_SUPPLIER
                && ((int) $return->commercial_total > 0 || $return->financial_status !== 'pending')) {
                return $return->load('items');
            }
            $canRecord = $return->type === InventoryReturn::TYPE_SUPPLIER
                ? $return->isDraft()
                : $return->isCommerciallyConfirmed();
            if (! $canRecord) {
                $this->fail($return->type === InventoryReturn::TYPE_CUSTOMER
                    ? 'Chỉ phiếu khách trả đã được kho xác nhận hậu kiểm mới được ghi giảm giá trị thương mại.'
                    : 'Chỉ phiếu trả hàng nháp mới được ghi nhận giá trị thương mại.');
            }

            $document = InventoryDocument::query()
                ->lockForUpdate()
                ->findOrFail($return->original_document_id);
            if ($document->type !== $return->expectedOriginalDocumentType()) {
                $this->fail('Loại phiếu nguồn không phù hợp với phiếu trả hàng.');
            }

            $items = InventoryReturnItem::query()
                ->where('inventory_return_id', $return->getKey())
                ->when(
                    $return->type === InventoryReturn::TYPE_CUSTOMER,
                    fn ($query) => $query->whereNotNull('commercial_confirmed_at')
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($items->isEmpty()) {
                $this->fail('Phiếu trả hàng phải có ít nhất một sản phẩm.');
            }

            $commercialTotal = 0;
            foreach ($items as $item) {
                $source = DocumentItem::query()
                    ->lockForUpdate()
                    ->findOrFail($item->original_document_item_id);
                if ((int) $source->document_id !== (int) $document->getKey()
                    || (int) $source->product_id !== (int) $item->product_id) {
                    $this->fail('Dòng trả hàng không còn khớp với phiếu nguồn.');
                }

                $net = (int) $source->net_unit_price * (int) $item->quantity;
                $gross = (int) $source->gross_unit_price * (int) $item->quantity;
                $tax = max(0, $gross - $net);
                $item->update([
                    'unit_amount' => (int) $source->gross_unit_price,
                    'net_amount' => $net,
                    'tax_amount' => $tax,
                    'gross_amount' => $gross,
                ]);
                $commercialTotal += $gross;
            }

            $previousCommercialTotal = (int) $return->commercial_total;
            $additionalCommercialTotal = max(0, $commercialTotal - $previousCommercialTotal);
            $accounting = app(AccountingService::class);
            $openDebt = max(0, $accounting->adjustedPayableTotal($document) - (int) $document->paid_amount);
            $additionalDebtOffset = min($additionalCommercialTotal, $openDebt);
            $debtOffset = (int) $return->debt_offset + $additionalDebtOffset;
            $refundDue = (int) $return->refund_due + max(0, $additionalCommercialTotal - $additionalDebtOffset);
            $return->update([
                'commercial_total' => $commercialTotal,
                'debt_offset' => $debtOffset,
                'refund_due' => $refundDue,
                'financial_status' => $refundDue > 0 ? 'refund_due' : 'settled',
            ]);

            ActivityLogger::record(
                'inventory_return.commercial_credit_recorded',
                $return,
                ['financial_status' => 'pending'],
                [
                    'commercial_total' => $commercialTotal,
                    'debt_offset' => $debtOffset,
                    'refund_due' => $refundDue,
                    'financial_status' => $return->financial_status,
                    'items' => $items->fresh()->map->only([
                        'id',
                        'original_document_item_id',
                        'quantity',
                        'net_amount',
                        'tax_amount',
                        'gross_amount',
                    ])->all(),
                    'created_by' => $userId,
                ],
            );

            return $return->fresh('items');
        }, 3);
    }

    public function settleRefund(
        InventoryReturn|int $return,
        AccountingAccount|int $account,
        int $userId,
        array $data = [],
    ): AccountingTransaction {
        $returnId = $return instanceof InventoryReturn ? $return->getKey() : $return;
        $accountId = $account instanceof AccountingAccount ? $account->getKey() : $account;

        return DB::transaction(function () use ($returnId, $accountId, $userId, $data): AccountingTransaction {
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($returnId);
            if (! config('inventory.accounting_enabled')) {
                $this->fail('Chức năng kế toán đang tắt, không thể ghi nhận hoàn tiền.');
            }
            if (! $return->isPosted()) {
                $this->fail('Chỉ phiếu trả hàng đã ghi nhận mới được xử lý hoàn tiền.');
            }
            $transactionDate = (string) ($data['transaction_date'] ?? today()->toDateString());
            $reference = trim((string) ($data['reference'] ?? $return->code));
            $reference = $reference !== '' ? $reference : $return->code;
            $note = trim((string) ($data['note'] ?? ''));
            $note = $note !== '' ? $note : null;
            $expectedRefundDue = isset($data['expected_refund_due'])
                ? (int) $data['expected_refund_due']
                : null;
            $existing = AccountingTransaction::query()
                ->where('inventory_return_id', $return->getKey())
                ->where('source', 'return')
                ->lockForUpdate()
                ->first();
            if ($existing) {
                if ((int) $existing->account_id !== (int) $accountId
                    || $existing->transaction_date?->toDateString() !== $transactionDate
                    || (string) $existing->reference !== $reference
                    || ($existing->note ?: null) !== $note
                    || ($expectedRefundDue !== null && (int) $existing->amount !== $expectedRefundDue)) {
                    $this->fail('Khoản hoàn tiền đã được ghi nhận với thông tin khác; vui lòng tải lại phiếu.');
                }

                return $existing;
            }
            if ($return->financial_status !== 'refund_due') {
                $this->fail('Phiếu trả hàng không có khoản hoàn tiền đang chờ xử lý.');
            }
            if ((int) $return->refund_due < 1) {
                $this->fail('Số tiền cần hoàn phải lớn hơn 0.');
            }
            if ($expectedRefundDue !== null && $expectedRefundDue !== (int) $return->refund_due) {
                $this->fail('Số tiền chờ hoàn đã thay đổi; vui lòng tải lại phiếu trước khi ghi nhận.');
            }

            $account = AccountingAccount::query()->lockForUpdate()->findOrFail($accountId);
            if (! $account->active) {
                $this->fail('Tài khoản thu chi đã ngừng hoạt động.');
            }
            $document = InventoryDocument::query()
                ->lockForUpdate()
                ->findOrFail($return->original_document_id);
            $customerReturn = $return->type === InventoryReturn::TYPE_CUSTOMER;
            $refundAmount = (int) $return->refund_due;
            $transaction = AccountingTransaction::query()->create([
                'account_id' => $account->getKey(),
                'document_id' => $document->getKey(),
                'inventory_return_id' => $return->getKey(),
                'partner_id' => $return->partner_id,
                'created_by' => $userId,
                'direction' => $customerReturn ? 'payment' : 'receipt',
                'source' => 'return',
                'category' => $customerReturn
                    ? 'Hoàn tiền khách trả hàng'
                    : 'Nhận hoàn tiền trả nhà cung cấp',
                'transaction_date' => $transactionDate,
                'amount' => $refundAmount,
                'reference' => $reference,
                'note' => $note,
            ]);
            $return->update([
                'refund_due' => 0,
                'financial_status' => 'settled',
            ]);
            app(AccountingService::class)->refreshDocumentPayment($document);
            ActivityLogger::record(
                'inventory_return.refund_settled',
                $return,
                [
                    'refund_due' => $refundAmount,
                    'financial_status' => 'refund_due',
                ],
                [
                    'refund_due' => 0,
                    'financial_status' => 'settled',
                    'accounting_transaction_id' => $transaction->getKey(),
                    'account_id' => $transaction->account_id,
                    'direction' => $transaction->direction,
                    'transaction_date' => $transaction->transaction_date?->toDateString(),
                    'amount' => (int) $transaction->amount,
                    'reference' => $transaction->reference,
                    'note' => $transaction->note,
                    'created_by' => $userId,
                ],
            );

            return $transaction;
        }, 3);
    }

    public function reverseFinancials(InventoryReturn|int $return, int $userId): ?AccountingTransaction
    {
        $returnId = $return instanceof InventoryReturn ? $return->getKey() : $return;

        return DB::transaction(function () use ($returnId, $userId): ?AccountingTransaction {
            $return = InventoryReturn::query()->lockForUpdate()->findOrFail($returnId);
            $original = AccountingTransaction::query()
                ->where('inventory_return_id', $return->getKey())
                ->where('source', 'return')
                ->lockForUpdate()
                ->first();
            $reversal = AccountingTransaction::query()
                ->where('inventory_return_id', $return->getKey())
                ->where('source', 'return_reversal')
                ->lockForUpdate()
                ->first();
            if ($reversal) {
                return $reversal;
            }
            if ($return->financial_status === 'voided') {
                return null;
            }
            $expectedCashSettlement = max(
                0,
                (int) $return->commercial_total - (int) $return->debt_offset
            );
            if (! $original && $return->financial_status === 'settled' && $expectedCashSettlement > 0) {
                $this->fail('Không tìm thấy bút toán hoàn tiền để hoàn tác phiếu trả hàng.');
            }

            if ($original) {
                AccountingAccount::query()->lockForUpdate()->findOrFail($original->account_id);
                $reversal = AccountingTransaction::query()->create([
                    'account_id' => $original->account_id,
                    'document_id' => $original->document_id,
                    'inventory_return_id' => $return->getKey(),
                    'reversal_of_accounting_transaction_id' => $original->getKey(),
                    'partner_id' => $original->partner_id,
                    'created_by' => $userId,
                    'direction' => $original->direction === 'receipt' ? 'payment' : 'receipt',
                    'source' => 'return_reversal',
                    'category' => 'Hoàn tác: '.$original->category,
                    'transaction_date' => today(),
                    'amount' => (int) $original->amount,
                    'reference' => $return->code.'-HUY',
                    'note' => 'Bút toán đối ứng khi hủy phiếu trả hàng.',
                ]);
            }

            $before = $return->financial_status;
            $return->update(['financial_status' => 'voided']);
            ActivityLogger::record(
                'inventory_return.financials_reversed',
                $return,
                ['financial_status' => $before],
                [
                    'financial_status' => 'voided',
                    'accounting_transaction_id' => $reversal?->getKey(),
                ],
            );

            return $reversal;
        }, 3);
    }

    public function refreshDocumentForReturn(InventoryReturn|int $return): void
    {
        $returnId = $return instanceof InventoryReturn ? $return->getKey() : $return;
        $return = InventoryReturn::query()->findOrFail($returnId);
        $document = InventoryDocument::query()->findOrFail($return->original_document_id);
        $accounting = app(AccountingService::class);
        if (config('inventory.accounting_enabled')) {
            $accounting->refreshDocumentPayment($document);

            return;
        }

        $document->update([
            'payment_status' => (int) $document->paid_amount >= $accounting->adjustedPayableTotal($document)
                ? 'paid'
                : 'unpaid',
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['accounting' => $message]);
    }
}
