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
        return view('master-data.form', $this->formPayload($entity, $meta, new $model()));
    }

    public function store(Request $request, string $entity): RedirectResponse
    {
        [$model] = $this->resolve($entity);
        $item = new $model();
        $data = $this->normalizeCategoryVat($request, $entity, $request->validate($this->rules($entity, $item)));
        $item->fill($data)->save();
        ActivityLogger::record($entity . '.created', $item, null, $item->toArray());

        return redirect()->route('master.index', $entity)->with('success', 'Đã thêm dữ liệu.');
    }

    public function edit(string $entity, int $id): View
    {
        [$model, $meta] = $this->resolve($entity);
        return view('master-data.form', $this->formPayload($entity, $meta, $model::query()->findOrFail($id)));
    }

    public function update(Request $request, string $entity, int $id): RedirectResponse
    {
        [$model] = $this->resolve($entity);
        $item = $model::query()->findOrFail($id);
        $before = $item->toArray();
        $data = $this->normalizeCategoryVat($request, $entity, $request->validate($this->rules($entity, $item)), true);
        $item->fill($data)->save();
        ActivityLogger::record($entity . '.updated', $item, $before, $item->fresh()->toArray());

        return redirect()->route('master.index', $entity)->with('success', 'Đã cập nhật dữ liệu.');
    }

    public function destroy(string $entity, int $id): RedirectResponse
    {
        [$model] = $this->resolve($entity);
        $item = $model::query()->findOrFail($id);
        $before = $item->toArray();
        try {
            $item->delete();
        } catch (\Throwable) {
            return back()->withErrors(['delete' => 'Không thể xóa vì dữ liệu đang được sử dụng.']);
        }
        ActivityLogger::record($entity . '.deleted', $item, $before, null);

        return redirect()->route('master.index', $entity)->with('success', 'Đã xóa dữ liệu.');
    }

    private function resolve(string $entity): array
    {
        return match ($entity) {
            'categories' => [ProductCategory::class, ['title' => 'Nhóm / loại sản phẩm', 'extra' => 'vatTax', 'extra_label' => 'VAT áp dụng']],
            'units' => [Unit::class, ['title' => 'Đơn vị tính', 'extra' => 'serial_factor', 'extra_label' => 'Số serial trên một đơn vị']],
            'warranties' => [Warranty::class, ['title' => 'Bảo hành', 'extra' => 'months', 'extra_label' => 'Số tháng']],
            default => abort(404),
        };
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
        if (! $request->user()->isAdmin()) {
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
