<?php

namespace App\Http\Controllers;

use App\Models\InventoryDocument;
use App\Services\SerialReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SerialReservationController extends Controller
{
    public function reserve(Request $request, SerialReservationService $service): JsonResponse
    {
        $data = $request->validate($this->rules());
        $this->authorizeContext($request, $data['context']);

        return response()->json($service->reserve(
            $data['serials'], $data['context'], (int) $request->user()->id, $data['tab_token'],
            isset($data['warehouse_id']) ? (int) $data['warehouse_id'] : null,
            isset($data['product_id']) ? (int) $data['product_id'] : null,
            isset($data['document_id']) ? (int) $data['document_id'] : null,
        ));
    }

    public function status(Request $request, SerialReservationService $service): JsonResponse
    {
        $data = $request->validate($this->rules());
        $this->authorizeContext($request, $data['context']);

        return response()->json(['serials' => $service->statuses($data['serials'], (int) $request->user()->id, $data['tab_token'])]);
    }

    public function release(Request $request, SerialReservationService $service): JsonResponse
    {
        $data = $request->validate($this->rules());
        $this->authorizeContext($request, $data['context']);

        $service->release($data['serials'], (int) $request->user()->id, $data['tab_token']);
        return response()->json(['released' => true]);
    }

    private function rules(): array
    {
        return [
            'serials' => ['required', 'array', 'min:1', 'max:100'],
            'serials.*' => ['required', 'string', 'max:255'],
            'context' => ['required', 'in:sale,warranty'],
            'tab_token' => ['required', 'string', 'min:16', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'document_id' => ['nullable', 'exists:documents,id'],
        ];
    }

    private function authorizeContext(Request $request, string $context): void
    {
        $module = $context === 'sale' ? 'sale' : 'warranty_cases';
        $action = 'create';
        if ($context === 'sale' && $request->filled('document_id')) {
            $document = InventoryDocument::query()->findOrFail($request->integer('document_id'));
            abort_unless($document->type === 'sale', 404);
            abort_unless(
                $request->user()?->canAccessDocumentRecord($document),
                403,
                __('ui.errors.forbidden')
            );
            $action = 'edit';
        }
        abort_unless($request->user()?->canDo($module, $action), 403, __('ui.errors.forbidden'));
    }
}
