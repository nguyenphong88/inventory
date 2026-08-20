<?php

namespace App\Http\Controllers;

use App\Models\InventoryDocument;
use App\Services\WarehouseFulfillmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WarehouseFulfillmentController extends Controller
{
    public function claim(
        Request $request,
        InventoryDocument $document,
        WarehouseFulfillmentService $fulfillment
    ): RedirectResponse|JsonResponse {
        $document = $fulfillment->claim($document, (int) $request->user()->id);

        if ($request->expectsJson()) {
            $document->load(['items.product.unit', 'items.fulfillmentSerials.serialNumber']);
            return response()->json([
                'message' => __('ui.warehouse_fulfillment.claimed'),
                'progress' => $this->progressPayload($document),
            ]);
        }

        return back()->with('success', __('ui.warehouse_fulfillment.claimed'));
    }

    public function scan(
        Request $request,
        InventoryDocument $document,
        WarehouseFulfillmentService $fulfillment
    ): RedirectResponse|JsonResponse {
        $data = $request->validate(['serial' => ['required', 'string', 'max:255']]);
        $document = $fulfillment->scan($document, $data['serial'], (int) $request->user()->id);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ui.warehouse_fulfillment.scanned'),
                'progress' => $this->progressPayload($document),
            ]);
        }

        return back()->with('success', __('ui.warehouse_fulfillment.scanned'));
    }

    public function removeSerial(
        Request $request,
        InventoryDocument $document,
        int $claim,
        WarehouseFulfillmentService $fulfillment
    ): RedirectResponse|JsonResponse {
        $document = $fulfillment->removeSerial($document, $claim, (int) $request->user()->id);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ui.warehouse_fulfillment.serial_removed'),
                'progress' => $this->progressPayload($document),
            ]);
        }

        return back()->with('success', __('ui.warehouse_fulfillment.serial_removed'));
    }

    public function syncItemSerials(
        Request $request,
        InventoryDocument $document,
        int $item,
        WarehouseFulfillmentService $fulfillment
    ): JsonResponse {
        $data = $request->validate([
            'serials' => ['required', 'array', 'min:1', 'max:200'],
            'serials.*' => ['required', 'string', 'max:255', 'distinct'],
        ]);
        $document = $fulfillment->syncItemSerials(
            $document,
            $item,
            $data['serials'],
            (int) $request->user()->id
        );

        return response()->json([
            'message' => __('ui.warehouse_fulfillment.serials_updated'),
            'progress' => $this->progressPayload($document),
        ]);
    }

    public function fulfill(
        Request $request,
        InventoryDocument $document,
        WarehouseFulfillmentService $fulfillment
    ): RedirectResponse|JsonResponse {
        $document = $fulfillment->fulfill($document, (int) $request->user()->id);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ui.warehouse_fulfillment.fulfilled'),
                'redirect' => route('documents.show', ['sale', $document]),
            ]);
        }

        return redirect()->route('documents.show', ['sale', $document])
            ->with('success', __('ui.warehouse_fulfillment.fulfilled'));
    }

    public function release(
        Request $request,
        InventoryDocument $document,
        WarehouseFulfillmentService $fulfillment
    ): RedirectResponse|JsonResponse {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $document = $fulfillment->release($document, (int) $request->user()->id, $data['reason']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ui.warehouse_fulfillment.returned'),
                'redirect' => route('documents.show', ['sale', $document]),
            ]);
        }

        return redirect()->route('documents.show', ['sale', $document])
            ->with('success', __('ui.warehouse_fulfillment.returned'));
    }

    private function progressPayload(InventoryDocument $document): array
    {
        $items = $document->items->map(function ($item): array {
            $required = (int) $item->quantity
                * max(1, (int) $item->product?->unit?->serial_factor);

            return [
                'id' => (int) $item->id,
                'required' => $required,
                'scanned' => $item->fulfillmentSerials->count(),
                'claims' => $item->fulfillmentSerials->map(fn ($claim): array => [
                    'id' => (int) $claim->id,
                    'serial' => (string) $claim->serialNumber?->serial,
                ])->values(),
            ];
        })->values();

        return [
            'status' => $document->fulfillment_status,
            'status_text' => __('ui.warehouse_fulfillment.status_'.$document->fulfillment_status),
            'scanned' => $items->sum('scanned'),
            'required' => $items->sum('required'),
            'items' => $items,
        ];
    }
}
