<?php

namespace Tests\Feature\Inventory;

use App\Models\AccountingAccount;
use App\Models\AccountingTransaction;
use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\CustomerReturnService;
use App\Services\ReturnAccountingService;
use App\Services\SupplierReturnService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReturnAccountingServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('inventory.accounting_enabled', true);
        Config::set('inventory.shipping_enabled', false);
    }

    public function test_partial_customer_debt_is_offset_without_creating_cash(): void
    {
        $fixture = $this->fixture('customer_return', 30000, 1);

        $return = $this->service()->recordCommercialCredit($fixture['return'], $fixture['user']->id);

        $this->assertSame(50000, $return->commercial_total);
        $this->assertSame(50000, $return->debt_offset);
        $this->assertSame(0, $return->refund_due);
        $this->assertSame('settled', $return->financial_status);
        $this->assertDatabaseCount('accounting_transactions', 1);

        $return->update(['status' => InventoryReturn::STATUS_POSTED]);
        app(AccountingService::class)->refreshDocumentPayment($fixture['document']->fresh());
        $this->assertSame(50000, app(AccountingService::class)->adjustedPayableTotal($fixture['document']->fresh()));
        $this->assertSame(30000, $fixture['document']->fresh()->paid_amount);
        $this->assertSame('unpaid', $fixture['document']->fresh()->payment_status);
    }

    public function test_fully_paid_customer_return_creates_payment_only_when_refund_is_settled(): void
    {
        $fixture = $this->fixture('customer_return', 100000, 1);
        $return = $this->service()->recordCommercialCredit($fixture['return'], $fixture['user']->id);
        $return->update(['status' => InventoryReturn::STATUS_POSTED]);

        $this->assertSame(0, $return->debt_offset);
        $this->assertSame(50000, $return->refund_due);
        $this->assertSame('refund_due', $return->financial_status);
        $this->assertSame(1, AccountingTransaction::query()->count());

        $settlement = [
            'transaction_date' => '2026-07-26',
            'expected_refund_due' => 50000,
            'reference' => 'REF-CUSTOMER-001',
            'note' => 'Khách đã nhận tiền mặt',
        ];
        $transaction = $this->service()->settleRefund(
            $return,
            $fixture['account'],
            $fixture['user']->id,
            $settlement,
        );
        $sameTransaction = $this->service()->settleRefund(
            $return->fresh(),
            $fixture['account'],
            $fixture['user']->id,
            $settlement,
        );

        $this->assertSame($transaction->id, $sameTransaction->id);
        $this->assertSame('payment', $transaction->direction);
        $this->assertSame('return', $transaction->source);
        $this->assertSame(50000, $transaction->amount);
        $this->assertSame('2026-07-26', $transaction->transaction_date->toDateString());
        $this->assertSame('REF-CUSTOMER-001', $transaction->reference);
        $this->assertSame('Khách đã nhận tiền mặt', $transaction->note);
        $this->assertSame('settled', $return->fresh()->financial_status);
        $this->assertSame(0, $return->fresh()->refund_due);
        $this->assertSame(50000, $fixture['document']->fresh()->paid_amount);
        $this->assertSame('paid', $fixture['document']->fresh()->payment_status);
    }

    public function test_supplier_refund_is_receipt_and_void_creates_opposite_reversal(): void
    {
        $fixture = $this->fixture('supplier_return', 100000, 1);
        $return = $this->service()->recordCommercialCredit($fixture['return'], $fixture['user']->id);
        $return->update(['status' => InventoryReturn::STATUS_POSTED]);
        $refund = $this->service()->settleRefund($return, $fixture['account'], $fixture['user']->id);

        $reversal = $this->service()->reverseFinancials($return->fresh(), $fixture['user']->id);
        $sameReversal = $this->service()->reverseFinancials($return->fresh(), $fixture['user']->id);

        $this->assertSame('receipt', $refund->direction);
        $this->assertSame('payment', $reversal?->direction);
        $this->assertSame('return_reversal', $reversal?->source);
        $this->assertSame($refund->id, $reversal?->reversal_of_accounting_transaction_id);
        $this->assertSame($reversal?->id, $sameReversal?->id);
        $this->assertSame('voided', $return->fresh()->financial_status);

        $return->update(['status' => InventoryReturn::STATUS_VOIDED]);
        app(AccountingService::class)->refreshDocumentPayment($fixture['document']->fresh());
        $this->assertSame(100000, $fixture['document']->fresh()->paid_amount);
        $this->assertSame(100000, app(AccountingService::class)->adjustedPayableTotal($fixture['document']->fresh()));
    }

    public function test_return_item_freezes_net_tax_and_gross_amounts(): void
    {
        $fixture = $this->fixture('customer_return', 0, 2);

        $return = $this->service()->recordCommercialCredit($fixture['return'], $fixture['user']->id);
        $item = $return->items->first();

        $this->assertSame(90000, $item->net_amount);
        $this->assertSame(10000, $item->tax_amount);
        $this->assertSame(100000, $item->gross_amount);
        $this->assertSame(100000, $return->commercial_total);
    }

    public function test_customer_return_post_integrates_commercial_credit_and_document_debt(): void
    {
        $fixture = $this->fixture('customer_return', 30000, 1);

        $posted = app(CustomerReturnService::class)->post(
            $fixture['return'],
            $fixture['user']->id,
        );

        $this->assertSame(InventoryReturn::STATUS_POSTED, $posted->status);
        $this->assertSame(50000, $posted->commercial_total);
        $this->assertSame(50000, $posted->debt_offset);
        $this->assertSame(0, $posted->refund_due);
        $this->assertSame(50000, app(AccountingService::class)->adjustedPayableTotal($fixture['document']->fresh()));
        $this->assertSame('unpaid', $fixture['document']->fresh()->payment_status);
    }

    public function test_supplier_return_void_integrates_cash_reversal_and_restores_document_total(): void
    {
        $fixture = $this->fixture('supplier_return', 100000, 1);
        $posted = app(SupplierReturnService::class)->post(
            $fixture['return'],
            $fixture['user']->id,
        );
        $refund = $this->service()->settleRefund(
            $posted,
            $fixture['account'],
            $fixture['user']->id,
        );

        $voided = app(SupplierReturnService::class)->void(
            $posted->fresh(),
            $fixture['user']->id,
            'Nhà cung cấp không chấp nhận phiếu trả',
        );

        $this->assertSame(InventoryReturn::STATUS_VOIDED, $voided->status);
        $this->assertSame('voided', $voided->financial_status);
        $this->assertDatabaseHas('accounting_transactions', [
            'inventory_return_id' => $voided->id,
            'source' => 'return_reversal',
            'direction' => 'payment',
            'reversal_of_accounting_transaction_id' => $refund->id,
            'amount' => 50000,
        ]);
        $this->assertSame(100000, app(AccountingService::class)->adjustedPayableTotal($fixture['document']->fresh()));
        $this->assertSame(100000, $fixture['document']->fresh()->paid_amount);
    }

    public function test_post_preserves_existing_paid_amount_when_accounting_module_is_disabled(): void
    {
        Config::set('inventory.accounting_enabled', false);
        $fixture = $this->fixture('customer_return', 100000, 1);

        $posted = app(CustomerReturnService::class)->post(
            $fixture['return'],
            $fixture['user']->id,
        );

        $this->assertSame('refund_due', $posted->financial_status);
        $this->assertSame(50000, $posted->refund_due);
        $this->assertSame(100000, $fixture['document']->fresh()->paid_amount);
        $this->assertSame('paid', $fixture['document']->fresh()->payment_status);
    }

    public function test_refund_endpoint_requires_accounting_permission_and_displays_supplier_settlement(): void
    {
        $fixture = $this->fixture('supplier_return', 100000, 1);
        $posted = app(SupplierReturnService::class)->post(
            $fixture['return'],
            $fixture['user']->id,
        );

        $this->actingAs($fixture['user'])
            ->get(route('inventory-returns.show', $posted))
            ->assertOk()
            ->assertSee(__('ui.inventory_returns.supplier_refund_pending'))
            ->assertSee(__('ui.inventory_returns.record_supplier_refund'));
        $this->actingAs($fixture['user'])
            ->get(route('accounting.index'))
            ->assertOk()
            ->assertSee($posted->code)
            ->assertSee(__('ui.inventory_returns.supplier_refund_pending'));

        $employee = User::query()->create([
            'name' => 'Return Refund Employee',
            'email' => 'return-refund-employee-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role' => 'employee',
            'active' => true,
        ]);
        $payload = [
            'account_id' => $fixture['account']->id,
            'transaction_date' => '2026-07-27',
            'expected_refund_due' => 50000,
            'reference' => 'NCC-HOAN-001',
            'note' => 'Nhà cung cấp chuyển khoản hoàn tiền',
        ];
        $this->actingAs($employee)
            ->post(route('inventory-returns.settle-refund', $posted), $payload)
            ->assertForbidden();

        $this->actingAs($fixture['user'])
            ->post(route('inventory-returns.settle-refund', $posted), $payload)
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('accounting_transactions', [
            'inventory_return_id' => $posted->id,
            'account_id' => $fixture['account']->id,
            'direction' => 'receipt',
            'source' => 'return',
            'transaction_date' => '2026-07-27',
            'amount' => 50000,
            'reference' => 'NCC-HOAN-001',
            'note' => 'Nhà cung cấp chuyển khoản hoàn tiền',
            'created_by' => $fixture['user']->id,
        ]);
        $this->actingAs($fixture['user'])
            ->get(route('inventory-returns.show', $posted))
            ->assertOk()
            ->assertSee(__('ui.inventory_returns.supplier_refund_received'))
            ->assertSee('NCC-HOAN-001')
            ->assertSee('Nhà cung cấp chuyển khoản hoàn tiền');
    }

    public function test_refund_settlement_rejects_stale_expected_amount_without_cash_entry(): void
    {
        $fixture = $this->fixture('supplier_return', 100000, 1);
        $return = $this->service()->recordCommercialCredit($fixture['return'], $fixture['user']->id);
        $return->update(['status' => InventoryReturn::STATUS_POSTED]);

        try {
            $this->service()->settleRefund(
                $return,
                $fixture['account'],
                $fixture['user']->id,
                [
                    'transaction_date' => today()->toDateString(),
                    'expected_refund_due' => 49999,
                    'reference' => $return->code,
                ],
            );
            $this->fail('Khoản hoàn tiền cũ vẫn được ghi nhận.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('accounting', $exception->errors());
        }

        $this->assertDatabaseMissing('accounting_transactions', [
            'inventory_return_id' => $return->id,
            'source' => 'return',
        ]);
        $this->assertSame(50000, $return->fresh()->refund_due);
    }

    private function fixture(string $returnType, int $paidAmount, int $returnQuantity): array
    {
        $now = now();
        $suffix = uniqid();
        $documentType = $returnType === InventoryReturn::TYPE_CUSTOMER ? 'sale' : 'purchase';
        $partnerRole = $documentType === 'sale' ? 'customer' : 'supplier';
        $user = User::query()->create([
            'name' => 'Return Accounting User',
            'email' => "return-accounting-$suffix@example.test",
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'active' => true,
        ]);
        $this->actingAs($user);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => "Return Accounting Warehouse $suffix",
            'is_default' => false,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $unitId = DB::table('units')->insertGetId([
            'name' => "Return Accounting Unit $suffix",
            'serial_factor' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $productId = DB::table('products')->insertGetId([
            'unit_id' => $unitId,
            'name' => "Return Accounting Product $suffix",
            'sku' => "RETURN-ACCOUNTING-$suffix",
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $partnerId = DB::table('partners')->insertGetId([
            'role' => $partnerRole,
            'type' => 'individual',
            'name' => "Return Accounting Partner $suffix",
            'phone' => '0900000011',
            'address' => 'Địa chỉ kiểm thử',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $document = InventoryDocument::query()->create([
            'partner_id' => $partnerId,
            'created_by' => $user->id,
            'warehouse_id' => $warehouseId,
            'type' => $documentType,
            'code' => "RETURN-ACCOUNTING-SOURCE-$suffix",
            'document_date' => $now->toDateString(),
            'payment_method' => $paidAmount >= 100000 ? 'paid' : 'debt',
            'payment_channel' => $paidAmount > 0 ? 'cash' : null,
            'payment_status' => $paidAmount >= 100000 ? 'paid' : 'unpaid',
            'subtotal' => 90000,
            'tax_total' => 10000,
            'grand_total' => 100000,
            'paid_amount' => $paidAmount,
        ]);
        $itemId = DB::table('document_items')->insertGetId([
            'document_id' => $document->id,
            'product_id' => $productId,
            'quantity' => 2,
            'gross_unit_price' => 50000,
            'net_unit_price' => 45000,
            'vat_rate' => 11.11,
            'tax_amount' => 10000,
            'line_total' => 100000,
            'condition' => 'new',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $return = InventoryReturn::query()->create([
            'type' => $returnType,
            'status' => InventoryReturn::STATUS_DRAFT,
            'code' => "RETURN-ACCOUNTING-$suffix",
            'original_document_id' => $document->id,
            'partner_id' => $partnerId,
            'warehouse_id' => $warehouseId,
            'created_by' => $user->id,
            'return_date' => $now->toDateString(),
            'reason' => 'Kiểm thử kế toán trả hàng',
        ]);
        $return->items()->create([
            'original_document_item_id' => $itemId,
            'product_id' => $productId,
            'quantity' => $returnQuantity,
            'disposition' => $returnType === InventoryReturn::TYPE_CUSTOMER ? 'restock' : 'returned_supplier',
            'unit_amount' => 50000,
        ]);
        DB::table('inventory_return_quantity_claims')->insert([
            'original_document_item_id' => $itemId,
            'claimed_quantity' => $returnQuantity,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if ($documentType === 'purchase') {
            DB::table('stock_movements')->insert([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'document_id' => $document->id,
                'user_id' => $user->id,
                'type' => 'purchase',
                'condition' => 'new',
                'quantity_delta' => 2,
                'unit_cost' => 45000,
                'reference' => $document->code,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('stock_movements')->insert([
                [
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseId,
                    'document_id' => null,
                    'user_id' => $user->id,
                    'type' => 'opening',
                    'condition' => 'new',
                    'quantity_delta' => 2,
                    'unit_cost' => 45000,
                    'reference' => "OPENING-$suffix",
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseId,
                    'document_id' => $document->id,
                    'user_id' => $user->id,
                    'type' => 'sale',
                    'condition' => 'new',
                    'quantity_delta' => -2,
                    'unit_cost' => 45000,
                    'reference' => $document->code,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
        $account = AccountingAccount::query()->create([
            'name' => "Return Accounting Cash $suffix",
            'type' => 'cash',
            'opening_balance' => 0,
            'active' => true,
        ]);
        if ($paidAmount > 0) {
            AccountingTransaction::query()->create([
                'account_id' => $account->id,
                'document_id' => $document->id,
                'partner_id' => $partnerId,
                'created_by' => $user->id,
                'direction' => $documentType === 'sale' ? 'receipt' : 'payment',
                'source' => $paidAmount >= 100000 ? 'document' : 'debt',
                'category' => $documentType === 'sale' ? 'Thu bán hàng' : 'Chi mua hàng',
                'transaction_date' => $now->toDateString(),
                'amount' => $paidAmount,
                'reference' => $document->code,
            ]);
        }

        return compact('user', 'document', 'return', 'account');
    }

    private function service(): ReturnAccountingService
    {
        return app(ReturnAccountingService::class);
    }
}
