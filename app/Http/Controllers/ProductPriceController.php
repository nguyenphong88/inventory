<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductPriceController extends Controller
{
    public function index(Request $request): View
    {
        $prices = ProductPrice::query()
            ->with('product')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = trim((string) $request->query('q'));
                $query->whereHas('product', fn ($product) => $product
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%"));
            })
            ->when($request->filled('product_id'), fn ($query) => $query->where('product_id', $request->integer('product_id')))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->latest('effective_at')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();

        return view('prices.index', [
            'prices' => $prices,
            'products' => Product::query()->orderBy('name')->get(),
            'suggestions' => Product::query()->orderBy('name')->limit(150)->get(['name', 'sku']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:purchase,sale'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'effective_at' => ['required', 'date'],
        ]);

        $price = ProductPrice::query()->create($data);
        ActivityLogger::record('price.created', $price, null, $price->toArray());

        return back()->with('success', __('ui.prices.created'));
    }

    public function destroy(ProductPrice $price): RedirectResponse
    {
        $before = $price->toArray();
        $price->delete();
        ActivityLogger::record('price.deleted', $price, $before, null);

        return back()->with('success', __('ui.prices.deleted'));
    }
}
