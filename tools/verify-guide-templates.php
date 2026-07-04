<?php

use App\Http\Controllers\UserGuideController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WarrantyTemplateController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
view()->share('errors',new ViewErrorBag());
Auth::login(User::query()->whereIn('role',['super_admin','admin'])->firstOrFail());
$guide=app(UserGuideController::class)()->render();
$commercial=app(TemplateController::class)->edit()->render();
$warranty=app(WarrantyTemplateController::class)->edit()->render();
if(!str_contains($guide,'HÆ°á»›ng dáº«n sá»­ dá»¥ng')||str_contains($guide,'Quy trÃ¬nh tiáº¿p nháº­n báº£o hÃ nh'))throw new RuntimeException('Trang hÆ°á»›ng dáº«n sai pháº¡m vi.');
if(str_contains($commercial,'title_warranty_intake')||!str_contains($commercial,'Preview Ä‘Ãºng bá»‘ cá»¥c in/PDF'))throw new RuntimeException('Máº«u mua bÃ¡n chÆ°a Ä‘Æ°á»£c tÃ¡ch Ä‘Ãºng.');
if(str_contains($warranty,'title_purchase')||!str_contains($warranty,'Máº«u báº£o hÃ nh vÃ  sá»­a chá»¯a dá»‹ch vá»¥'))throw new RuntimeException('Máº«u báº£o hÃ nh chÆ°a Ä‘Æ°á»£c tÃ¡ch Ä‘Ãºng.');
echo "Guide and template separation verification passed.\n";

