<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\InventoryZone;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use App\Support\SerialUniqueness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseTransferController extends Controller
{
    private const MAX_TRANSFER_QUANTITY = 200;

    public function index(Request $request): View
    {
        abort_unless(config('inventory.warehouses_enabled'), 404);

        return view('warehouses.transfers', [
            'warehouses' => Warehouse::query()
                ->where('active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(),
            'transfers' => WarehouseTransfer::with(['product', 'fromWarehouse', 'toWarehouse', 'creator'])
                ->latest()
                ->paginate(Pagination::perPage($request))
                ->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('inventory.warehouses_enabled'), 404);

        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'from_warehouse_id' => ['required', 'different:to_warehouse_id', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'exists:warehouses,id'],
            'serials' => ['required', 'array', 'min:1'],
            'serials.*' => ['required', 'string'],
            'note' => ['nullable', 'string'],
        ]);

        $serials = array_values(array_filter(array_map('trim', $data['serials'])));
        if (SerialUniqueness::hasDuplicates($serials)) {
            throw ValidationException::withMessages([
                'serials' => __('ui.warehouse.transfer_duplicate_serial'),
            ]);
        }
        $product = Product::with('unit')->findOrFail($data['product_id']);
        $factor = max(1, (int) $product->unit->serial_factor);

        if (count($serials) % $factor !== 0) {
            throw ValidationException::withMessages([
                'serials' => __('ui.warehouse.transfer_serial_factor', ['factor' => $factor]),
            ]);
        }

        if (intdiv(count($serials), $factor) > self::MAX_TRANSFER_QUANTITY) {
            throw ValidationException::withMessages([
                'serials' => 'Số lượng chuyển mỗi lần không được vượt quá 200.',
            ]);
        }

        DB::transaction(function () use ($data, $serials, $product, $factor, $request) {
            $records = SerialNumber::query()
                ->where('product_id', $product->id)
                ->sellable((int) $data['from_warehouse_id'])
                ->whereIn('serial', $serials)
                ->lockForUpdate()
                ->get();

            if ($records->count() !== count($serials)) {
                throw ValidationException::withMessages([
                    'serials' => __('ui.warehouse.transfer_serial_unavailable'),
                ]);
            }

            $quantity = intdiv(count($serials), $factor);
            $transfer = WarehouseTransfer::create([
                'product_id' => $product->id,
                'from_warehouse_id' => (int) $data['from_warehouse_id'],
                'to_warehouse_id' => (int) $data['to_warehouse_id'],
                'created_by' => $request->user()->id,
                'quantity' => $quantity,
                'serials' => $serials,
                'note' => $data['note'] ?? null,
            ]);

            $targetZone = InventoryZone::ensureSystemZones((int) $data['to_warehouse_id'])[InventoryZone::SELLABLE];
            $records->each->update([
                'warehouse_id' => $data['to_warehouse_id'],
                'inventory_zone_id' => $targetZone->getKey(),
                'disposition' => null,
            ]);

            foreach ([[$data['from_warehouse_id'], 'transfer_out', -$quantity], [$data['to_warehouse_id'], 'transfer_in', $quantity]] as [$warehouse, $type, $delta]) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouse,
                    'user_id' => $request->user()->id,
                    'type' => $type,
                    'quantity_delta' => $delta,
                    'reference' => 'CK' . $transfer->id,
                ]);
            }

            ActivityLogger::record('warehouse.transferred', $transfer, null, $transfer->toArray());
        });

        return back()->with('success', __('ui.warehouse.transferred'));
    }
}
