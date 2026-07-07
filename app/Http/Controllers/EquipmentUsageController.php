<?php

namespace App\Http\Controllers;

use App\Models\EquipmentUsage;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentUsageController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('inventory.equipment_usage_enabled'), 404);

        return view('equipment.index', [
            'items' => EquipmentUsage::with(['product.category.parent', 'serialNumber', 'assignee', 'warehouseOut', 'warehouseReturn'])
                ->latest()
                ->paginate(Pagination::perPage($request))
                ->withQueryString(),
            'users' => User::orderBy('name')->get(),
            'warehouses' => Warehouse::where('active', true)->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('inventory.equipment_usage_enabled'), 404);

        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'serial' => ['required', 'string'],
            'assigned_to' => ['required', 'exists:users,id'],
            'warehouse_out_id' => [config('inventory.warehouses_enabled') ? 'required' : 'nullable', 'exists:warehouses,id'],
            'borrowed_at' => ['required', 'date'],
            'expected_return_at' => ['nullable', 'date', 'after_or_equal:borrowed_at'],
            'note' => ['nullable', 'string'],
        ]);

        $warehouseId = config('inventory.warehouses_enabled') ? (int) $data['warehouse_out_id'] : Warehouse::defaultId();

        DB::transaction(function () use ($data, $warehouseId, $request) {
            $serial = SerialNumber::where('product_id', $data['product_id'])
                ->where('warehouse_id', $warehouseId)
                ->where('serial', $data['serial'])
                ->where('status', 'available')
                ->lockForUpdate()
                ->first();

            if (! $serial) {
                throw ValidationException::withMessages(['serial' => __('ui.equipment.serial_unavailable')]);
            }

            $factor = max(1, (int) $serial->product->unit->serial_factor);
            if ($factor !== 1) {
                throw ValidationException::withMessages(['serial' => __('ui.equipment.serial_factor_required')]);
            }

            $usage = EquipmentUsage::create([
                ...$data,
                'serial_number_id' => $serial->id,
                'warehouse_out_id' => $warehouseId,
                'created_by' => $request->user()->id,
                'status' => 'in_use',
            ]);

            $serial->update(['status' => 'in_use']);
            StockMovement::create([
                'product_id' => $serial->product_id,
                'warehouse_id' => $warehouseId,
                'user_id' => $request->user()->id,
                'type' => 'usage_out',
                'quantity_delta' => -1,
                'reference' => 'VT' . $usage->id,
            ]);

            ActivityLogger::record('equipment.checked_out', $usage, null, $usage->toArray());
        });

        return back()->with('success', __('ui.equipment.checked_out'));
    }

    public function returnItem(Request $request, EquipmentUsage $equipment): RedirectResponse
    {
        abort_unless(config('inventory.equipment_usage_enabled'), 404);
        abort_if($equipment->status !== 'in_use', 422);

        $data = $request->validate([
            'warehouse_return_id' => [config('inventory.warehouses_enabled') ? 'required' : 'nullable', 'exists:warehouses,id'],
            'returned_at' => ['required', 'date', 'after_or_equal:' . $equipment->borrowed_at->toDateString()],
            'note' => ['nullable', 'string'],
        ]);

        $warehouseId = config('inventory.warehouses_enabled') ? (int) $data['warehouse_return_id'] : Warehouse::defaultId();

        DB::transaction(function () use ($equipment, $data, $warehouseId, $request) {
            $equipment = EquipmentUsage::lockForUpdate()->findOrFail($equipment->id);
            if ($equipment->status !== 'in_use') {
                throw ValidationException::withMessages(['return' => __('ui.equipment.already_returned')]);
            }

            $equipment->update([
                'warehouse_return_id' => $warehouseId,
                'returned_at' => $data['returned_at'],
                'status' => 'returned',
                'note' => $data['note'] ?? $equipment->note,
            ]);
            $equipment->serialNumber()->update(['status' => 'available', 'warehouse_id' => $warehouseId]);
            StockMovement::create([
                'product_id' => $equipment->product_id,
                'warehouse_id' => $warehouseId,
                'user_id' => $request->user()->id,
                'type' => 'usage_return',
                'quantity_delta' => 1,
                'reference' => 'VT' . $equipment->id,
            ]);

            ActivityLogger::record('equipment.returned', $equipment, null, $equipment->fresh()->toArray());
        });

        return back()->with('success', __('ui.equipment.returned'));
    }
}
