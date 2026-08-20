<?php
namespace App\Http\Controllers;
use App\Models\SerialNumber;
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
                    ->with(['product.category.parent', 'saleItem.warranty', 'saleItem.document.partner', 'customerAsset'])
                    ->whereKey($serial->id)
                    ->get()
                : (new SerialNumber())->newCollection();
            $warranties = $lookup->forMany($results);
        }

        return view('warranty.index', [
            'results' => $results,
            'searched' => $searched,
            'warranties' => $warranties,
        ]);
    }
}
