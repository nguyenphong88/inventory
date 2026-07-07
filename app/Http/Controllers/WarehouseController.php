<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        return view('warehouses.index', [
            'warehouses' => Warehouse::query()
                ->withCount(['serialNumbers' => fn ($query) => $query->where('status', 'available')])
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(),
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
}
