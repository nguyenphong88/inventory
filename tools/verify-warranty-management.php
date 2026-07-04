<?php

use App\Models\DocumentItem;
use App\Models\InventoryDocument;
use App\Models\Partner;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Warranty;
use App\Models\WarrantyCase;
use App\Services\WarrantyCaseService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';$app->make(Kernel::class)->bootstrap();
DB::beginTransaction();
try{
    config(['inventory.warranty_management_enabled'=>true]);view()->share('errors',new ViewErrorBag());
    $admin=User::query()->whereIn('role',['super_admin','admin'])->firstOrFail();Auth::login($admin);$warehouse=Warehouse::query()->where('is_default',true)->firstOrFail();
    $unit=Unit::query()->firstOrFail();$warranty=Warranty::query()->create(['name'=>'QA 12 thÃ¡ng '.uniqid(),'months'=>12]);
    $product=Product::query()->create(['name'=>'Warranty QA '.uniqid(),'sku'=>'WQA-'.uniqid(),'unit_id'=>$unit->id]);
    $customer=Partner::query()->create(['role'=>'customer','type'=>'individual','name'=>'Warranty Customer','phone'=>'0900000003','address'=>'QA']);
    $document=InventoryDocument::query()->create(['partner_id'=>$customer->id,'created_by'=>$admin->id,'warehouse_id'=>$warehouse->id,'type'=>'sale','code'=>'QA-WARRANTY-'.uniqid(),'document_date'=>today(),'payment_method'=>'paid','payment_status'=>'paid','grand_total'=>1000000,'paid_amount'=>1000000]);
    $item=DocumentItem::query()->create(['document_id'=>$document->id,'product_id'=>$product->id,'warranty_id'=>$warranty->id,'quantity'=>1,'gross_unit_price'=>1000000,'net_unit_price'=>1000000,'line_total'=>1000000,'condition'=>'new']);
    $sold=SerialNumber::query()->create(['product_id'=>$product->id,'warehouse_id'=>$warehouse->id,'sale_document_item_id'=>$item->id,'serial'=>'W-SOLD-'.uniqid(),'condition'=>'new','status'=>'sold','sold_at'=>now()->subMonth()]);
    $replacement=SerialNumber::query()->create(['product_id'=>$product->id,'warehouse_id'=>$warehouse->id,'serial'=>'W-REPLACE-'.uniqid(),'condition'=>'new','status'=>'available','received_at'=>now()]);
    StockMovement::query()->create(['product_id'=>$product->id,'warehouse_id'=>$warehouse->id,'user_id'=>$admin->id,'type'=>'opening','quantity_delta'=>1,'reference'=>'Warranty QA replacement']);
    $service=app(WarrantyCaseService::class);$info=$service->serialInfo($sold->serial);
    if(!$info['found']||!$info['eligible']||$info['customer_id']!==$customer->id)throw new RuntimeException('Serial warranty lookup failed.');
    $case=$service->create(['serial_text'=>$sold->serial,'product_id'=>$product->id,'customer_id'=>$customer->id,'customer_name'=>$customer->name,'customer_phone'=>$customer->phone,'service_type'=>'warranty','eligibility'=>'eligible','received_date'=>today()->toDateString(),'symptoms'=>'KhÃ´ng lÃªn nguá»“n','physical_condition'=>'Ngoáº¡i quan nguyÃªn váº¹n','accessories'=>'KhÃ´ng'], $admin->id);
    if(!str_starts_with($case->code,'BH-')||$case->status!=='received')throw new RuntimeException('Warranty intake failed.');
    $service->transition($case,['status'=>'inspecting','diagnosis'=>'Lá»—i bo máº¡ch','note'=>'ÄÃ£ kiá»ƒm tra'], $admin->id);
    $service->transition($case->fresh(),['status'=>'ready_return','resolution'=>'replaced','replacement_serial_id'=>$replacement->id,'resolution_note'=>'Äá»•i sáº£n pháº©m tÆ°Æ¡ng Ä‘Æ°Æ¡ng','note'=>'ÄÃ£ duyá»‡t Ä‘á»•i'], $admin->id);
    if($replacement->fresh()->status!=='sold'||!StockMovement::query()->where('reference','like',$case->code.'%')->where('quantity_delta',-1)->exists())throw new RuntimeException('Replacement stock was not deducted.');
    $service->transition($case->fresh(),['status'=>'returned','note'=>'KhÃ¡ch Ä‘Ã£ nháº­n hÃ ng'], $admin->id);
    if(!$case->fresh()->completed_at||$case->events()->count()!==4)throw new RuntimeException('Warranty completion timeline failed.');
    $controller=app(App\Http\Controllers\WarrantyCaseController::class);$form=$controller->create()->render();$show=$controller->show($case->fresh())->render();$print=$controller->print($case->fresh(),'return')->render();
    foreach(['Loáº¡i sáº£n pháº©m','ThÃªm nhanh sáº£n pháº©m','NgÆ°á»i mang sáº£n pháº©m Ä‘áº¿n','Thá»i gian dá»± kiáº¿n'] as $text)if(!str_contains($form,$text))throw new RuntimeException('Warranty intake form missing '.$text);
    foreach(['ThÃ´ng tin tiáº¿p nháº­n','Lá»‹ch sá»­ xá»­ lÃ½','Báº±ng chá»©ng / tÃ i liá»‡u'] as $text)if(!str_contains($show,$text))throw new RuntimeException('Warranty UI missing '.$text);
    if(!str_contains($print,'PHIáº¾U TRáº¢ Báº¢O HÃ€NH'))throw new RuntimeException('Warranty return print missing.');
    $draft=$service->create(['serial_text'=>'SERVICE-'.uniqid(),'product_id'=>$product->id,'customer_id'=>$customer->id,'customer_name'=>$customer->name,'customer_phone'=>$customer->phone,'service_type'=>'repair_service','eligibility'=>'not_sold_here','received_date'=>today()->toDateString(),'symptoms'=>'Kiá»ƒm tra xÃ³a há»“ sÆ¡','physical_condition'=>'NguyÃªn váº¹n','accessories'=>'KhÃ´ng'], $admin->id);
    app(App\Http\Controllers\WarrantyCaseController::class)->destroy($draft);
    if(WarrantyCase::query()->whereKey($draft->id)->exists()||!DB::table('activity_logs')->where('action','warranty_case.deleted')->exists())throw new RuntimeException('Warranty delete audit failed.');
    echo "Warranty management verification passed: lookup, intake, timeline, replacement stock and return are correct.\n";
}finally{DB::rollBack();}

