<?php

namespace App\Http\Controllers;

use App\Models\InventoryDocument;
use App\Models\Product;
use App\Services\SaleAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionOptionController extends Controller
{
    public function availability(Request $request, SaleAvailabilityService $availability): JsonResponse
    {
        $this->authorizeTransactionOptions($request);
        $validated = $request->validate([
            'warehouse' => ['required', 'integer', 'exists:warehouses,id'],
            'document' => ['nullable', 'integer', 'exists:documents,id'],
            'product_ids' => ['required', 'array', 'max:1000'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
        ]);
        $this->authorizeDocumentContext($request, $validated['document'] ?? null);
        $products = Product::query()
            ->with('unit')
            ->whereIn('id', $validated['product_ids'])
            ->get();

        return response()->json([
            'availability' => $availability->forProducts(
                $products,
                (int) $validated['warehouse'],
                isset($validated['document']) ? (int) $validated['document'] : null
            ),
        ]);
    }

    public function show(Request $request, Product $product, SaleAvailabilityService $availability): JsonResponse
    {
        $requestedType = (string) $request->query('type');
        abort_unless(in_array($requestedType, ['purchase', 'sale', 'quotation'], true), 404);

        $documentId = $request->integer('document') ?: null;
        $this->authorizeTransactionOptions($request, $requestedType, $documentId);
        $this->authorizeDocumentContext($request, $documentId, $requestedType);

        $type = $requestedType;
        $product->load(['unit', 'category.vatTax']);

        $serials = collect();
        if ($requestedType === 'sale') {
            $serials = $product->serialNumbers()
                ->where(function ($query) use ($documentId): void {
                    $query->whereDoesntHave('activeFulfillmentClaims');
                    if ($documentId) {
                        $query->orWhereHas(
                            'activeFulfillmentClaims.documentItem',
                            fn ($claim) => $claim->where('document_id', $documentId)
                        );
                    }
                })
                ->where(function ($query) use ($request): void {
                    $query->where('status', 'available');
                    if ($request->integer('document')) {
                        $document = InventoryDocument::query()->find($request->integer('document'));
                        if ($document?->type === 'sale') {
                            $query->orWhereHas('saleItem', fn ($sale) => $sale->where('document_id', $document->id));
                        }
                    }
                })
                ->when($request->integer('warehouse'), fn ($query) => $query->where('warehouse_id', $request->integer('warehouse')))
                ->orderBy('serial')
                ->get(['serial', 'condition', 'manufacturer_warranty_provider', 'manufacturer_warranty_until']);
        }

        return response()->json([
            'sku' => $product->sku,
            'unit' => $product->unit?->name ?: __('ui.common.unassigned'),
            'serial_factor' => max(1, (int) $product->unit?->serial_factor),
            'vat_enabled' => config('inventory.vat_enabled'),
            'vat_rate' => config('inventory.vat_enabled') ? (float) ($product->category?->vat_rate ?? 0) : 0,
            'vat_tax_id' => config('inventory.vat_enabled') ? $product->category?->vat_tax_id : null,
            'prices' => $product->prices()
                ->with('documentItem.document')
                ->where('type', $type)
                ->latest('effective_at')
                ->limit(20)
                ->get()
                ->map(fn ($price) => [
                    'id' => $price->id,
                    'price' => $price->price,
                    'effective_at' => $price->effective_at,
                    'document_code' => $price->documentItem?->document?->code,
                ]),
            'serials' => $serials,
            'availability' => $requestedType === 'sale' && $request->integer('warehouse')
                ? $availability->forProduct(
                    $product,
                    $request->integer('warehouse'),
                    $request->integer('document') ?: null
                )
                : null,
        ]);
    }

    private function authorizeTransactionOptions(Request $request, ?string $type = null, ?int $documentId = null): void
    {
        $user = $request->user();
        if ($type && ! $documentId) {
            $canCreate = $user?->canDo($type, 'create');
            $canManageSaleStock = $type === 'sale' && $user?->canDo('warehouse', 'manage');

            abort_unless($canCreate || $canManageSaleStock, 403, __('ui.errors.forbidden'));

            return;
        }

        abort_unless(
            $user && (
                $user->canDo('purchase', 'create')
                || $user->canDo('sale', 'create')
                || $user->canDo('quotation', 'create')
                || $user->canDo('warehouse', 'manage')
            ),
            403,
            __('ui.errors.forbidden')
        );
    }

    private function authorizeDocumentContext(Request $request, mixed $documentId, string $type = 'sale'): void
    {
        if (! $documentId) {
            return;
        }

        $document = InventoryDocument::query()->findOrFail((int) $documentId);
        abort_unless($document->type === $type, 404);
        abort_unless(
            ($request->user()?->canDo($type, 'edit') && $request->user()?->canAccessDocumentRecord($document))
                || ($type === 'sale' && $request->user()?->canDo('warehouse', 'manage')),
            403,
            __('ui.errors.forbidden')
        );
    }
}
