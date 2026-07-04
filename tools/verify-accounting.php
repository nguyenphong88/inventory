<?php

use App\Models\AccountingAccount;
use App\Models\AccountingTransaction;
use App\Models\InventoryDocument;
use App\Models\Partner;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::beginTransaction();
try {
    config(['inventory.accounting_enabled' => true]);
    $admin = User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail();
    Auth::login($admin);
    view()->share('errors', new ViewErrorBag());
    $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();
    $partner = Partner::query()->create(['role' => 'both', 'type' => 'individual', 'name' => 'Accounting QA '.uniqid(), 'phone' => '0900000001', 'address' => 'QA']);
    $cash = AccountingAccount::query()->where('type', 'cash')->firstOrFail();
    $bank = AccountingAccount::query()->where('type', 'bank')->firstOrFail();
    $service = app(AccountingService::class);

    $sale = InventoryDocument::query()->create([
        'partner_id' => $partner->id, 'created_by' => $admin->id, 'warehouse_id' => $warehouse->id,
        'type' => 'sale', 'code' => 'QA-SALE-'.uniqid(), 'document_date' => today(), 'payment_method' => 'paid',
        'payment_channel' => 'cash', 'payment_status' => 'paid', 'grand_total' => 1500000,
    ]);
    $service->syncDocument($sale, $admin->id);
    $saleEntry = AccountingTransaction::query()->where('document_id', $sale->id)->firstOrFail();
    if ($saleEntry->direction !== 'receipt' || $saleEntry->account_id !== $cash->id || $sale->fresh()->paid_amount !== 1500000) {
        throw new RuntimeException('Immediate sale was not posted to cash correctly.');
    }

    $purchase = InventoryDocument::query()->create([
        'partner_id' => $partner->id, 'created_by' => $admin->id, 'warehouse_id' => $warehouse->id,
        'type' => 'purchase', 'code' => 'QA-PURCHASE-'.uniqid(), 'document_date' => today(), 'payment_method' => 'debt',
        'payment_status' => 'unpaid', 'due_date' => today()->addDays(30), 'grand_total' => 2000000,
    ]);
    $service->syncDocument($purchase, $admin->id);
    if (AccountingTransaction::query()->where('document_id', $purchase->id)->exists()) throw new RuntimeException('Debt was posted before payment.');
    $service->settleDebt($purchase, ['account_id' => $bank->id, 'transaction_date' => today()->toDateString(), 'amount' => 750000, 'reference' => null, 'note' => 'QA partial'], $admin->id);
    $purchase->refresh();
    if ($purchase->paid_amount !== 750000 || $purchase->payment_status !== 'unpaid') throw new RuntimeException('Partial debt payment is invalid.');
    $service->settleDebt($purchase, ['account_id' => $bank->id, 'transaction_date' => today()->toDateString(), 'amount' => 1250000, 'reference' => null, 'note' => 'QA final'], $admin->id);
    $purchase->refresh();
    if ($purchase->paid_amount !== 2000000 || $purchase->payment_status !== 'paid') throw new RuntimeException('Full debt settlement is invalid.');

    foreach (['accounting.index','accounting.accounts.store','accounting.accounts.update','accounting.transactions.store','accounting.transactions.destroy','accounting.debts.settle'] as $name) {
        $route = app('router')->getRoutes()->getByName($name);
        if (! $route || ! in_array('role:admin', $route->gatherMiddleware(), true)) throw new RuntimeException('Accounting route is not admin-only: '.$name);
    }
    $view = app(App\Http\Controllers\AccountingController::class)->index(request())->render();
    foreach (['Káº¿ toÃ¡n ná»™i bá»™', 'TÃ i khoáº£n quá»¹', 'Ghi thu / chi', 'CÃ´ng ná»£ cáº§n xá»­ lÃ½', 'Sá»• thu chi'] as $text) {
        if (! str_contains($view, $text)) throw new RuntimeException('Accounting UI missing: '.$text);
    }

    echo "Accounting verification passed: cash/bank, immediate payment, partial debt and admin permissions are correct.\n";
} finally {
    DB::rollBack();
}

