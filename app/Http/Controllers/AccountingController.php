<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\AccountingTransaction;
use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use App\Models\Partner;
use App\Services\AccountingService;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function index(Request $request, AccountingService $accounting): View
    {
        $this->ensureEnabled();
        $from = $request->date('from')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $to = $request->date('to')?->toDateString() ?? today()->toDateString();
        $transactions = AccountingTransaction::query()->with(['account', 'partner', 'document', 'creator'])
            ->whereBetween('transaction_date', [$from, $to])
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
        $period = AccountingTransaction::query()->whereBetween('transaction_date', [$from, $to]);
        $debts = InventoryDocument::query()->with('partner')
            ->whereIn('type', ['sale', 'purchase'])
            ->completedFulfillment()
            ->where('payment_method', 'debt')
            ->orderByRaw('due_date IS NULL, due_date')
            ->get()
            ->map(function (InventoryDocument $document) use ($accounting): InventoryDocument {
                $document->setAttribute(
                    'grand_total',
                    $accounting->adjustedPayableTotal($document)
                );

                return $document;
            })
            ->filter(fn (InventoryDocument $document) => (int) $document->paid_amount < (int) $document->grand_total)
            ->values();
        $refundReturns = InventoryReturn::query()
            ->with(['partner', 'originalDocument'])
            ->where('status', InventoryReturn::STATUS_POSTED)
            ->where('financial_status', 'refund_due')
            ->where('refund_due', '>', 0)
            ->orderBy('return_date')
            ->orderBy('id')
            ->get();

        return view('accounting.index', [
            'accounts' => AccountingAccount::query()
                ->withSum(['transactions as receipts' => fn ($q) => $q->where('direction', 'receipt')], 'amount')
                ->withSum(['transactions as payments' => fn ($q) => $q->where('direction', 'payment')], 'amount')
                ->get(),
            'partners' => Partner::query()->orderBy('name')->get(),
            'transactions' => $transactions,
            'debts' => $debts,
            'refundReturns' => $refundReturns,
            'from' => $from,
            'to' => $to,
            'receiptTotal' => (clone $period)->where('direction', 'receipt')->sum('amount'),
            'paymentTotal' => (clone $period)->where('direction', 'payment')->sum('amount'),
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,bank'],
            'opening_balance' => ['required', 'integer', 'min:0'],
        ]);
        $account = AccountingAccount::query()->create($data + ['active' => true]);
        ActivityLogger::record('accounting.account_created', $account, null, $account->toArray());

        return back()->with('success', __('ui.accounting.account_created'));
    }

    public function updateAccount(Request $request, AccountingAccount $account): RedirectResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'opening_balance' => ['required', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        $before = $account->toArray();
        $account->update([
            'name' => $data['name'],
            'opening_balance' => $data['opening_balance'],
            'active' => $request->boolean('active'),
        ]);
        ActivityLogger::record('accounting.account_updated', $account, $before, $account->toArray());

        return back()->with('success', __('ui.accounting.account_updated'));
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'account_id' => ['required', 'exists:accounting_accounts,id'],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'direction' => ['required', 'in:receipt,payment'],
            'category' => ['required', 'string', 'max:100'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $transaction = AccountingTransaction::query()->create($data + [
            'created_by' => $request->user()->id,
            'source' => 'manual',
        ]);
        ActivityLogger::record('accounting.transaction_created', $transaction, null, $transaction->toArray());

        return back()->with('success', __('ui.accounting.transaction_created'));
    }

    public function settle(Request $request, InventoryDocument $document, AccountingService $accounting): RedirectResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'account_id' => ['required', 'exists:accounting_accounts,id'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $accounting->settleDebt($document, $data, (int) $request->user()->id);

        return back()->with('success', $document->type === 'sale' ? __('ui.accounting.debt_received') : __('ui.accounting.debt_paid'));
    }

    public function destroyTransaction(AccountingTransaction $transaction): RedirectResponse
    {
        $this->ensureEnabled();
        abort_unless($transaction->source === 'manual', 422, __('ui.accounting.manual_transaction_only'));
        $before = $transaction->toArray();
        $transaction->delete();
        ActivityLogger::record('accounting.transaction_deleted', $transaction, $before, null);

        return back()->with('success', __('ui.accounting.transaction_deleted'));
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('inventory.accounting_enabled'), 404);
    }
}
