<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\SerialToolController;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SerialGenerator;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';$app->make(Kernel::class)->bootstrap();
DB::beginTransaction();
try {
    $user=User::query()->whereIn('role',['super_admin','admin'])->firstOrFail();Auth::login($user);
    $unit=Unit::query()->where('serial_factor','>',0)->firstOrFail();$category=ProductCategory::query()->first();$warehouse=Warehouse::query()->where('is_default',true)->firstOrFail();
    $request=Request::create('/products','POST',['name'=>'Opening serial QA '.uniqid(),'sku'=>'OSQA-'.uniqid(),'product_category_id'=>$category?->id,'unit_id'=>$unit->id,'opening_stock'=>2,'opening_warehouse_id'=>$warehouse->id,'opening_condition'=>'new','opening_serials'=>'']);$request->setUserResolver(fn()=>$user);
    app(ProductController::class)->store($request);$product=Product::query()->where('name','like','Opening serial QA%')->latest('id')->firstOrFail();
    if($product->stock_quantity!==2||$product->serialNumbers()->count()!==0)throw new RuntimeException('Tá»“n Ä‘áº§u thiáº¿u serial khÃ´ng Ä‘Æ°á»£c lÆ°u Ä‘Ãºng.');
    $required=2*max(1,$unit->serial_factor);
    $assign=Request::create('/serial-tools','POST',['product_id'=>$product->id,'warehouse_id'=>$warehouse->id,'quantity'=>$required,'condition'=>'new','label_type'=>'qr']);$assign->setUserResolver(fn()=>$user);
    app(SerialToolController::class)->store($assign,app(SerialGenerator::class));
    if($product->serialNumbers()->count()!==$required||$product->stock_quantity!==2)throw new RuntimeException('Tool serial lÃ m sai tá»“n kho hoáº·c sá»‘ serial.');
    try{$assignAgain=Request::create('/serial-tools','POST',['product_id'=>$product->id,'warehouse_id'=>$warehouse->id,'quantity'=>1,'condition'=>'new','label_type'=>'qr']);$assignAgain->setUserResolver(fn()=>$user);app(SerialToolController::class)->store($assignAgain,app(SerialGenerator::class));throw new RuntimeException('Tool cho phÃ©p táº¡o vÆ°á»£t serial.');}catch(ValidationException){}
    echo "Opening stock verification passed: missing serials can be assigned later without changing stock.\n";
} finally {DB::rollBack();}

