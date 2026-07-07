<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Models\VatTax;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VatTaxController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('inventory.vat_enabled'), 404);

        return view('vat-taxes.index', [
            'taxes' => VatTax::query()
                ->withCount('categories')
                ->orderBy('rate')
                ->paginate(Pagination::perPage($request))
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        abort_unless(config('inventory.vat_enabled'), 404);

        return $this->form(new VatTax());
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('inventory.vat_enabled'), 404);

        $data = $this->validated($request);
        $tax = VatTax::query()->create(collect($data)->except('category_ids')->all());
        $this->syncCategories($tax, $data['category_ids'] ?? []);
        ActivityLogger::record('vat.created', $tax, null, $tax->toArray());

        return redirect()->route('vat-taxes.index')->with('success', __('ui.vat_taxes.created'));
    }

    public function edit(VatTax $vatTax): View
    {
        abort_unless(config('inventory.vat_enabled'), 404);

        return $this->form($vatTax);
    }

    public function update(Request $request, VatTax $vatTax): RedirectResponse
    {
        abort_unless(config('inventory.vat_enabled'), 404);

        $before = $vatTax->toArray();
        $data = $this->validated($request, $vatTax);
        $vatTax->update(collect($data)->except('category_ids')->all());
        $this->syncCategories($vatTax, $data['category_ids'] ?? []);
        ActivityLogger::record('vat.updated', $vatTax, $before, $vatTax->fresh()->toArray());

        return redirect()->route('vat-taxes.index')->with('success', __('ui.vat_taxes.updated'));
    }

    public function destroy(VatTax $vatTax): RedirectResponse
    {
        abort_unless(config('inventory.vat_enabled'), 404);

        if ($vatTax->categories()->exists()) {
            return back()->withErrors(['vat' => __('ui.vat_taxes.cannot_delete_has_categories')]);
        }

        $before = $vatTax->toArray();
        $vatTax->delete();
        ActivityLogger::record('vat.deleted', $vatTax, $before, null);

        return back()->with('success', __('ui.vat_taxes.deleted'));
    }

    private function validated(Request $request, ?VatTax $tax = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rate' => ['required', 'numeric', 'min:0.01', 'max:100', Rule::unique('vat_taxes', 'rate')->ignore($tax)],
            'active' => ['nullable', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:product_categories,id'],
        ]) + ['active' => $request->boolean('active')];
    }

    private function form(VatTax $tax): View
    {
        return view('vat-taxes.form', [
            'tax' => $tax,
            'categories' => ProductCategory::treeOptions(),
            'selectedCategoryIds' => $tax->exists ? $tax->categories()->pluck('id')->all() : [],
        ]);
    }

    private function syncCategories(VatTax $tax, array $categoryIds): void
    {
        ProductCategory::query()
            ->where('vat_tax_id', $tax->id)
            ->whereNotIn('id', $categoryIds)
            ->update(['vat_tax_id' => null, 'vat_rate' => 0]);

        ProductCategory::query()
            ->whereIn('id', $categoryIds)
            ->update(['vat_tax_id' => $tax->id, 'vat_rate' => $tax->rate]);
    }
}
