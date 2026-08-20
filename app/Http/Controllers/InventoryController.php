<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InventoryReturnItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarrantyCase;
use App\Services\SerialWarrantyLookup;
use App\Support\Pagination;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $salesInventoryRestricted = $request->user()?->isSalesProfile() ?? false;
        $warehouses = Warehouse::query()
            ->where('active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
        $warehouseId = config('inventory.warehouses_enabled')
            ? (int) ($request->integer('warehouse_id') ?: Warehouse::defaultId())
            : Warehouse::defaultId();
        $productPerPage = $this->perPage($request->integer('per_page'), [10, 20, 50, 100], 20);
        $categoryPerPage = $this->perPage($request->integer('category_per_page'), [4, 8, 12, 20], 8);
        $categoryIds = $request->filled('category_id')
            ? ProductCategory::descendantIds($request->integer('category_id'))
            : collect();
        $searchTerm = trim((string) $request->q);
        $shouldSearchSerials = mb_strlen($searchTerm) >= 2;

        $serialMatches = collect();
        if ($request->filled('q')) {
            $exactSerial = SerialNumber::query()
                ->where('serial', $searchTerm)
                ->when($salesInventoryRestricted, fn ($query) => $query->sellable($warehouseId))
                ->first();
            if ($exactSerial && ! $salesInventoryRestricted) {
                return redirect()->route('inventory.serial.show', $exactSerial);
            }
            if ($shouldSearchSerials) {
                $escapedTerm = addcslashes($searchTerm, '\\%_');
                $serialMatches = SerialNumber::query()
                    ->with(['product.category.parent', 'warehouse'])
                    ->when($salesInventoryRestricted, fn ($query) => $query->sellable($warehouseId))
                    ->where('serial', 'like', '%'.$escapedTerm.'%')
                    ->orderBy('serial')
                    ->paginate(20, ['*'], 'serial_page')
                    ->withQueryString();
            }
        }

        $escapedSearchTerm = addcslashes($searchTerm, '\\%_');
        $products = Product::query()
            ->select('products.*')
            ->selectSub(
                StockMovement::query()
                    ->selectRaw('COALESCE(SUM(quantity_delta), 0)')
                    ->whereColumn('stock_movements.product_id', 'products.id')
                    ->where('warehouse_id', $warehouseId),
                'warehouse_stock_quantity'
            )
            ->withCount([
                'serialNumbers as warehouse_serial_count' => fn ($query) => $query
                    ->sellable($warehouseId),
            ])
            ->with(['category', 'unit'])
            ->when($request->filled('q'), function ($query) use ($escapedSearchTerm, $warehouseId, $shouldSearchSerials): void {
                $query->where(function ($query) use ($escapedSearchTerm, $warehouseId, $shouldSearchSerials): void {
                    $query->where('products.name', 'like', '%'.$escapedSearchTerm.'%')
                        ->orWhere('products.sku', 'like', '%'.$escapedSearchTerm.'%');
                    if ($shouldSearchSerials) {
                        $query->orWhereHas('serialNumbers', fn ($serialQuery) => $serialQuery
                            ->sellable($warehouseId)
                            ->where('serial', 'like', '%'.$escapedSearchTerm.'%'));
                    }
                });
            })
            ->when($categoryIds->isNotEmpty(), fn ($query) => $query->whereIn('product_category_id', $categoryIds))
            ->when($request->stock_status === 'aged', fn ($query) => $query->whereHas('serialNumbers', fn ($serialQuery) => $serialQuery
                ->sellable($warehouseId)
                ->where('received_at', '<=', now()->subDays(config('inventory.stock_age_warning_days')))))
            ->when($request->stock_status === 'out', fn ($query) => $query->having('warehouse_stock_quantity', '<=', 0))
            ->when($request->stock_status === 'low', fn ($query) => $query
                ->having('warehouse_stock_quantity', '>', 0)
                ->having('warehouse_stock_quantity', '<=', config('inventory.low_stock_quantity')))
            ->when($request->stock_status === 'in', fn ($query) => $query->having('warehouse_stock_quantity', '>', config('inventory.low_stock_quantity')))
            ->when($salesInventoryRestricted, fn ($query) => $query->having('warehouse_stock_quantity', '>', 0))
            ->orderByDesc('warehouse_stock_quantity')
            ->orderBy('name')
            ->get();

        $suggestions = $salesInventoryRestricted
            ? $products->map(fn (Product $product): object => (object) [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
            ])
            : Product::query()->select(['id', 'name', 'sku'])->orderBy('name')->get();

        $categoryTotals = $products->groupBy(fn (Product $product) => $product->product_category_id ?: 'uncategorized')
            ->map(fn ($items) => [
                'category_id' => $items->first()->product_category_id,
                'name' => $items->first()->category?->display_name ?: __('ui.inventory_page.uncategorized'),
                'quantity' => $items->sum(fn (Product $product) => (int) $product->warehouse_stock_quantity),
                'serial_count' => $items->sum(fn (Product $product) => (int) $product->warehouse_serial_count),
            ])
            ->sortBy('name')
            ->sortByDesc('quantity')
            ->values();
        $inventorySummary = [
            'product_count' => $products->count(),
            'quantity' => $products->sum(fn (Product $product) => (int) $product->warehouse_stock_quantity),
            'serial_count' => $products->sum(fn (Product $product) => (int) $product->warehouse_serial_count),
            'stock_value' => $products->sum(function (Product $product): int {
                $unitCost = $product->stock_quantity > 0
                    ? intdiv((int) $product->stock_value, (int) $product->stock_quantity)
                    : 0;

                return max(0, (int) $product->warehouse_stock_quantity) * $unitCost;
            }),
        ];

        $paginatedProducts = $this->paginateCollection($products, $productPerPage, 'page', $request);
        $selectedProduct = $products->firstWhere('id', $request->integer('selected_product_id'))
            ?? $paginatedProducts->first();
        $selectedSerials = collect();
        $selectedMovements = collect();
        if ($selectedProduct) {
            $selectedSerials = SerialNumber::query()
                ->where('product_id', $selectedProduct->id)
                ->where('warehouse_id', $warehouseId)
                ->when($salesInventoryRestricted, fn ($query) => $query->sellable($warehouseId))
                ->orderByRaw("CASE WHEN status = 'available' THEN 0 ELSE 1 END")
                ->orderBy('serial')
                ->limit(8)
                ->get();
            if (! $salesInventoryRestricted) {
                $selectedMovements = StockMovement::query()
                    ->with(['document', 'user'])
                    ->where('product_id', $selectedProduct->id)
                    ->where('warehouse_id', $warehouseId)
                    ->latest()
                    ->limit(8)
                    ->get();
            }
        }

        if ($request->boolean('detail_fragment') && $request->expectsJson()) {
            return response()->json([
                'html' => view('inventory.partials.context-panel', [
                    'selectedProduct' => $selectedProduct,
                    'selectedSerials' => $selectedSerials,
                    'selectedMovements' => $selectedMovements,
                    'serialStatuses' => $serialStatuses ?? [
                        'available' => __('ui.inventory_page.serial_status_available'),
                        'sold' => __('ui.inventory_page.serial_status_sold'),
                        'in_use' => __('ui.inventory_page.serial_status_in_use'),
                    ],
                    'movementTypes' => $movementTypes ?? [
                        'opening' => __('ui.inventory_page.movement_opening'),
                        'purchase' => __('ui.inventory_page.movement_purchase'),
                        'sale' => __('ui.inventory_page.movement_sale'),
                        'adjustment' => __('ui.inventory_page.movement_adjustment'),
                        'transfer_out' => __('ui.inventory_page.movement_transfer_out'),
                        'transfer_in' => __('ui.inventory_page.movement_transfer_in'),
                        'usage_out' => __('ui.inventory_page.movement_usage_out'),
                        'usage_return' => __('ui.inventory_page.movement_usage_return'),
                    ],
                    'warehouseId' => $warehouseId,
                    'salesInventoryRestricted' => $salesInventoryRestricted,
                    'warehouses' => $warehouses,
                ])->render(),
                'selected_product_id' => $selectedProduct?->getKey(),
            ]);
        }

        return view('inventory.index', [
            'products' => $paginatedProducts,
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'suggestions' => $suggestions,
            'categories' => ProductCategory::treeOptions()->pluck('tree_label', 'id'),
            'categoryTotals' => $this->paginateCollection($categoryTotals, $categoryPerPage, 'category_page', $request),
            'productPerPage' => $productPerPage,
            'categoryPerPage' => $categoryPerPage,
            'serialMatches' => $serialMatches,
            'inventorySummary' => $inventorySummary,
            'selectedProduct' => $selectedProduct,
            'selectedSerials' => $selectedSerials,
            'selectedMovements' => $selectedMovements,
            'salesInventoryRestricted' => $salesInventoryRestricted,
        ]);
    }

    public function serialShow(SerialNumber $serialNumber, ?SerialWarrantyLookup $warrantyLookup = null)
    {
        abort_if(request()->user()?->isSalesProfile(), 403);

        $serialNumber->load([
            'product.category.parent',
            'product.unit',
            'warehouse',
            'inventoryZone',
            'sourceItem.document.partner',
            'sourceItem.warranty',
            'saleItem.document.partner',
            'saleItem.warranty',
        ]);
        $movements = StockMovement::query()
            ->with(['document', 'user', 'warehouse', 'inventoryReturnItem.inventoryReturn', 'serialStateTransition.terminalDisposition'])
            ->where('product_id', $serialNumber->product_id)
            ->where('warehouse_id', $serialNumber->warehouse_id)
            ->latest()
            ->limit(100)
            ->get();
        $serialReturnItems = InventoryReturnItem::query()
            ->with('inventoryReturn')
            ->where('serial_number_id', $serialNumber->id)
            ->get();
        $serialReturnMovements = StockMovement::query()
            ->whereIn('inventory_return_item_id', $serialReturnItems->pluck('id'))
            ->orderBy('created_at')
            ->get();
        $warrantyCases = WarrantyCase::query()
            ->with(['customer', 'assignee'])
            ->where(function ($query) use ($serialNumber): void {
                $query->where('serial_number_id', $serialNumber->id)
                    ->orWhereHas('items', fn ($items) => $items->where('serial_number_id', $serialNumber->id));
            })
            ->latest('received_date')
            ->get();

        $serialWarranty = ($warrantyLookup ?? app(SerialWarrantyLookup::class))->forSerial($serialNumber);
        $metadataHistory = ActivityLog::query()
            ->with('user')
            ->where('action', 'serial.metadata_updated')
            ->where('subject_type', SerialNumber::class)
            ->where('subject_id', $serialNumber->getKey())
            ->latest()
            ->limit(50)
            ->get();

        return view('inventory.serial-show', compact(
            'serialNumber',
            'serialWarranty',
            'metadataHistory',
            'movements',
            'warrantyCases',
            'serialReturnItems',
            'serialReturnMovements',
        ));
    }

    public function show(Request $request, Product $product)
    {
        abort_if($request->user()?->isSalesProfile(), 403);

        $dateFilters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date' => 'Từ ngày phải là ngày hợp lệ.',
            'to.date' => 'Đến ngày phải là ngày hợp lệ.',
            'to.after_or_equal' => 'Đến ngày phải bằng hoặc sau từ ngày.',
        ]);
        $warehouseId = config('inventory.warehouses_enabled')
            ? (int) ($request->integer('warehouse_id') ?: Warehouse::defaultId())
            : Warehouse::defaultId();
        $warehouses = Warehouse::query()
            ->where('active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
        $movements = StockMovement::query()
            ->with(['document', 'user', 'warehouse'])
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouseId)
            ->when($dateFilters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($dateFilters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
        $serials = SerialNumber::query()
            ->with(['warehouse', 'inventoryZone'])
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouseId)
            ->when($request->filled('condition'), fn ($q) => $q->where('condition', $request->condition))
            ->when($request->filled('serial_status'), fn ($q) => $q->where('status', $request->serial_status))
            ->orderBy('serial')
            ->paginate(Pagination::perPage($request), ['*'], 'serial_page')
            ->withQueryString();
        $warehouseStock = $product->stockInWarehouse($warehouseId);
        $warehouseSerialCount = $product->serialNumbers()
            ->sellable($warehouseId)
            ->count();

        return view('inventory.show', compact('product', 'movements', 'serials', 'warehouses', 'warehouseId', 'warehouseStock', 'warehouseSerialCount'));
    }

    private function perPage(int $value, array $allowed, int $default): int
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private function paginateCollection(Collection $items, int $perPage, string $pageName, Request $request): LengthAwarePaginator
    {
        $page = max(1, (int) $request->query($pageName, 1));
        $paginator = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => $pageName,
            ]
        );

        return $paginator->appends($request->except($pageName));
    }
}
