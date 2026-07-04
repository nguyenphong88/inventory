<?php

use App\Models\Partner;
use App\Models\User;
use App\Services\BusinessLookupService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Http::fake(['api.vietqr.io/*' => Http::response(['code' => '00', 'data' => [
    'taxCode' => '0101243150', 'name' => 'CÃ”NG TY KIá»‚M THá»¬ TRA Cá»¨U', 'address' => 'HÃ  Ná»™i',
    'representativeName' => 'Nguyá»…n VÄƒn A', 'status' => 'Äang hoáº¡t Ä‘á»™ng', 'taxAuthority' => 'Cá»¥c Thuáº¿ HÃ  Ná»™i',
]], 200)]);
$lookup = app(BusinessLookupService::class)->lookup('0101243150');
if (empty($lookup['name']) || empty($lookup['tax_code'])) throw new RuntimeException('Business lookup did not return name/tax code.');

DB::beginTransaction();
try {
    config(['inventory.accounting_enabled' => true, 'inventory.vat_enabled' => true]);
    $admin = User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail();
    Auth::login($admin);
    view()->share('errors', new ViewErrorBag());
    $partner = Partner::query()->create([
        'role' => 'both', 'type' => 'company', 'name' => $lookup['name'], 'phone' => '0900000002',
        'address' => $lookup['address'] ?: 'Äá»‹a chá»‰ tra cá»©u', 'tax_code' => 'QA'.uniqid(), 'representative' => $lookup['representative'] ?: 'ChÆ°a xÃ¡c Ä‘á»‹nh',
        'invoice_email' => 'invoice@example.com', 'tax_status' => $lookup['tax_status'], 'tax_authority' => $lookup['tax_authority'],
        'tax_lookup_source' => $lookup['source'], 'tax_lookup_at' => now(),
    ]);
    if (! $partner->tax_lookup_at || ! $partner->invoice_email) throw new RuntimeException('Partner tax metadata was not stored.');
    $request = Request::create('/accounting/tax-reports', 'GET', ['from' => today()->startOfYear()->toDateString(), 'to' => today()->toDateString()]);
    $view = app(App\Http\Controllers\TaxReportController::class)->index($request)->render();
    foreach (['BÃ¡o cÃ¡o thuáº¿ VAT ná»™i bá»™', 'VAT Ä‘áº§u ra', 'VAT Ä‘áº§u vÃ o', 'Tá»•ng há»£p theo má»©c VAT', 'Chá»©ng tá»« Ä‘á»‘i chiáº¿u'] as $text) {
        if (! str_contains($view, $text)) throw new RuntimeException('Tax report UI missing: '.$text);
    }
    foreach (['tax-reports.index', 'tax-reports.export'] as $name) {
        $route = app('router')->getRoutes()->getByName($name);
        if (! $route || ! in_array('role:admin', $route->gatherMiddleware(), true)) throw new RuntimeException('Tax report route is not admin-only: '.$name);
    }
    echo 'Tax lookup/report verification passed for '.$lookup['name'].".\n";
} finally {
    DB::rollBack();
}

