<?php
namespace App\Http\Controllers;
use App\Models\SerialNumber;
use App\Models\InventoryReturn;
use App\Models\InventoryReturnItem;
use App\Services\SerialWarrantyLookup;
use App\Services\SerialIdentityService;
use Illuminate\Http\Request;
class WarrantyController extends Controller
{
    public function index(Request $request, SerialWarrantyLookup $lookup, SerialIdentityService $identities)
    {
        $results = collect();
        $warranties = collect();
        $searched = false;

        if ($request->filled('serial')) {
            $data = $request->validate([
                'serial' => ['required', 'string', 'max:255'],
            ]);

            $searched = true;
            $serial = $identities->findByIdentifier($data['serial']);
            $results = $serial && $serial->received_at
                ? SerialNumber::query()
                    ->with(['product.category.parent', 'saleItem.warranty', 'saleItem.document.partner', 'customerAsset', 'warehouse', 'inventoryZone'])
                    ->whereKey($serial->id)
                    ->get()
                : (new SerialNumber())->newCollection();
            $recentCustomerReturns = InventoryReturnItem::query()
                ->with('inventoryReturn:id,code,type,status,return_date')
                ->whereIn('serial_number_id', $results->modelKeys())
                ->whereHas('inventoryReturn', fn ($query) => $query
                    ->where('type', InventoryReturn::TYPE_CUSTOMER)
                    ->where('status', InventoryReturn::STATUS_POSTED))
                ->get()
                ->sortByDesc(fn (InventoryReturnItem $item) => $item->inventoryReturn?->return_date)
                ->groupBy('serial_number_id')
                ->map(fn ($items) => $items->first());
            $warranties = $lookup->forMany($results, recentCustomerReturns: $recentCustomerReturns);
        }

        return view('warranty.index', [
            'results' => $results,
            'searched' => $searched,
            'warranties' => $warranties,
        ]);
    }
}
