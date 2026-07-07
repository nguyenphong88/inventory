<?php
namespace App\Http\Controllers;
use App\Models\InventoryDocument;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Partner;
use App\Models\ProductCategory;
use App\Models\Unit;
use Illuminate\Http\Request;
class DashboardController extends Controller
{
    public function __invoke(Request $request){
        if (! $request->user()?->canDo('dashboard', 'view')) {
            $homeRoute = $request->user()?->homeRouteName();
            abort_unless($homeRoute, 403, __('ui.errors.forbidden'));

            return redirect()->route($homeRoute);
        }

        $from=$request->date('from')?->startOfDay()??today()->startOfDay();$to=$request->date('to')?->endOfDay()??today()->endOfDay();
        $sales=InventoryDocument::query()->where('type','sale')->whereBetween('document_date',[$from->toDateString(),$to->toDateString()]);
        $daily=(clone $sales)->selectRaw('document_date,SUM(grand_total) total')->groupBy('document_date')->orderBy('document_date')->pluck('total','document_date');
        $products=Product::query()->get();
        $ageThreshold = now()->subDays(config('inventory.stock_age_warning_days'));
        return view('dashboard.index',[
            'from'=>$from,'to'=>$to,'revenue'=>(clone $sales)->sum('grand_total'),'daily'=>$daily,'maxDaily'=>max(1,(int)$daily->max()),
            'purchaseCount'=>InventoryDocument::where('type','purchase')->count(),'saleCount'=>InventoryDocument::where('type','sale')->count(),
            'receivable'=>InventoryDocument::where('type','sale')->whereIn('payment_status',['unpaid','overdue'])->sum('grand_total'),
            'payable'=>InventoryDocument::where('type','purchase')->whereIn('payment_status',['unpaid','overdue'])->sum('grand_total'),
            'dueReceivable'=>InventoryDocument::where('type','sale')->whereIn('payment_status',['unpaid','overdue'])->whereDate('due_date','<=',today())->sum('grand_total'),
            'duePayable'=>InventoryDocument::where('type','purchase')->whereIn('payment_status',['unpaid','overdue'])->whereDate('due_date','<=',today())->sum('grand_total'),
            'outOfStock'=>$products->filter(fn($p)=>$p->stock_quantity<=0)->count(),'lowStock'=>$products->filter(fn($p)=>$p->stock_quantity>0&&$p->stock_quantity<=config('inventory.low_stock_quantity'))->count(),
            'agedStock'=>$products->filter(fn($p)=>$p->stock_quantity>0&&$p->serialNumbers()->where('status','available')->where('received_at','<=',$ageThreshold)->exists())->count(),
            'recentMovements'=>StockMovement::with('product')->latest()->limit(10)->get(),
            'setup'=>['categories'=>ProductCategory::count(),'units'=>Unit::count(),'partners'=>Partner::count(),'products'=>$products->count()],
        ]);
    }
}
