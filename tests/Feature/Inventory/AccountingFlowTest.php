<?php

namespace Tests\Feature\Inventory;

use App\Models\AccountingAccount;
use App\Models\AccountingTransaction;
use App\Models\InventoryDocument;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountingFlowTest extends TestCase
{
    use DatabaseTransactions;

    private int $userId;
    private int $partnerId;
    private AccountingAccount $cashAccount;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('inventory.accounting_enabled', true);
        Config::set('inventory.shipping_enabled', false);

        $now = now();
        $this->userId = DB::table('users')->insertGetId([
            'name' => 'Accounting Flow User',
            'email' => 'accounting-flow-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->partnerId = DB::table('partners')->insertGetId([
            'role' => 'both',
            'type' => 'individual',
            'name' => 'Accounting Flow Partner',
            'phone' => '0900000000',
            'address' => 'Test address',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->cashAccount = AccountingAccount::query()->create([
            'name' => 'Accounting Flow Cash '.uniqid(),
            'type' => 'cash',
            'opening_balance' => 0,
            'active' => true,
        ]);
    }

    public function test_paid_sale_creates_receipt_and_paid_purchase_creates_payment(): void
    {
        $sale = $this->document('sale', 'paid', 250000);
        $purchase = $this->document('purchase', 'paid', 180000);

        $this->service()->syncDocument($sale, $this->userId);
        $this->service()->syncDocument($purchase, $this->userId);

        $this->assertDocumentTransaction($sale, 'receipt', 250000);
        $this->assertDocumentTransaction($purchase, 'payment', 180000);
        $this->assertSame(250000, $sale->fresh()->paid_amount);
        $this->assertSame(180000, $purchase->fresh()->paid_amount);
        $this->assertSame('paid', $sale->fresh()->payment_status);
        $this->assertSame('paid', $purchase->fresh()->payment_status);
    }

    public function test_quotation_never_creates_accounting_transaction(): void
    {
        $quotation = $this->document('quotation', 'paid', 90000);

        $this->service()->syncDocument($quotation, $this->userId);

        $this->assertDatabaseMissing('accounting_transactions', ['document_id' => $quotation->id]);
        $this->assertSame(0, $quotation->fresh()->paid_amount);
    }

    public function test_partial_and_full_debt_settlement_update_paid_amount_and_status(): void
    {
        $document = $this->document('sale', 'debt', 300000);

        $first = $this->service()->settleDebt($document, $this->settlement(120000), $this->userId);

        $this->assertSame('receipt', $first->direction);
        $this->assertSame('debt', $first->source);
        $this->assertSame(120000, $document->fresh()->paid_amount);
        $this->assertSame('unpaid', $document->fresh()->payment_status);

        $second = $this->service()->settleDebt($document, $this->settlement(180000), $this->userId);

        $this->assertSame(180000, $second->amount);
        $this->assertSame(300000, $document->fresh()->paid_amount);
        $this->assertSame('paid', $document->fresh()->payment_status);
        $this->assertSame(2, AccountingTransaction::query()->where('document_id', $document->id)->where('source', 'debt')->count());
    }

    public function test_settlement_above_remaining_is_rejected_and_rolled_back(): void
    {
        $document = $this->document('purchase', 'debt', 200000);
        $this->service()->settleDebt($document, $this->settlement(75000), $this->userId);
        $beforeCount = AccountingTransaction::query()->where('document_id', $document->id)->count();

        try {
            $this->service()->settleDebt($document, $this->settlement(125001), $this->userId);
            $this->fail('Settlement above the remaining debt should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $this->assertSame($beforeCount, AccountingTransaction::query()->where('document_id', $document->id)->count());
        $this->assertSame(75000, $document->fresh()->paid_amount);
        $this->assertSame('unpaid', $document->fresh()->payment_status);
    }

    public function test_settlement_is_rejected_for_non_debt_document(): void
    {
        $document = $this->document('sale', 'paid', 100000);

        try {
            $this->service()->settleDebt($document, $this->settlement(50000), $this->userId);
            $this->fail('A paid document must not accept debt settlement.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document', $exception->errors());
        }

        $this->assertDatabaseMissing('accounting_transactions', ['document_id' => $document->id]);
        $this->assertSame(0, $document->fresh()->paid_amount);
    }

    public function test_shipping_expense_is_recorded_but_excluded_from_paid_amount(): void
    {
        Config::set('inventory.shipping_enabled', true);
        $document = $this->document('sale', 'debt', 150000, 20000);
        DB::table('shipments')->insert([
            'document_id' => $document->id,
            'stage' => 'outgoing',
            'direction' => 'outgoing',
            'method_name' => 'Test carrier',
            'cost' => 15000,
            'charge_amount' => 20000,
            'payer' => 'store',
            'status' => 'pending',
            'show_on_print' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->service()->syncDocument($document, $this->userId);

        $shipping = AccountingTransaction::query()->where('document_id', $document->id)->firstOrFail();
        $this->assertSame('payment', $shipping->direction);
        $this->assertSame('document', $shipping->source);
        $this->assertSame(__('ui.accounting_service.shipping_expense'), $shipping->category);
        $this->assertSame(15000, $shipping->amount);
        $this->assertSame(0, $document->fresh()->paid_amount);
        $this->assertSame('unpaid', $document->fresh()->payment_status);
    }

    public function test_repeated_document_sync_replaces_transactions_without_duplicates(): void
    {
        Config::set('inventory.shipping_enabled', true);
        $document = $this->document('sale', 'paid', 220000, 20000);
        DB::table('shipments')->insert([
            'document_id' => $document->id,
            'stage' => 'outgoing',
            'direction' => 'outgoing',
            'method_name' => 'Test carrier',
            'cost' => 12000,
            'charge_amount' => 20000,
            'payer' => 'store',
            'status' => 'pending',
            'show_on_print' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->service()->syncDocument($document, $this->userId);
        $this->service()->syncDocument($document->fresh(), $this->userId);

        $transactions = AccountingTransaction::query()->where('document_id', $document->id)->get();
        $this->assertCount(2, $transactions);
        $this->assertSame(1, $transactions->where('category', __('ui.accounting_service.shipping_expense'))->count());
        $this->assertSame(1, $transactions->where('category', __('ui.accounting_service.sale_revenue'))->count());
        $this->assertSame(232000, $transactions->sum('amount'));
        $this->assertSame(220000, $document->fresh()->paid_amount);
    }

    private function document(string $type, string $paymentMethod, int $grandTotal, int $shippingCost = 0): InventoryDocument
    {
        return InventoryDocument::query()->create([
            'partner_id' => $this->partnerId,
            'created_by' => $this->userId,
            'type' => $type,
            'code' => 'ACC-'.strtoupper(uniqid()),
            'document_date' => now()->toDateString(),
            'payment_method' => $paymentMethod,
            'payment_channel' => 'cash',
            'payment_status' => $paymentMethod === 'paid' ? 'paid' : 'unpaid',
            'shipping_cost' => $shippingCost,
            'subtotal' => max(0, $grandTotal - $shippingCost),
            'tax_total' => 0,
            'grand_total' => $grandTotal,
            'paid_amount' => 0,
        ]);
    }

    private function settlement(int $amount): array
    {
        return [
            'account_id' => $this->cashAccount->id,
            'transaction_date' => now()->toDateString(),
            'amount' => $amount,
            'reference' => null,
            'note' => null,
        ];
    }

    private function assertDocumentTransaction(InventoryDocument $document, string $direction, int $amount): void
    {
        $this->assertDatabaseHas('accounting_transactions', [
            'document_id' => $document->id,
            'partner_id' => $this->partnerId,
            'created_by' => $this->userId,
            'direction' => $direction,
            'source' => 'document',
            'amount' => $amount,
            'reference' => $document->code,
        ]);
    }

    private function service(): AccountingService
    {
        return app(AccountingService::class);
    }
}
