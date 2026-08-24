<?php

namespace App\Http\Controllers;

use App\Models\AccountingTransaction;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarrantyCase;
use App\Services\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const TYPES = ['inventory', 'cashflow', 'warranty'];

    public function index(Request $request): View
    {
        $type = $this->resolveType($request->query('type', 'inventory'));
        $this->authorizeReport($type, 'view');

        return view('reports.index', $this->reportPayload($request, $type));
    }

    public function print(Request $request, string $type): View
    {
        $type = $this->resolveType($type);
        $this->authorizeReport($type, 'print');

        return view('reports.print', $this->reportPayload($request, $type) + ['autoPrint' => true]);
    }

    public function pdf(Request $request, string $type, PdfRenderer $pdf): Response
    {
        $type = $this->resolveType($type);
        $this->authorizeReport($type, 'print');

        $html = view('reports.print', $this->reportPayload($request, $type) + ['autoPrint' => false])->render();

        return $pdf->inline($html, 'bao-cao-'.$type.'-'.now()->format('Ymd-His').'.pdf');
    }

    private function reportPayload(Request $request, string $type): array
    {
        $filters = $this->filters($request);
        $reportTypes = $this->reportTypes();
        $data = match ($type) {
            'cashflow' => $this->cashflowReport($filters),
            'warranty' => $this->warrantyReport($filters),
            default => $this->inventoryReport($filters),
        };

        if ($type === 'inventory' && $request->routeIs('reports.index')) {
            $perPage = $this->perPage($request->integer('per_page'));
            $page = max(1, $request->integer('page', 1));
            $items = $data['items'];
            $data['items'] = (new LengthAwarePaginator(
                $items->forPage($page, $perPage)->values(),
                $items->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'pageName' => 'page']
            ))->appends($request->except('page'));
            $data['per_page'] = $perPage;
        }

        return [
            'type' => $type,
            'reportTypes' => $reportTypes,
            'filters' => $filters,
            'title' => $reportTypes[$type],
            'generatedAt' => now(),
            'warehouses' => Warehouse::query()->where('active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'categories' => ProductCategory::treeOptions()->pluck('tree_label', 'id'),
            'statusLabels' => $this->warrantyStatusLabels(),
            'serviceTypeLabels' => $this->serviceTypeLabels(),
            'data' => $data,
        ];
    }

    private function inventoryReport(array $filters): array
    {
        $warehouseId = $filters['warehouse_id'];
        $categoryIds = $filters['category_id']
            ? ProductCategory::descendantIds($filters['category_id'])
            : collect();

        $products = Product::query()
            ->with(['category.parent.parent', 'unit'])
            ->where('active', true)
            ->when($categoryIds->isNotEmpty(), fn ($query) => $query->whereIn('product_category_id', $categoryIds))
            ->orderBy('name')
            ->get();

        $stockRows = StockMovement::query()
            ->selectRaw('product_id, SUM(quantity_delta) as quantity')
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $serialRows = SerialNumber::query()
            ->selectRaw('product_id, COUNT(*) as serial_count')
            ->where('status', 'available')
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $latestCosts = StockMovement::query()
            ->whereIn('type', ['opening', 'purchase'])
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->orderBy('id')
            ->get(['product_id', 'unit_cost'])
            ->keyBy('product_id');

        $items = $products->map(function (Product $product) use ($stockRows, $serialRows, $latestCosts) {
            $quantity = (int) ($stockRows[$product->id]->quantity ?? 0);
            $serialCount = (int) ($serialRows[$product->id]->serial_count ?? 0);
            $unitCost = (int) ($latestCosts[$product->id]->unit_cost ?? 0);
            $category = $product->category?->display_name ?: __('ui.reports.uncategorized');

            return [
                'product' => $product,
                'category_id' => $product->product_category_id,
                'category' => $category,
                'unit' => $product->unit?->name ?: '-',
                'quantity' => $quantity,
                'serial_count' => $serialCount,
                'unit_cost' => $unitCost,
                'stock_value' => max(0, $quantity) * $unitCost,
            ];
        })->sortByDesc('quantity')->values();

        $categoryTotals = $items
            ->groupBy(fn ($row) => $row['category_id'] ?: 'uncategorized')
            ->map(fn ($rows) => [
                'category_id' => $rows->first()['category_id'],
                'category' => $rows->first()['category'],
                'quantity' => (int) $rows->sum('quantity'),
                'serial_count' => (int) $rows->sum('serial_count'),
                'stock_value' => (int) $rows->sum('stock_value'),
            ])
            ->sortByDesc('quantity')
            ->values();

        return [
            'items' => $items,
            'categoryTotals' => $categoryTotals,
            'summary' => [
                'products' => $items->count(),
                'quantity' => (int) $items->sum('quantity'),
                'serial_count' => (int) $items->sum('serial_count'),
                'stock_value' => (int) $items->sum('stock_value'),
            ],
        ];
    }

    private function cashflowReport(array $filters): array
    {
        $transactions = AccountingTransaction::query()
            ->with(['account', 'partner', 'document', 'creator'])
            ->when($filters['from'], fn ($query) => $query->whereDate('transaction_date', '>=', $filters['from']))
            ->when($filters['to'], fn ($query) => $query->whereDate('transaction_date', '<=', $filters['to']))
            ->latest('transaction_date')
            ->latest('id')
            ->get();

        $income = (int) $transactions->where('direction', 'receipt')->sum('amount');
        $expense = (int) $transactions->where('direction', 'payment')->sum('amount');

        return [
            'items' => $transactions,
            'byDate' => $transactions
                ->groupBy(fn (AccountingTransaction $item) => optional($item->transaction_date)->format('Y-m-d') ?: 'unknown')
                ->map(fn ($rows, $date) => [
                    'date' => $date,
                    'income' => (int) $rows->where('direction', 'receipt')->sum('amount'),
                    'expense' => (int) $rows->where('direction', 'payment')->sum('amount'),
                    'count' => $rows->count(),
                ])
                ->sortKeysDesc()
                ->values(),
            'byCategory' => $transactions
                ->groupBy(fn (AccountingTransaction $item) => $item->category ?: __('ui.reports.other'))
                ->map(fn ($rows, $category) => [
                    'category' => $category,
                    'income' => (int) $rows->where('direction', 'receipt')->sum('amount'),
                    'expense' => (int) $rows->where('direction', 'payment')->sum('amount'),
                ])
                ->values(),
            'summary' => [
                'income' => $income,
                'expense' => $expense,
                'balance' => $income - $expense,
                'count' => $transactions->count(),
            ],
        ];
    }

    private function warrantyReport(array $filters): array
    {
        $cases = WarrantyCase::query()
            ->with(['product.category.parent.parent', 'items.product.category.parent.parent', 'items.serialNumber', 'customer', 'assignee', 'serialNumber'])
            ->when($filters['from'], fn ($query) => $query->whereDate('received_date', '>=', $filters['from']))
            ->when($filters['to'], fn ($query) => $query->whereDate('received_date', '<=', $filters['to']))
            ->when($filters['status'], fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['service_type'], fn ($query) => $query->where('service_type', $filters['service_type']))
            ->latest('received_date')
            ->latest('id')
            ->get();

        return [
            'items' => $cases,
            'byStatus' => $cases
                ->groupBy('status')
                ->map(fn ($rows, $status) => [
                    'status' => $status,
                    'label' => $this->warrantyStatusLabels()[$status] ?? $status,
                    'count' => $rows->count(),
                ])
                ->values(),
            'byType' => $cases
                ->groupBy('service_type')
                ->map(fn ($rows, $serviceType) => [
                    'service_type' => $serviceType,
                    'label' => $this->serviceTypeLabels()[$serviceType] ?? $serviceType,
                    'count' => $rows->count(),
                ])
                ->values(),
            'summary' => [
                'count' => $cases->count(),
                'open' => $cases->whereNotIn('status', ['completed', 'rejected'])->count(),
                'completed' => $cases->where('status', 'completed')->count(),
                'rejected' => $cases->where('status', 'rejected')->count(),
            ],
        ];
    }

    private function filters(Request $request): array
    {
        return [
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
            'warehouse_id' => $request->filled('warehouse_id') ? (int) $request->query('warehouse_id') : null,
            'category_id' => $request->filled('category_id') ? (int) $request->query('category_id') : null,
            'status' => $request->query('status'),
            'service_type' => $request->query('service_type'),
        ];
    }

    private function date(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveType(string $type): string
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        return $type;
    }

    private function authorizeReport(string $type, string $action = 'view'): void
    {
        $user = auth()->user();

        if (! $user) {
            abort(403, __('ui.errors.forbidden'));
        }

        if ($type === 'cashflow') {
            abort_unless(config('inventory.accounting_enabled'), 404);
        }

        if ($type === 'warranty') {
            abort_unless(config('inventory.warranty_management_enabled'), 404);
        }

        if ($type === 'inventory' && $user->isSalesProfile()) {
            abort(403, __('ui.errors.forbidden'));
        }

        if ($type === 'cashflow') {
            abort_unless($action === 'view' ? $user->canDo('accounting', 'view') : $user->canDo('accounting', 'export'), 403, __('ui.errors.forbidden'));
            return;
        }

        if ($type === 'warranty') {
            abort_unless($action === 'view' ? $user->canDo('warranty_cases', 'view') : $user->canDo('warranty_cases', 'print'), 403, __('ui.errors.forbidden'));
            return;
        }

        if ($user->canDo('reports', $action)) {
            return;
        }

        if ($type === 'inventory' && ($action === 'view' ? $user->canDo('inventory', 'view') : $user->canDo('inventory', 'export'))) {
            return;
        }

        abort(403, __('ui.errors.forbidden'));
    }

    private function reportTypes(): array
    {
        $types = [
            'inventory' => __('ui.reports.inventory'),
            'cashflow' => __('ui.reports.cashflow'),
            'warranty' => __('ui.reports.warranty'),
        ];

        $user = auth()->user();
        if ($user?->isSalesProfile() || ! ($user?->canDo('reports', 'view') || $user?->canDo('inventory', 'view'))) {
            unset($types['inventory']);
        }

        if (! config('inventory.accounting_enabled') || ! $user?->canDo('accounting', 'view')) {
            unset($types['cashflow']);
        }

        if (! config('inventory.warranty_management_enabled') || ! $user?->canDo('warranty_cases', 'view')) {
            unset($types['warranty']);
        }

        return $types;
    }

    private function perPage(int $value): int
    {
        return in_array($value, [10, 20, 50, 100], true) ? $value : 20;
    }

    private function warrantyStatusLabels(): array
    {
        return [
            'received' => __('ui.reports.status_received'),
            'checking' => __('ui.reports.status_checking'),
            'sent_provider' => __('ui.reports.status_sent_provider'),
            'provider_processing' => __('ui.reports.status_provider_processing'),
            'ready_return' => __('ui.reports.status_ready_return'),
            'completed' => __('ui.reports.status_completed'),
            'rejected' => __('ui.reports.status_rejected'),
        ];
    }

    private function serviceTypeLabels(): array
    {
        return [
            'warranty' => __('ui.reports.service_warranty'),
            'repair_service' => __('ui.reports.service_repair'),
            // Legacy records created before the explicit repair_service code remain readable.
            'service' => __('ui.reports.service_repair'),
        ];
    }
}
