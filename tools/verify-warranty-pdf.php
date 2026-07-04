<?php

use App\Http\Controllers\WarrantyCaseController;
use App\Models\User;
use App\Models\WarrantyCase;
use App\Services\PdfRenderer;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
view()->share('errors',new ViewErrorBag());
Auth::login(User::query()->whereIn('role',['super_admin','admin'])->firstOrFail());
$controller=app(WarrantyCaseController::class);
$count=0;
foreach(WarrantyCase::query()->get() as $case){
    foreach(['intake','return','rejection'] as $document){
        $html=$controller->print($case,$document)->with('autoPrint',false)->render();
        $wrapper=app(PdfRenderer::class)->make($html);
        $wrapper->render();
        $dompdf=$wrapper->getDomPDF();
        $pageWidth=$dompdf->getCanvas()->get_width();
        $contentRight=$pageWidth-(10*72/25.4);
        foreach($dompdf->getTree() as $frame){
            $node=$frame->get_node();
            if(!$node instanceof DOMElement)continue;
            $class=' '.$node->getAttribute('class').' ';
            if(!str_contains($class,' page ')&&!str_contains($class,' details ')&&!str_contains($class,' store-header '))continue;
            $x=$frame->get_position('x');
            if($x===null)continue;
            $right=$x+$frame->get_margin_width();
            if($right>$contentRight+0.75)throw new RuntimeException(sprintf('%s %s trÃ n pháº£i %.2fpt.',$case->code,$document,$right-$contentRight));
        }
        if(strlen($wrapper->output())<1000)throw new RuntimeException("PDF {$case->code} {$document} khÃ´ng há»£p lá»‡.");
        $count++;
    }
}
echo "Warranty PDF verification passed for {$count} rendered documents.\n";

