<?php

use App\Models\InventoryDocument;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\VietnameseNumber;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::beginTransaction();
try {
    $admin = User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail();
    Auth::login($admin);
    view()->share('errors', new ViewErrorBag());
    $unit = Unit::query()->firstOrFail();
    $product = Product::query()->create(['name'=>'Quotation verify '.uniqid(),'sku'=>'QUOTE-'.uniqid(),'unit_id'=>$unit->id]);
    $customer = Partner::query()->create(['role'=>'customer','type'=>'individual','name'=>'Quotation customer','phone'=>'0900000000','address'=>'Test']);
    $beforeStock = $product->stock_quantity;
    $beforeSerials = $product->serialNumbers()->count();
    $quote = app(InventoryService::class)->createDocument([
        'type'=>'quotation','partner_id'=>$customer->id,'warehouse_id'=>Warehouse::defaultId(),
        'document_date'=>today()->toDateString(),'payment_method'=>'paid','payment_status'=>'paid',
        'valid_until'=>today()->addDays(10)->toDateString(),'note'=>'Test quotation','items'=>[([
            'product_id'=>$product->id,'quantity'=>50,'serials'=>'','unit_price'=>1000000,'condition'=>'new',
        ])],
    ], $admin->id);
    if (!str_starts_with($quote->code,'BG')) throw new RuntimeException('Quotation code prefix is invalid.');
    if ($product->fresh()->stock_quantity !== $beforeStock || $product->serialNumbers()->count() !== $beforeSerials) throw new RuntimeException('Quotation changed stock or serials.');
    if (App\Models\StockMovement::query()->where('document_id',$quote->id)->exists()) throw new RuntimeException('Quotation created stock movements.');
    if ($quote->valid_until?->toDateString() !== today()->addDays(10)->toDateString()) throw new RuntimeException('Quotation validity is invalid.');

    $controller = app(App\Http\Controllers\DocumentController::class);
    $form = $controller->create('quotation')->render();
    foreach (['Sá»‘ ngÃ y bÃ¡o giÃ¡ cÃ³ hiá»‡u lá»±c','validity_days','isQuotation'] as $expected) if (!str_contains($form,$expected)) throw new RuntimeException('Quotation form missing: '.$expected);
    $print = $controller->print('quotation',$quote,app(VietnameseNumber::class))->render();
    foreach (['BÃO GIÃ','Hiá»‡u lá»±c Ä‘áº¿n',$quote->code] as $expected) if (!str_contains($print,$expected)) throw new RuntimeException('Quotation print missing: '.$expected);

    foreach (['files.index','files.store','files.background','files.background.clear','files.destroy'] as $name) {
        $route = app('router')->getRoutes()->getByName($name);
        if (!$route || !in_array('role:admin',$route->gatherMiddleware(),true)) throw new RuntimeException('File route is not admin-only: '.$name);
    }
    $fileView = view('files.index',['files'=>new LengthAwarePaginator([],0,30),'loginBackground'=>null])->render();
    if (!str_contains($fileView,'Quáº£n lÃ½ file upload') || !str_contains($fileView,'Upload file')) throw new RuntimeException('File manager UI missing.');

    $uploadRequest = Request::create('/system/files', 'POST');
    $uploadRequest->files->set('files', [UploadedFile::fake()->create('qa-background.png', 20, 'image/png')]);
    $uploadRequest->setUserResolver(fn () => $admin);
    app(App\Http\Controllers\FileManagerController::class)->store($uploadRequest);
    $managed = App\Models\ManagedFile::query()->where('original_name', 'qa-background.png')->latest('id')->firstOrFail();
    if (!is_file(public_path($managed->path))) throw new RuntimeException('Uploaded file was not stored.');
    app(App\Http\Controllers\FileManagerController::class)->background($managed);
    if (DB::table('settings')->where('key','login_background')->value('value') !== $managed->path) throw new RuntimeException('Login background was not selected.');
    app(App\Http\Controllers\FileManagerController::class)->clearBackground();
    app(App\Http\Controllers\FileManagerController::class)->destroy($managed);
    if (is_file(public_path($managed->path))) throw new RuntimeException('Managed file was not deleted from disk.');

    app(InventoryService::class)->deleteDocument($quote);
    if (InventoryDocument::query()->whereKey($quote->id)->exists()) throw new RuntimeException('Quotation was not deleted.');
    if ($product->fresh()->stock_quantity !== $beforeStock) throw new RuntimeException('Deleting quotation changed stock.');
    echo "Quotation/file verification passed: no stock dependency, validity/print and admin file routes are correct.\n";
} finally {
    DB::rollBack();
}

