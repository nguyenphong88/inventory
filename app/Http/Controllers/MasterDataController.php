<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\VatTax;
use App\Models\Warranty;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(Request $request, string $entity): View
    {
        [$model, $meta] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'view');
        if ($entity === 'categories') {
            return view('master-data.index', [
                'entity' => $entity,
                'meta' => $meta,
                'items' => Pagination::collection(ProductCategory::treeOptions(), $request)->withQueryString(),
            ]);
        }

        return view('master-data.index', [
            'entity' => $entity,
            'meta' => $meta,
            'items' => $model::query()->orderBy('name')->paginate(Pagination::perPage($request))->withQueryString(),
        ]);
    }

    public function create(string $entity): View
    {
        [$model, $meta] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'create');
        return view('master-data.form', $this->formPayload($entity, $meta, new $model()));
    }

    public function store(Request $request, string $entity): RedirectResponse
    {
        [$model] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'create');
        $item = new $model();
        $data = $this->normalizeCategoryVat($request, $entity, $request->validate($this->rules($entity, $item)));
        $item->fill($data)->save();
        ActivityLogger::record($entity . '.created', $item, null, $item->toArray());

        return redirect()->route('master.index', $entity)->with('success', __('ui.master_data.created'));
    }

    public function edit(string $entity, int $id): View
    {
        [$model, $meta] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'edit');
        return view('master-data.form', $this->formPayload($entity, $meta, $model::query()->findOrFail($id)));
    }

    public function update(Request $request, string $entity, int $id): RedirectResponse
    {
        [$model] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'edit');
        $item = $model::query()->findOrFail($id);
        $before = $item->toArray();
        $data = $this->normalizeCategoryVat($request, $entity, $request->validate($this->rules($entity, $item)), true);
        $item->fill($data)->save();
        ActivityLogger::record($entity . '.updated', $item, $before, $item->fresh()->toArray());

        return redirect()->route('master.index', $entity)->with('success', __('ui.master_data.updated'));
    }

    public function destroy(string $entity, int $id): RedirectResponse
    {
        [$model] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'delete');
        $item = $model::query()->findOrFail($id);
        $before = $item->toArray();
        try {
            $item->delete();
        } catch (\Throwable) {
            return back()->withErrors(['delete' => __('ui.master_data.cannot_delete_in_use')]);
        }
        ActivityLogger::record($entity . '.deleted', $item, $before, null);

        return redirect()->route('master.index', $entity)->with('success', __('ui.master_data.deleted'));
    }

    private function resolve(string $entity): array
    {
        return match ($entity) {
            'categories' => [ProductCategory::class, ['title' => __('ui.master_data.categories_title'), 'extra' => 'vatTax', 'extra_label' => __('ui.master_data.categories_extra_label')]],
            'units' => [Unit::class, ['title' => __('ui.master_data.units_title'), 'extra' => 'serial_factor', 'extra_label' => __('ui.master_data.units_extra_label')]],
            'warranties' => [Warranty::class, ['title' => __('ui.master_data.warranties_title'), 'extra' => 'months', 'extra_label' => __('ui.master_data.warranties_extra_label')]],
            default => abort(404),
        };
    }

    private function authorizeEntity(string $entity, string $action): void
    {
        $module = match ($entity) {
            'categories' => 'product_categories',
            'units' => 'units',
            'warranties' => 'warranties',
            default => abort(404),
        };

        abort_unless(request()->user()?->canDo($module, $action), 403, __('ui.errors.forbidden'));
    }

    private function rules(string $entity, Model $item): array
    {
        $rules = ['name' => ['required', 'string', 'max:255', Rule::unique($item->getTable())->ignore($item)]];
        if ($entity === 'categories') {
            $rules['parent_id'] = ['nullable', 'integer', Rule::exists('product_categories', 'id')];
        }
        $rules[match ($entity) { 'categories' => 'vat_tax_id', 'units' => 'serial_factor', default => 'months' }] = match ($entity) {
            'categories' => ['nullable', Rule::exists('vat_taxes', 'id')->where('active', true)],
            'units' => ['required', 'integer', 'min:1', 'max:1000'],
            default => ['required', 'integer', 'min:0', 'max:1200'],
        };

        return $rules;
    }

    private function formPayload(string $entity, array $meta, Model $item): array
    {
        return [
            'entity' => $entity,
            'meta' => $meta,
            'item' => $item,
            'vatTaxes' => $entity === 'categories' && config('inventory.vat_enabled') ? VatTax::query()->where('active', true)->orderBy('rate')->get() : collect(),
            'parentCategories' => $entity === 'categories' ? ProductCategory::treeOptions($item->getKey() ?: null) : collect(),
        ];
    }

    private function normalizeCategoryVat(Request $request, string $entity, array $data, bool $updating = false): array
    {
        if ($entity !== 'categories') {
            return $data;
        }
        if (! $request->user()?->canDo('product_categories', $updating ? 'edit' : 'create')) {
            if ($updating) {
                unset($data['vat_tax_id']);
            } else {
                $data['vat_tax_id'] = null;
            }
            return $data;
        }
        $tax = ! empty($data['vat_tax_id']) ? VatTax::query()->where('active', true)->findOrFail($data['vat_tax_id']) : null;
        $data['vat_rate'] = (float) ($tax?->rate ?? 0);

        return $data;
    }
}
