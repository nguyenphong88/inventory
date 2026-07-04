<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class WarehouseStockOptionController extends Controller {
    public function __invoke(Request $request): JsonResponse
    {
        $warehouseId=config('inventory.warehouses_enabled')?(int)$request->validate(['warehouse_id'=>['required','exists:warehouses,id']])['warehouse_id']:Warehouse::defaultId();
        if($request->filled('product_id')){
            $product=Product::with('unit')->findOrFail($request->integer('product_id'));
            $serials=SerialNumber::where('warehouse_id',$warehouseId)->where('product_id',$product->id)->where('status','available')->orderBy('serial')->pluck('serial');
            return response()->json(['product'=>['id'=>$product->id,'name'=>$product->name,'sku'=>$product->sku,'serial_factor'=>max(1,(int)$product->unit->serial_factor)],'serials'=>$serials]);
        }
        $products=Product::with('unit')->when($request->query('purpose')==='equipment',fn($query)=>$query->whereHas('unit',fn($unit)=>$unit->where('serial_factor',1)))->whereHas('serialNumbers',fn($q)=>$q->where('warehouse_id',$warehouseId)->where('status','available'))->withCount(['serialNumbers as available_serials_count'=>fn($q)=>$q->where('warehouse_id',$warehouseId)->where('status','available')])->orderBy('name')->get()->map(fn($p)=>['id'=>$p->id,'name'=>$p->name,'sku'=>$p->sku,'serial_count'=>$p->available_serials_count,'serial_factor'=>max(1,(int)$p->unit->serial_factor),'quantity'=>(int)floor($p->available_serials_count/max(1,(int)$p->unit->serial_factor))]);
        return response()->json(['products'=>$products]);
    }
}
