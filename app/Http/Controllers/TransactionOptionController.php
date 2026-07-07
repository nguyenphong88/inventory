<?php

namespace App\Http\Controllers;

use App\Models\InventoryDocument;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionOptionController extends Controller
{
    public function show(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && (
                $user->canDo('purchase', 'create')
                || $user->canDo('sale', 'create')
                || $user->canDo('quotation', 'create')
            ),
            403,
            __('ui.errors.forbidden')
        );

        $requestedType = (string) $request->query('type');
        $type = $requestedType === 'purchase' ? 'purchase' : 'sale';
        $product->load(['unit', 'category.vatTax']);

        $serials = collect();
        if ($requestedType === 'sale') {
            $serials = $product->serialNumbers()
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
        ]);
    }
}
