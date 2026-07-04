<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingTransaction;
use App\Models\InventoryDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    public function syncDocument(InventoryDocument $document, int $userId): void
    {
        if (! config('inventory.accounting_enabled') || $document->type === 'quotation') return;

        $payableTotal = $this->payableTotal($document);
        AccountingTransaction::query()->where('document_id', $document->id)->where('source', 'document')->delete();
        if ($document->payment_method === 'paid') {
            if (AccountingTransaction::query()->where('document_id', $document->id)->where('source', 'debt')->exists()) {
                throw ValidationException::withMessages(['payment_method' => 'Phiếu đã phát sinh thu/chi công nợ nên không thể đổi sang Thanh toán ngay.']);
            }
            $account = $this->accountForChannel($document->payment_channel);
            AccountingTransaction::query()->create([
                'account_id' => $account->id,
                'document_id' => $document->id,
                'partner_id' => $document->partner_id,
                'created_by' => $userId,
                'direction' => $document->type === 'sale' ? 'receipt' : 'payment',
                'source' => 'document',
                'category' => $document->type === 'sale' ? 'Thu bán hàng' : 'Chi mua hàng',
                'transaction_date' => $document->document_date,
                'amount' => $payableTotal,
                'reference' => $document->code,
                'note' => 'Tự động ghi nhận từ chứng từ thanh toán ngay.',
            ]);
        } else {
            $settled = $this->businessPaidAmount($document);
            if ($settled > $payableTotal) {
                throw ValidationException::withMessages(['document' => 'Không thể giảm tổng phiếu thấp hơn số công nợ đã thanh toán.']);
            }
        }
        $this->syncShippingExpense($document, $userId);
        $this->refreshDocumentPayment($document);
    }

    public function settleDebt(InventoryDocument $document, array $data, int $userId): AccountingTransaction
    {
        return DB::transaction(function () use ($document, $data, $userId): AccountingTransaction {
            $document = InventoryDocument::query()->lockForUpdate()->findOrFail($document->id);
            if ($document->type === 'quotation' || $document->payment_method !== 'debt') {
                throw ValidationException::withMessages(['document' => 'Chứng từ này không phải công nợ.']);
            }
            $paid = $this->businessPaidAmount($document);
            $remaining = max(0, $this->payableTotal($document) - $paid);
            if ((int) $data['amount'] > $remaining) {
                throw ValidationException::withMessages(['amount' => 'Số tiền vượt quá công nợ còn lại '.number_format($remaining, 0, ',', '.').'đ.']);
            }
            $transaction = AccountingTransaction::query()->create([
                'account_id' => $data['account_id'], 'document_id' => $document->id, 'partner_id' => $document->partner_id,
                'created_by' => $userId, 'direction' => $document->type === 'sale' ? 'receipt' : 'payment', 'source' => 'debt',
                'category' => $document->type === 'sale' ? 'Thu công nợ khách hàng' : 'Chi công nợ nhà cung cấp',
                'transaction_date' => $data['transaction_date'], 'amount' => $data['amount'],
                'reference' => $data['reference'] ?: $document->code, 'note' => $data['note'] ?? null,
            ]);
            $this->refreshDocumentPayment($document);
            ActivityLogger::record('accounting.debt_settled', $transaction, null, $transaction->toArray());
            return $transaction;
        });
    }

    public function refreshDocumentPayment(InventoryDocument $document): void
    {
        $paid = $this->businessPaidAmount($document);
        $payableTotal = $this->payableTotal($document);
        $document->update([
            'paid_amount' => min($paid, $payableTotal),
            'payment_status' => $paid >= $payableTotal ? 'paid' : 'unpaid',
        ]);
    }

    private function payableTotal(InventoryDocument $document): int
    {
        $total = (int) $document->grand_total;
        if (! config('inventory.shipping_enabled')) {
            $total -= (int) $document->shipping_cost;
        }

        return max(0, $total);
    }

    private function businessPaidAmount(InventoryDocument $document): int
    {
        return (int) AccountingTransaction::query()
            ->where('document_id', $document->id)
            ->where('category', '!=', 'Chi phí vận chuyển')
            ->sum('amount');
    }

    private function syncShippingExpense(InventoryDocument $document, int $userId): void
    {
        if (! config('inventory.shipping_enabled')) {
            return;
        }
        $cost = (int) $document->shipments()->sum('cost');
        if ($cost <= 0) {
            return;
        }
        $account = $this->accountForChannel($document->payment_channel);
        AccountingTransaction::query()->create([
            'account_id' => $account->id,
            'document_id' => $document->id,
            'partner_id' => $document->partner_id,
            'created_by' => $userId,
            'direction' => 'payment',
            'source' => 'document',
            'category' => 'Chi phí vận chuyển',
            'transaction_date' => $document->document_date,
            'amount' => $cost,
            'reference' => $document->code,
            'note' => 'Tự động ghi nhận phí vận chuyển cửa hàng chịu.',
        ]);
    }

    private function accountForChannel(?string $channel): AccountingAccount
    {
        $type = $channel === 'bank' ? 'bank' : 'cash';
        return AccountingAccount::query()->where('type', $type)->where('active', true)->first()
            ?? AccountingAccount::query()->where('type', $type)->first()
            ?? AccountingAccount::query()->create([
                'name' => $type === 'bank' ? 'Tai khoan ngan hang' : 'Quy tien mat',
                'type' => $type,
                'opening_balance' => 0,
                'active' => true,
            ]);
    }
}
