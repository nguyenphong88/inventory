<?php
namespace App\Http\Controllers;
use App\Models\InventoryDocument;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Partner;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Services\SalesRevenueService;
use Illuminate\Http\Request;
class DashboardController extends Controller
{
    public function __invoke(Request $request){
        if (! $request->user()?->canDo('dashboard', 'view')) {
            $homeRoute = $request->user()?->homeRouteName();
            abort_unless($homeRoute, 403, __('ui.errors.forbidden'));

            return redirect()->route($homeRoute);
        }

        [$from, $to] = match ($request->string('period')->toString()) {
            'week' => [now()->startOfWeek()->startOfDay(), now()->endOfDay()],
            'month' => [now()->startOfMonth()->startOfDay(), now()->endOfDay()],
            default => [
                $request->date('from')?->startOfDay() ?? today()->startOfDay(),
                $request->date('to')?->endOfDay() ?? today()->endOfDay(),
            ],
        };
        $restrictSales = $request->user()->isSalesProfile();
        $warehouseDashboard = $request->user()->permissionRole() === 'warehouse';
        $canViewSales = ! $warehouseDashboard && $request->user()->canDo('sale', 'view');
        $canViewPurchases = ! $warehouseDashboard && $request->user()->canDo('purchase', 'view');
        $canViewInventoryOperations = $request->user()->canDo('inventory', 'edit')
            || $request->user()->canDo('warehouse', 'view');
        $canViewAccounting = $request->user()->canDo('accounting', 'view');
        $ownSales = fn ($query) => $query->when(
            $restrictSales,
            fn ($builder) => $builder->whereRaw('COALESCE(salesperson_id, created_by) = ?', [$request->user()->id])
        );
        $revenueSummary = ['net' => 0, 'gross' => 0, 'return_offset' => 0];
        $daily = collect();
        if ($canViewSales) {
            $salesRevenue = app(SalesRevenueService::class);
            $revenueSummary = $salesRevenue->forPeriod($from, $to, $restrictSales ? (int) $request->user()->id : null);
            $daily = $salesRevenue->dailyForPeriod($from, $to, $restrictSales ? (int) $request->user()->id : null);
        }
        $products=Product::query()->get();
        $ageThreshold = now()->subDays(config('inventory.stock_age_warning_days'));
        $saleCount = 0;
        $receivable = 0;
        $dueReceivable = 0;
        if ($canViewSales) {
            $saleCountQuery = InventoryDocument::where('type','sale')->completedFulfillment();
            $receivableQuery = InventoryDocument::where('type','sale')->completedFulfillment()->whereIn('payment_status',['unpaid','overdue']);
            $dueReceivableQuery = InventoryDocument::where('type','sale')->completedFulfillment()->whereIn('payment_status',['unpaid','overdue'])->whereDate('due_date','<=',today());
            $ownSales($saleCountQuery);
            $ownSales($receivableQuery);
            $ownSales($dueReceivableQuery);
            $saleCount = $saleCountQuery->count();
            $receivable = $receivableQuery->sum('grand_total');
            $dueReceivable = $dueReceivableQuery->sum('grand_total');
        }
        $recentMovements = StockMovement::with('product')
            ->when($restrictSales, fn ($query) => $query->whereHas('document', fn ($document) => $document
                ->where('type', 'sale')
                ->whereRaw('COALESCE(salesperson_id, created_by) = ?', [$request->user()->id])))
            ->latest()
            ->limit(10)
            ->get();
        return view('dashboard.index',[
            'from'=>$from,'to'=>$to,'revenue'=>$revenueSummary['net'],'grossRevenue'=>$revenueSummary['gross'],'returnRevenueOffset'=>$revenueSummary['return_offset'],'daily'=>$daily,'maxDaily'=>max(1,(int)$daily->max()),
            'purchaseCount'=>$canViewPurchases ? InventoryDocument::where('type','purchase')->count() : 0,'saleCount'=>$saleCount,
            'receivable'=>$receivable,
            'payable'=>$canViewPurchases ? InventoryDocument::where('type','purchase')->whereIn('payment_status',['unpaid','overdue'])->sum('grand_total') : 0,
            'dueReceivable'=>$dueReceivable,
            'duePayable'=>$canViewPurchases ? InventoryDocument::where('type','purchase')->whereIn('payment_status',['unpaid','overdue'])->whereDate('due_date','<=',today())->sum('grand_total') : 0,
            'outOfStock'=>$products->filter(fn($p)=>$p->stock_quantity<=0)->count(),'lowStock'=>$products->filter(fn($p)=>$p->stock_quantity>0&&$p->stock_quantity<=config('inventory.low_stock_quantity'))->count(),
            'agedStock'=>$products->filter(fn($p)=>$p->stock_quantity>0&&$p->serialNumbers()->where('status','available')->where('received_at','<=',$ageThreshold)->exists())->count(),
            'recentMovements'=>$recentMovements,
            'setup'=>['categories'=>ProductCategory::count(),'units'=>Unit::count(),'partners'=>Partner::count(),'products'=>$products->count()],
            'dashboardVisibility' => [
                'sales' => $canViewSales,
                'purchases' => $canViewPurchases,
                'inventory' => $canViewInventoryOperations,
                'accounting' => $canViewAccounting,
                'onboarding' => $request->user()->canDo('settings', 'edit'),
            ],
        ]);
    }
}
