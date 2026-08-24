<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\InventoryZone;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        $warehouses = Warehouse::query()
            ->withCount(['serialNumbers' => fn ($query) => $query->where('status', 'available')])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
        $zoneCounts = InventoryZone::query()
            ->whereIn('warehouse_id', $warehouses->pluck('id'))
            ->where('active', true)
            ->whereIn('code', [InventoryZone::SELLABLE, InventoryZone::QUARANTINE, InventoryZone::DEFECTIVE])
            ->selectRaw('warehouse_id, count(distinct code) as zone_count')
            ->groupBy('warehouse_id')
            ->pluck('zone_count', 'warehouse_id');
        $warehouses->each(function (Warehouse $warehouse) use ($zoneCounts): void {
            $warehouse->needs_system_zone_repair = $warehouse->active
                && (int) ($zoneCounts[$warehouse->id] ?? 0) !== 3;
        });

        return view('warehouses.index', [
            'warehouses' => $warehouses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:warehouses,name'],
            'location' => ['nullable', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            Warehouse::query()->update(['is_default' => false]);
        }

        $warehouse = Warehouse::query()->create([
            ...$data,
            'is_default' => $request->boolean('is_default') || ! Warehouse::query()->exists(),
        ]);
        InventoryZone::ensureSystemZones($warehouse->id);
        ActivityLogger::record('warehouse.created', $warehouse, null, $warehouse->toArray());

        return back()->with('success', __('ui.warehouse.created'));
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:warehouses,name,' . $warehouse->id],
            'location' => ['nullable', 'string', 'max:500'],
            'active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (! $request->boolean('active') && ($warehouse->is_default || $warehouse->serialNumbers()->where('status', 'available')->exists())) {
            return back()->withErrors(['warehouse' => __('ui.warehouse.cannot_disable_default_or_stocked')]);
        }

        if ($request->boolean('is_default')) {
            Warehouse::query()->where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        }

        $warehouse->update([
            ...$data,
            'active' => $request->boolean('active'),
            'is_default' => $request->boolean('is_default'),
        ]);

        if (! Warehouse::query()->where('is_default', true)->exists()) {
            $warehouse->update(['is_default' => true]);
        }

        return back()->with('success', __('ui.warehouse.updated'));
    }

    public function ensureSystemZones(Warehouse $warehouse): RedirectResponse
    {
        abort_unless($warehouse->active, 422);

        $before = InventoryZone::query()->where('warehouse_id', $warehouse->id)->get(['code', 'active'])->toArray();
        $after = InventoryZone::ensureSystemZones($warehouse->id);
        ActivityLogger::record('warehouse.system_zones_ensured', $warehouse, $before, collect($after)->map->only(['code', 'active'])->values()->all());

        return back()->with('success', __('ui.warehouse.system_zones_ensured'));
    }
}
