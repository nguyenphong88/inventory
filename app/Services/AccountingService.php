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
        if (! config('inventory.accounting_enabled') || $document->type === 'quotation') {
            return;
        }

        $payableTotal = $this->payableTotal($document);
        AccountingTransaction::query()->where('document_id', $document->id)->where('source', 'document')->delete();
        if ($document->payment_method === 'paid') {
            if (AccountingTransaction::query()->where('document_id', $document->id)->where('source', 'debt')->exists()) {
                throw ValidationException::withMessages(['payment_method' => __('ui.accounting_service.cannot_switch_paid')]);
            }

            $account = $this->accountForChannel($document->payment_channel);
            AccountingTransaction::query()->create([
                'account_id' => $account->id,
                'document_id' => $document->id,
                'partner_id' => $document->partner_id,
                'created_by' => $userId,
                'direction' => $document->type === 'sale' ? 'receipt' : 'payment',
                'source' => 'document',
                'category' => $document->type === 'sale' ? __('ui.accounting_service.sale_revenue') : __('ui.accounting_service.purchase_cost'),
                'transaction_date' => $document->document_date,
                'amount' => $payableTotal,
                'reference' => $document->code,
                'note' => __('ui.accounting_service.auto_paid_note'),
            ]);
        } else {
            $settled = $this->businessPaidAmount($document);
            if ($settled > $payableTotal) {
                throw ValidationException::withMessages(['document' => __('ui.accounting_service.cannot_reduce_below_paid')]);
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
                throw ValidationException::withMessages(['document' => __('ui.accounting_service.not_debt_document')]);
            }

            $paid = $this->businessPaidAmount($document);
            $remaining = max(0, $this->payableTotal($document) - $paid);
            if ((int) $data['amount'] > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => __('ui.accounting_service.amount_exceeds_remaining', [
                        'amount' => number_format($remaining, 0, ',', '.').config('inventory.currency_suffix', __('ui.common.currency_suffix')),
                    ]),
                ]);
            }

            $transaction = AccountingTransaction::query()->create([
                'account_id' => $data['account_id'],
                'document_id' => $document->id,
                'partner_id' => $document->partner_id,
                'created_by' => $userId,
                'direction' => $document->type === 'sale' ? 'receipt' : 'payment',
                'source' => 'debt',
                'category' => $document->type === 'sale' ? __('ui.accounting_service.customer_debt_receipt') : __('ui.accounting_service.supplier_debt_payment'),
                'transaction_date' => $data['transaction_date'],
                'amount' => $data['amount'],
                'reference' => $data['reference'] ?: $document->code,
                'note' => $data['note'] ?? null,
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
            ->where('category', '!=', __('ui.accounting_service.shipping_expense'))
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
            'category' => __('ui.accounting_service.shipping_expense'),
            'transaction_date' => $document->document_date,
            'amount' => $cost,
            'reference' => $document->code,
            'note' => __('ui.accounting_service.shipping_expense_note'),
        ]);
    }

    private function accountForChannel(?string $channel): AccountingAccount
    {
        $type = $channel === 'bank' ? 'bank' : 'cash';

        return AccountingAccount::query()->where('type', $type)->where('active', true)->first()
            ?? AccountingAccount::query()->where('type', $type)->first()
            ?? AccountingAccount::query()->create([
                'name' => $type === 'bank' ? __('ui.accounting_service.bank_account') : __('ui.accounting_service.cash_account'),
                'type' => $type,
                'opening_balance' => 0,
                'active' => true,
            ]);
    }
}

