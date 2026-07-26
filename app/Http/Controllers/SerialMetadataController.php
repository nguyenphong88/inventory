<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use App\Models\InventoryReturnItem;
use App\Models\SerialNumber;
use App\Models\WarrantyCase;
use App\Services\SerialMetadataUpdateService;
use App\Services\WarrantyCaseService;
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
            'purchase_id' => ['nullable', 'integer', Rule::exists('documents', 'id')->where('type', 'purchase')],
            'serial_id' => ['nullable', 'integer', 'exists:serial_numbers,id'],
        ]);
        $term = trim((string) ($filters['q'] ?? ''));
        $escaped = addcslashes($term, '\\%_');
        $eligible = fn ($query) => $query->where('status', 'available')
            ->whereNotNull('source_document_item_id')->whereNotNull('received_at')
            ->whereHas('sourceItem.document', fn ($document) => $document->where('type', 'purchase'));
        if (($filters['serial_id'] ?? null) && ! ($filters['product_id'] ?? null)) {
            $prefiltered = SerialNumber::query()->where($eligible)->find($filters['serial_id']);
            if ($prefiltered) {
                $filters['product_id'] = $prefiltered->product_id;
                $filters['purchase_id'] = $prefiltered->sourceItem?->document_id;
            }
        }
        $serials = SerialNumber::query()->with(['product', 'warehouse', 'sourceItem.document.partner', 'saleItem.document.partner'])
            ->where($eligible)
            ->when($filters['serial_id'] ?? null, fn ($query, $id) => $query->whereKey($id))
            ->when($filters['product_id'] ?? null, fn ($query, $id) => $query->where('product_id', $id))
            ->when($filters['purchase_id'] ?? null, fn ($query, $id) => $query->whereHas('sourceItem', fn ($item) => $item->where('document_id', $id)))
            ->when($term !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('serial', 'like', '%'.$escaped.'%')
                ->orWhereHas('product', fn ($product) => $product->where('name', 'like', '%'.$escaped.'%')->orWhere('sku', 'like', '%'.$escaped.'%'))))
            ->orderBy('serial')->paginate(Pagination::perPage($request))->withQueryString();
        $serialIds = $serials->getCollection()->pluck('id')->map(fn ($id) => (int) $id);
        $returnContexts = InventoryReturnItem::query()
            ->with('inventoryReturn')
            ->whereIn('serial_number_id', $serialIds)
            ->whereHas('inventoryReturn', fn ($query) => $query->where('status', '!=', InventoryReturn::STATUS_VOIDED))
            ->latest('id')
            ->get()
            ->groupBy('serial_number_id');
        $activeWarrantyCases = WarrantyCase::query()
            ->with('items:id,warranty_case_id,serial_number_id')
            ->whereIn('status', WarrantyCaseService::OPEN_STATUSES)
            ->where(fn ($query) => $query
                ->whereIn('serial_number_id', $serialIds)
                ->orWhereHas('items', fn ($items) => $items->whereIn('serial_number_id', $serialIds)))
            ->latest('received_date')
            ->get();
        $activeWarrantyBySerialId = collect();
        foreach ($activeWarrantyCases as $case) {
            if ($case->serial_number_id && $serialIds->contains((int) $case->serial_number_id)) {
                $activeWarrantyBySerialId->put((int) $case->serial_number_id, $case);
            }
            foreach ($case->items as $item) {
                if ($item->serial_number_id && $serialIds->contains((int) $item->serial_number_id)) {
                    $activeWarrantyBySerialId->put((int) $item->serial_number_id, $case);
                }
            }
        }
        $products = Product::query()->whereHas('serialNumbers', $eligible)->orderBy('name')->get(['id', 'name', 'sku']);
        $purchases = InventoryDocument::query()->where('type', 'purchase')
            ->whereHas('items.sourceSerials', $eligible)->with('partner')->latest('document_date')->latest('id')->get(['id', 'partner_id', 'code', 'document_date']);

        return view('serial-metadata.index', compact(
            'serials',
            'products',
            'purchases',
            'filters',
            'returnContexts',
            'activeWarrantyBySerialId',
        ));
    }

    public function bulkUpdate(Request $request, InventoryDocument $purchase, SerialMetadataUpdateService $service): RedirectResponse
    {
        $selection = $request->validate([
            'serial_ids' => ['required', 'array', 'min:1', 'max:'.SerialMetadataUpdateService::MAX_BATCH],
            'serial_ids.*' => ['integer', 'distinct'],
        ]);
        $activeWarranty = WarrantyCase::query()
            ->whereIn('status', WarrantyCaseService::OPEN_STATUSES)
            ->where(fn ($query) => $query
                ->whereIn('serial_number_id', $selection['serial_ids'])
                ->orWhereHas('items', fn ($items) => $items->whereIn('serial_number_id', $selection['serial_ids'])))
            ->first();
        if ($activeWarranty) {
            throw ValidationException::withMessages([
                'serial_ids' => __('serial_metadata.errors.active_warranty', ['code' => $activeWarranty->code]),
            ]);
        }
        [$metadata, $reason] = $this->validatedMetadata($request);
        $count = $service->updateBulk($purchase, $selection['serial_ids'], $metadata, $reason);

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
