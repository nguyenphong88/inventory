<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarrantyCase;
use App\Support\Pagination;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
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

        $serialProductIds = collect();
        $serialMatches = collect();
        $serialMatchCount = 0;
        if ($request->filled('q')) {
            $term = trim((string) $request->q);
            $exactSerial = SerialNumber::query()->where('serial', $term)->first();
            if ($exactSerial) {
                return redirect()->route('inventory.serial.show', $exactSerial);
            }
            $escapedTerm = str_replace(['%', '_'], ['\%', '\_'], $term);
            $serialMatchQuery = SerialNumber::query()
                ->with(['product.category.parent', 'warehouse'])
                ->where('serial', 'like', '%' . $escapedTerm . '%');
            $serialMatchCount = (clone $serialMatchQuery)->count();
            $serialMatches = $serialMatchQuery->orderBy('serial')->limit(100)->get();
            $serialProductIds = SerialNumber::query()
                ->where('warehouse_id', $warehouseId)
                ->where('status', 'available')
                ->where('serial', 'like', '%' . $escapedTerm . '%')
                ->pluck('product_id')
                ->unique()
                ->values();
        }

        $allProducts = Product::query()
            ->with(['category', 'unit'])
            ->orderBy('name')
            ->get()
            ->each(function (Product $product) use ($warehouseId): void {
                $product->setAttribute('warehouse_stock_quantity', $product->stockInWarehouse($warehouseId));
                $product->setAttribute(
                    'warehouse_serial_count',
                    $product->serialNumbers()
                        ->where('warehouse_id', $warehouseId)
                        ->where('status', 'available')
                        ->count()
                );
            });

        $products = $allProducts->filter(function (Product $product) use ($request, $warehouseId, $serialProductIds): bool {
            if ($request->filled('q')) {
                $term = mb_strtolower(trim((string) $request->q));
                $matchedProduct = str_contains(mb_strtolower($product->name), $term)
                    || str_contains(mb_strtolower($product->sku), $term);
                if (! $matchedProduct && ! $serialProductIds->contains($product->id)) {
                    return false;
                }
            }

            if ($request->filled('category_id') && (int) $request->category_id !== (int) $product->product_category_id) {
                return false;
            }

            $stock = (int) $product->warehouse_stock_quantity;

            return match ($request->stock_status) {
                'out' => $stock <= 0,
                'low' => $stock > 0 && $stock <= config('inventory.low_stock_quantity'),
                'in' => $stock > config('inventory.low_stock_quantity'),
                'aged' => $stock > 0 && $product->serialNumbers()
                    ->where('warehouse_id', $warehouseId)
                    ->where('status', 'available')
                    ->where('received_at', '<=', now()->subDays(config('inventory.stock_age_warning_days')))
                    ->exists(),
                default => true,
            };
        })
            ->sortBy(fn (Product $product) => mb_strtolower($product->name))
            ->sortByDesc(fn (Product $product) => (int) $product->warehouse_stock_quantity)
            ->values();

        $categoryTotals = $products->groupBy(fn (Product $product) => $product->category?->display_name ?: __('ui.inventory_page.uncategorized'))
            ->map(fn ($items, $name) => [
                'name' => $name,
                'quantity' => $items->sum(fn (Product $product) => (int) $product->warehouse_stock_quantity),
                'serial_count' => $items->sum(fn (Product $product) => (int) $product->warehouse_serial_count),
            ])
            ->sortBy('name')
            ->sortByDesc('quantity')
            ->values();

        return view('inventory.index', [
            'products' => $this->paginateCollection($products, $productPerPage, 'page', $request),
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'suggestions' => $allProducts,
            'categories' => ProductCategory::treeOptions()->pluck('tree_label', 'id'),
            'categoryTotals' => $this->paginateCollection($categoryTotals, $categoryPerPage, 'category_page', $request),
            'productPerPage' => $productPerPage,
            'categoryPerPage' => $categoryPerPage,
            'serialMatches' => $serialMatches,
            'serialMatchCount' => $serialMatchCount,
        ]);
    }

    public function serialShow(SerialNumber $serialNumber)
    {
        $serialNumber->load([
            'product.category.parent',
            'product.unit',
            'warehouse',
            'sourceItem.document.partner',
            'sourceItem.warranty',
            'saleItem.document.partner',
            'saleItem.warranty',
        ]);
        $movements = StockMovement::query()
            ->with(['document', 'user', 'warehouse'])
            ->where('product_id', $serialNumber->product_id)
            ->where('warehouse_id', $serialNumber->warehouse_id)
            ->latest()
            ->limit(100)
            ->get();
        $warrantyCases = WarrantyCase::query()
            ->with(['customer', 'assignee'])
            ->where('serial_number_id', $serialNumber->id)
            ->latest('received_date')
            ->get();

        return view('inventory.serial-show', compact('serialNumber', 'movements', 'warrantyCases'));
    }

    public function show(Request $request, Product $product)
    {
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
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
        $serials = SerialNumber::query()
            ->with('warehouse')
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouseId)
            ->when($request->filled('condition'), fn ($q) => $q->where('condition', $request->condition))
            ->when($request->filled('serial_status'), fn ($q) => $q->where('status', $request->serial_status))
            ->orderBy('serial')
            ->paginate(Pagination::perPage($request), ['*'], 'serial_page')
            ->withQueryString();
        $warehouseStock = $product->stockInWarehouse($warehouseId);
        $warehouseSerialCount = $product->serialNumbers()
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'available')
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
