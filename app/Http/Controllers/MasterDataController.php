<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\VatTax;
use App\Models\Warranty;
use App\Models\WarrantyCaseItem;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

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

    public function store(Request $request, string $entity): RedirectResponse|JsonResponse
    {
        [$model] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'create');
        $item = new $model();
        $data = $this->normalizeCategoryVat($request, $entity, $this->validateEntity($request, $entity, $item));
        try {
            $item->fill($data)->save();
        } catch (QueryException) {
            throw ValidationException::withMessages(['name' => __('ui.master_data.save_failed')]);
        }
        ActivityLogger::record($entity . '.created', $item, null, $item->toArray());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => (int) $item->getKey(),
                'name' => (string) $item->name,
                'parent_id' => $entity === 'categories' ? (int) ($item->parent_id ?: 0) : null,
                'tree_label' => $entity === 'categories' ? $item->load('parent')->tree_label : null,
                'serial_factor' => $entity === 'units' ? (int) $item->serial_factor : null,
            ], 201);
        }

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
        $data = $this->normalizeCategoryVat($request, $entity, $this->validateEntity($request, $entity, $item), true);
        try {
            $item->fill($data)->save();
        } catch (QueryException) {
            throw ValidationException::withMessages(['name' => __('ui.master_data.save_failed')]);
        }
        ActivityLogger::record($entity . '.updated', $item, $before, $item->fresh()->toArray());

        return redirect()->route('master.index', $entity)->with('success', __('ui.master_data.updated'));
    }

    public function destroy(string $entity, int $id): RedirectResponse
    {
        [$model] = $this->resolve($entity);
        $this->authorizeEntity($entity, 'delete');
        $item = $model::query()->findOrFail($id);
        try {
            $result = DB::transaction(function () use ($entity, $model, $id): array {
                $locked = $model::query()->lockForUpdate()->findOrFail($id);
                if ($entity === 'categories' && $locked->children()->exists()) {
                    return ['error' => __('ui.master_data.cannot_delete_category_has_children')];
                }
                if ($entity === 'categories' && Product::query()->where('product_category_id', $locked->id)->exists()) {
                    return ['error' => __('ui.master_data.cannot_delete_category_has_products')];
                }
                if ($entity === 'categories' && WarrantyCaseItem::query()->where('product_category_id', $locked->id)->exists()) {
                    return ['error' => __('ui.master_data.cannot_delete_category_has_history')];
                }
                $before = $locked->toArray();
                $locked->delete();

                return ['before' => $before];
            });
        } catch (\Throwable) {
            return back()->withErrors(['delete' => __('ui.master_data.cannot_delete_in_use')]);
        }
        if (isset($result['error'])) {
            return back()->withErrors(['delete' => $result['error']]);
        }
        $before = $result['before'];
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
            if ($item->exists) {
                $rules['parent_id'][] = Rule::notIn(ProductCategory::descendantIds((int) $item->getKey())->all());
            }
        }
        $rules[match ($entity) { 'categories' => 'vat_tax_id', 'units' => 'serial_factor', default => 'months' }] = match ($entity) {
            'categories' => ['nullable', Rule::exists('vat_taxes', 'id')->where('active', true)],
            'units' => ['required', 'integer', 'min:1', 'max:1000'],
            default => ['required', 'integer', 'min:0', 'max:1200'],
        };

        return $rules;
    }

    private function validateEntity(Request $request, string $entity, Model $item): array
    {
        return $request->validate($this->rules($entity, $item), $this->messages($entity), $this->attributes($entity));
    }

    private function messages(string $entity): array
    {
        $numericField = match ($entity) {
            'units' => 'serial_factor',
            'warranties' => 'months',
            default => 'vat_tax_id',
        };

        return [
            'name.required' => __('ui.master_data.validation_name_required'),
            'name.max' => __('ui.master_data.validation_name_max'),
            'name.unique' => __('ui.master_data.validation_name_unique'),
            'parent_id.integer' => __('ui.master_data.validation_parent_invalid'),
            'parent_id.exists' => __('ui.master_data.validation_parent_invalid'),
            'parent_id.not_in' => __('ui.master_data.validation_parent_cycle'),
            'vat_tax_id.exists' => __('ui.master_data.validation_vat_invalid'),
            $numericField . '.required' => __('ui.master_data.validation_number_required'),
            $numericField . '.integer' => __('ui.master_data.validation_number_integer'),
            $numericField . '.min' => __('ui.master_data.validation_number_min'),
            $numericField . '.max' => __('ui.master_data.validation_number_max'),
        ];
    }

    private function attributes(string $entity): array
    {
        return [
            'name' => __('ui.master_data.fields.name'),
            'parent_id' => __('ui.master_data.fields.parent'),
            'vat_tax_id' => __('ui.master_data.fields.vat_tax'),
            'serial_factor' => __('ui.master_data.fields.serial_factor'),
            'months' => __('ui.master_data.fields.months'),
        ];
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
