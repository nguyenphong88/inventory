<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SerialNumber;
use App\Services\SerialMetadataUpdateService;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SerialMetadataController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'serial_id' => ['nullable', 'integer', 'exists:serial_numbers,id'],
        ]);
        $term = trim((string) ($filters['q'] ?? ''));
        $escaped = addcslashes($term, '\\%_');
        $eligible = fn ($query) => $query->where('status', 'sold')->whereNotNull('received_at');
        if (($filters['serial_id'] ?? null) && ! ($filters['product_id'] ?? null)) {
            $prefiltered = SerialNumber::query()->where($eligible)->find($filters['serial_id']);
            if ($prefiltered) {
                $filters['product_id'] = $prefiltered->product_id;
            }
        }
        $serials = SerialNumber::query()->with(['product', 'warehouse'])
            ->where($eligible)
            ->when($filters['serial_id'] ?? null, fn ($query, $id) => $query->whereKey($id))
            ->when($filters['product_id'] ?? null, fn ($query, $id) => $query->where('product_id', $id))
            ->when($term !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('serial', 'like', '%'.$escaped.'%')
                ->orWhereHas('product', fn ($product) => $product->where('name', 'like', '%'.$escaped.'%')->orWhere('sku', 'like', '%'.$escaped.'%'))))
            ->orderBy('serial')->paginate(Pagination::perPage($request))->withQueryString();
        $products = Product::query()->whereHas('serialNumbers', $eligible)->orderBy('name')->get(['id', 'name', 'sku']);

        return view('serial-metadata.index', compact('serials', 'products', 'filters'));
    }

    public function update(Request $request, SerialNumber $serialNumber, SerialMetadataUpdateService $service): RedirectResponse
    {
        [$metadata, $reason] = $this->validatedMetadata($request);
        $count = $service->updateSingle($serialNumber, $metadata, $reason);

        return back()->with('success', __('serial_metadata.updated', ['count' => $count]));
    }

    public function bulkUpdate(Request $request, Product $product, SerialMetadataUpdateService $service): RedirectResponse
    {
        $selection = $request->validate([
            'mode' => ['required', Rule::in(['selected', 'all_sold'])],
            'serial_ids' => ['required_if:mode,selected', 'array', 'max:'.SerialMetadataUpdateService::MAX_BATCH],
            'serial_ids.*' => ['integer', 'distinct'],
        ]);
        [$metadata, $reason] = $this->validatedMetadata($request);
        $count = $service->updateBulk($product, $selection['mode'], $selection['serial_ids'] ?? [], $metadata, $reason);

        return back()->with('success', __('serial_metadata.updated', ['count' => $count]));
    }

    private function validatedMetadata(Request $request): array
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'purchase_warranty_months' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1200'],
            'purchase_warranty_started_at' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'manufacturer_warranty_provider' => ['sometimes', 'nullable', 'string', 'max:255'],
            'manufacturer_warranty_until' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'apply_fields' => ['sometimes', 'array', 'min:1'],
            'apply_fields.*' => ['string', Rule::in(SerialMetadataUpdateService::FIELDS)],
            'serial' => ['prohibited'], 'product_id' => ['prohibited'], 'warehouse_id' => ['prohibited'],
            'status' => ['prohibited'], 'condition' => ['prohibited'], 'source_document_item_id' => ['prohibited'],
            'sale_document_item_id' => ['prohibited'], 'received_at' => ['prohibited'], 'sold_at' => ['prohibited'],
            'cost' => ['prohibited'], 'gross_unit_price' => ['prohibited'], 'net_unit_price' => ['prohibited'],
        ]);
        $metadata = Arr::only($data, SerialMetadataUpdateService::FIELDS);
        if (isset($data['apply_fields'])) {
            $metadata = Arr::only($metadata, $data['apply_fields']);
        }
        if ($metadata === []) {
            throw ValidationException::withMessages(['metadata' => __('serial_metadata.errors.metadata_required')]);
        }

        return [$metadata, trim($data['reason'])];
    }
}
