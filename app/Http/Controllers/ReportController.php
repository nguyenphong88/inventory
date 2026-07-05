<?php

namespace App\Http\Controllers;

use App\Models\AccountingTransaction;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarrantyCase;
use App\Services\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const TYPES = ['inventory', 'cashflow', 'warranty'];

    public function index(Request $request): View
    {
        $type = $this->resolveType($request->query('type', 'inventory'));
        $this->authorizeReport($type);

        return view('reports.index', $this->reportPayload($request, $type));
    }

    public function print(Request $request, string $type): View
    {
        $type = $this->resolveType($type);
        $this->authorizeReport($type);

        return view('reports.print', $this->reportPayload($request, $type) + ['autoPrint' => true]);
    }

    public function pdf(Request $request, string $type, PdfRenderer $pdf): Response
    {
        $type = $this->resolveType($type);
        $this->authorizeReport($type);

        $html = view('reports.print', $this->reportPayload($request, $type) + ['autoPrint' => false])->render();

        return $pdf->inline($html, 'bao-cao-'.$type.'-'.now()->format('Ymd-His').'.pdf');
    }

    private function reportPayload(Request $request, string $type): array
    {
        $filters = $this->filters($request);

        return [
            'type' => $type,
            'reportTypes' => $this->reportTypes(),
            'filters' => $filters,
            'title' => $this->reportTypes()[$type],
            'generatedAt' => now(),
            'warehouses' => Warehouse::query()->where('active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'statusLabels' => $this->warrantyStatusLabels(),
            'serviceTypeLabels' => $this->serviceTypeLabels(),
            'data' => match ($type) {
                'cashflow' => $this->cashflowReport($filters),
                'warranty' => $this->warrantyReport($filters),
                default => $this->inventoryReport($filters),
            },
        ];
    }

    private function inventoryReport(array $filters): array
    {
        $warehouseId = $filters['warehouse_id'];

        $products = Product::query()
            ->with(['category.parent.parent', 'unit'])
            ->where('active', true)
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
            $category = $product->category?->display_name ?: 'Chưa phân loại';

            return [
                'product' => $product,
                'category' => $category,
                'unit' => $product->unit?->name ?: '-',
                'quantity' => $quantity,
                'serial_count' => $serialCount,
                'unit_cost' => $unitCost,
                'stock_value' => max(0, $quantity) * $unitCost,
            ];
        })->sortByDesc('quantity')->values();

        $categoryTotals = $items
            ->groupBy('category')
            ->map(fn ($rows, $category) => [
                'category' => $category,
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

        $income = (int) $transactions->where('direction', 'in')->sum('amount');
        $expense = (int) $transactions->where('direction', 'out')->sum('amount');

        return [
            'items' => $transactions,
            'byCategory' => $transactions
                ->groupBy(fn (AccountingTransaction $item) => $item->category ?: 'Khác')
                ->map(fn ($rows, $category) => [
                    'category' => $category,
                    'income' => (int) $rows->where('direction', 'in')->sum('amount'),
                    'expense' => (int) $rows->where('direction', 'out')->sum('amount'),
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
            ->with(['product.category.parent.parent', 'customer', 'assignee', 'serialNumber'])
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

    private function authorizeReport(string $type): void
    {
        $user = auth()->user();

        if ($type === 'inventory') {
            return;
        }

        abort_unless($user && $user->isAdmin(), 403);

        if ($type === 'cashflow') {
            abort_unless(config('inventory.accounting_enabled'), 404);
        }

        if ($type === 'warranty') {
            abort_unless(config('inventory.warranty_management_enabled'), 404);
        }
    }

    private function reportTypes(): array
    {
        return [
            'inventory' => 'Báo cáo tồn kho',
            'cashflow' => 'Báo cáo thu chi',
            'warranty' => 'Báo cáo bảo hành',
        ];
    }

    private function warrantyStatusLabels(): array
    {
        return [
            'received' => 'Đã tiếp nhận',
            'checking' => 'Đang kiểm tra',
            'sent_provider' => 'Đã gửi Hãng/NPP',
            'provider_processing' => 'Hãng/NPP đang xử lý',
            'ready_return' => 'Chờ trả khách',
            'completed' => 'Đã hoàn tất',
            'rejected' => 'Từ chối',
        ];
    }

    private function serviceTypeLabels(): array
    {
        return [
            'warranty' => 'Bảo hành',
            'service' => 'Sửa dịch vụ',
        ];
    }
}
