<?php
namespace App\Http\Controllers;
use App\Models\SerialNumber;
use Illuminate\Http\Request;
class WarrantyController extends Controller
{
    public function index(Request $request)
    {
        $results = collect();
        $searched = false;

        if ($request->filled('serial')) {
            $data = $request->validate([
                'serial' => ['required', 'string', 'max:255'],
            ]);

            $searched = true;
            $results = SerialNumber::query()
                ->with(['product.category.parent', 'saleItem.warranty', 'saleItem.document.partner'])
                ->where('serial', trim($data['serial']))
                ->whereNotNull('sale_document_item_id')
                ->latest('sold_at')
                ->get();
        }

        return view('warranty.index', [
            'results' => $results,
            'searched' => $searched,
        ]);
    }
}
