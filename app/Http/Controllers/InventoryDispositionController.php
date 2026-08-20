<?php

namespace App\Http\Controllers;

use App\Models\InventoryZone;
use App\Models\SerialNumber;
use App\Models\SerialTerminalDisposition;
use App\Models\Warehouse;
use App\Services\SerialDispositionService;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryDispositionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user?->canDo('inventory', 'view_quarantine')
                || $user?->canDo('inventory', 'manage_defective'),
            403,
            __('ui.errors.forbidden')
        );
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'zone' => ['nullable', 'in:quarantine,defective'],
            'disposition' => ['nullable', 'in:repair,supplier_warranty,liquidation,scrap'],
        ]);
        $term = trim((string) ($filters['q'] ?? ''));
        $escaped = addcslashes($term, '\\%_');

        $controlledStock = SerialNumber::query()
            ->with('inventoryZone:id,code')
            ->where('ownership', 'store_stock')
            ->whereHas('inventoryZone', fn ($zone) => $zone->whereIn('code', [
                InventoryZone::QUARANTINE,
                InventoryZone::DEFECTIVE,
            ]))
            ->when($filters['warehouse_id'] ?? null, fn ($query, $id) => $query->where('warehouse_id', $id))
            ->get(['id', 'inventory_zone_id', 'disposition']);

        $zoneCounts = $controlledStock
            ->countBy(fn (SerialNumber $serial) => $serial->inventoryZone?->code);
        $defectiveDirectionSummary = $controlledStock
            ->filter(fn (SerialNumber $serial) => $serial->inventoryZone?->code === InventoryZone::DEFECTIVE)
            ->countBy(fn (SerialNumber $serial) => $serial->disposition ?: 'unassigned');

        $serials = SerialNumber::query()
            ->with(['product', 'warehouse', 'inventoryZone', 'sourceItem.document', 'stateTransitions.actor', 'stateTransitions.terminalDisposition'])
            ->where('ownership', 'store_stock')
            ->whereHas('inventoryZone', fn ($zone) => $zone->whereIn('code', [
                InventoryZone::QUARANTINE,
                InventoryZone::DEFECTIVE,
            ]))
            ->when($filters['warehouse_id'] ?? null, fn ($query, $id) => $query->where('warehouse_id', $id))
            ->when($filters['zone'] ?? null, fn ($query, $zone) => $query
                ->whereHas('inventoryZone', fn ($zones) => $zones->where('code', $zone)))
            ->when($filters['disposition'] ?? null, fn ($query, $disposition) => $query
                ->where('disposition', $disposition))
            ->when($term !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('serial', 'like', '%'.$escaped.'%')
                ->orWhere('manufacturer_serial', 'like', '%'.$escaped.'%')
                ->orWhereHas('product', fn ($product) => $product
                    ->where('name', 'like', '%'.$escaped.'%')
                    ->orWhere('sku', 'like', '%'.$escaped.'%'))))
            ->latest('updated_at')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();

        return view('inventory-dispositions.index', [
            'serials' => $serials,
            'filters' => $filters,
            'warehouses' => Warehouse::query()->where('active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'zoneSummary' => [
                InventoryZone::QUARANTINE => (int) ($zoneCounts[InventoryZone::QUARANTINE] ?? 0),
                InventoryZone::DEFECTIVE => (int) ($zoneCounts[InventoryZone::DEFECTIVE] ?? 0),
            ],
            'defectiveDirectionSummary' => collect(SerialDispositionService::DEFECTIVE_DISPOSITIONS)
                ->mapWithKeys(fn (string $disposition) => [$disposition => (int) ($defectiveDirectionSummary[$disposition] ?? 0)]),
            'canInspect' => $user?->canDo('inventory', 'inspect') ?? false,
            'canManageDefective' => $user?->canDo('inventory', 'manage_defective') ?? false,
            'canFinalizeDefective' => ($user?->canDo('inventory', 'manage_defective') ?? false) && ($user?->isAdmin() ?? false),
        ]);
    }

    public function inspect(Request $request, SerialNumber $serialNumber, SerialDispositionService $service): RedirectResponse
    {
        abort_unless($request->user()?->canDo('inventory', 'inspect'), 403, __('ui.errors.forbidden'));
        $data = $request->validate([
            'inspection_result' => ['required', 'in:passed,failed'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'condition' => ['nullable', 'in:new,used'],
            'new_criteria_confirmed' => ['nullable', 'boolean'],
            'disposition' => ['nullable', 'in:repair,supplier_warranty,liquidation,scrap'],
            'reason' => ['required', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);

        $data['inspection_result'] === 'passed'
            ? $service->passInspection($serialNumber->getKey(), $data, (int) $request->user()->getKey())
            : $service->failInspection($serialNumber->getKey(), $data, (int) $request->user()->getKey());

        return back()->with('success', 'Đã ghi nhận kết quả hậu kiểm serial '.$serialNumber->serial.'.');
    }

    public function showTerminal(SerialTerminalDisposition $terminalDisposition): View
    {
        $user = request()->user();
        abort_unless(
            $user?->canDo('inventory', 'view_quarantine') || $user?->canDo('inventory', 'manage_defective'),
            403,
            __('ui.errors.forbidden'),
        );
        $terminalDisposition->load([
            'serialNumber.product', 'warehouse', 'sourceDocument.partner', 'sourceDocumentItem', 'partner', 'authorizer',
        ]);

        return view('inventory-dispositions.terminal-show', compact('terminalDisposition'));
    }

    public function finalizeDefective(Request $request, SerialNumber $serialNumber, SerialDispositionService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            ($user?->canDo('inventory', 'manage_defective') ?? false) && ($user?->isAdmin() ?? false),
            403,
            __('ui.errors.forbidden'),
        );
        $data = $request->validate([
            'type' => ['required', 'in:supplier_return,liquidation,scrap'],
            'reason' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);
        $document = $service->finalizeDefective($serialNumber->getKey(), $data, (int) $user->getKey());

        return back()->with('success', 'Đã tạo chứng từ '.$document->code.' và xuất serial khỏi Kho hàng lỗi.');
    }

    public function returnToQuarantine(
        Request $request,
        SerialNumber $serialNumber,
        SerialDispositionService $service,
    ): RedirectResponse {
        abort_unless($request->user()?->canDo('inventory', 'manage_defective'), 403, __('ui.errors.forbidden'));
        $data = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'reason' => ['required', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);
        $service->returnToQuarantine($serialNumber->getKey(), $data, (int) $request->user()->getKey());

        return back()->with('success', 'Serial đã quay lại khu chờ kiểm tra; chưa được phép bán.');
    }
}
