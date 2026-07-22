<?php
namespace App\Http\Controllers;
use App\Models\SerialNumber;
use App\Services\SerialWarrantyLookup;
use Illuminate\Http\Request;
class WarrantyController extends Controller
{
    public function index(Request $request, SerialWarrantyLookup $lookup)
    {
        $results = collect();
        $warranties = collect();
        $searched = false;

        if ($request->filled('serial')) {
            $data = $request->validate([
                'serial' => ['required', 'string', 'max:255'],
            ]);

            $searched = true;
            $results = SerialNumber::query()
                ->with(['product.category.parent', 'saleItem.warranty', 'saleItem.document.partner'])
                ->where('serial', trim($data['serial']))
                ->whereNotNull('received_at')
                ->latest('received_at')
                ->get();
            $warranties = $lookup->forMany($results);
        }

        return view('warranty.index', [
            'results' => $results,
            'searched' => $searched,
            'warranties' => $warranties,
        ]);
    }
}
