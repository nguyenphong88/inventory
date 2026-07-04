<?php

namespace App\Http\Controllers;

use App\Models\DocumentItem;
use App\Models\EquipmentUsage;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Support\Pagination;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const MAX_OPENING_QUANTITY = 1000;
    private const MAX_MONEY = 999999999999;

    public function index(Request $request): View
    {
        $query = Product::query()->with(['category.parent', 'unit']);
        if ($term = trim((string) $request->query('q'))) {
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"));
        }

        return view('products.index', [
            'products' => $query->orderBy('name')->paginate(Pagination::perPage($request))->withQueryString(),
            'suggestions' => Product::query()->orderBy('name')->get(['name', 'sku']),
            'categories' => ProductCategory::treeOptions()->pluck('tree_label', 'id'),
            'units' => Unit::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product());
    }

    public function edit(Product $product): View
    {
        return $this->form($product);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->persist($request, new Product());
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        return $this->persist($request, $product);
    }

    public function quickStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:products,name'],
            'sku' => ['nullable', 'string', 'max:120', 'unique:products,sku'],
            'product_category_id' => ['required', 'exists:product_categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
        ], [
            'sku.unique' => 'SKU đã tồn tại. Vui lòng nhập SKU khác hoặc để trống để hệ thống tự tạo.',
        ]);
        $data['sku'] = trim((string) ($data['sku'] ?? '')) ?: $this->nextSku();

        $product = Product::query()->create([
            ...$data,
        ])->load(['category.parent', 'unit']);

        ActivityLogger::record('product.quick_created', $product, null, $product->toArray());

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => $product->category?->display_name ?: '-',
            'unit' => $product->unit?->name ?: '-',
        ], 201);
    }

    public function openingStock(): View
    {
        return view('products.opening-stock', [
            'products' => Product::query()->with(['category.parent', 'unit'])->orderBy('name')->get(),
            'warehouses' => Warehouse::query()->where('active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'openingMovements' => StockMovement::query()
                ->with(['product.category.parent', 'warehouse', 'user'])
                ->where('type', 'opening')
                ->latest()
                ->limit(50)
                ->get(),
        ]);
    }

    public function storeOpeningStock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.product_id' => ['required', 'exists:products,id'],
            'rows.*.warehouse_id' => [config('inventory.warehouses_enabled') ? 'required' : 'nullable', 'exists:warehouses,id'],
            'rows.*.quantity' => ['required', 'integer', 'min:1', 'max:' . self::MAX_OPENING_QUANTITY],
            'rows.*.unit_cost' => ['nullable', 'integer', 'min:0', 'max:' . self::MAX_MONEY],
            'rows.*.condition' => ['nullable', 'in:new,used'],
            'rows.*.manufacturer_warranty_provider' => ['nullable', 'string', 'max:255'],
            'rows.*.manufacturer_warranty_until' => ['nullable', 'date_format:d/m/Y'],
            'rows.*.manufacturer_warranties' => ['nullable', 'string'],
            'rows.*.serials' => ['nullable', 'string'],
            'rows.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            foreach ($data['rows'] as $index => $row) {
                $product = Product::query()->with('unit')->lockForUpdate()->findOrFail($row['product_id']);
                $quantity = (int) $row['quantity'];
                $condition = config('inventory.used_goods_enabled') ? ($row['condition'] ?? 'new') : 'new';
                $warehouseId = config('inventory.warehouses_enabled') ? (int) $row['warehouse_id'] : Warehouse::defaultId();
                $serialRows = $this->openingSerialRows((string) ($row['serials'] ?? ''), $condition, $row, $index + 1);
                $required = $quantity * max(1, (int) $product->unit->serial_factor);

                if (count($serialRows) > $required) {
                    throw ValidationException::withMessages(['rows' => 'Dòng ' . ($index + 1) . ": số lượng {$quantity} chỉ cho phép tối đa {$required} serial."]);
                }
                $serials = array_column($serialRows, 'serial');
                if (count($serials) !== count(array_unique($serials))) {
                    throw ValidationException::withMessages(['rows' => 'Dòng ' . ($index + 1) . ': có serial bị trùng trong danh sách.']);
                }
                $existing = SerialNumber::query()->whereIn('serial', $serials)->pluck('serial')->all();
                if ($existing) {
                    throw ValidationException::withMessages(['rows' => 'Dòng ' . ($index + 1) . ': serial đã tồn tại trong hệ thống: ' . implode(', ', $existing)]);
                }

                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'user_id' => $request->user()->id,
                    'type' => 'opening',
                    'condition' => $condition,
                    'quantity_delta' => $quantity,
                    'unit_cost' => (int) ($row['unit_cost'] ?? 0),
                    'reference' => trim((string) ($row['note'] ?? '')) ?: 'OPENING-' . $product->id,
                ]);

                foreach ($serialRows as $serialRow) {
                    SerialNumber::query()->create([
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouseId,
                        'serial' => $serialRow['serial'],
                        'condition' => $condition,
                        'status' => 'available',
                        'manufacturer_warranty_provider' => $serialRow['provider'],
                        'manufacturer_warranty_until' => $serialRow['until'],
                        'received_at' => now(),
                    ]);
                }
            }
        });

        return redirect()->route('inventory.index')->with('success', 'Đã nhập tồn kho đầu kỳ.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $hasDocumentHistory = DocumentItem::query()->where('product_id', $product->id)->exists()
            || $product->stockMovements()->where(fn ($query) => $query->where('type', '!=', 'opening')->orWhereNotNull('document_id'))->exists()
            || $product->serialNumbers()->where(fn ($query) => $query->whereNotNull('source_document_item_id')->orWhereNotNull('sale_document_item_id'))->exists();
        if ($hasDocumentHistory) {
            return back()->withErrors(['delete' => 'Không thể xóa sản phẩm đã phát sinh phiếu mua/bán hoặc giao dịch kho.']);
        }
        if (WarehouseTransfer::query()->where('product_id', $product->id)->exists()) {
            return back()->withErrors(['delete' => 'Không thể xóa sản phẩm đã có lịch sử chuyển kho.']);
        }
        if (EquipmentUsage::query()->where('product_id', $product->id)->exists()) {
            return back()->withErrors(['delete' => 'Không thể xóa sản phẩm đã có lịch sử vật tư sử dụng.']);
        }
        if ($product->serialNumbers()->where('status', '!=', 'available')->exists()) {
            return back()->withErrors(['delete' => 'Không thể xóa vì có serial không còn ở trạng thái tồn kho.']);
        }

        $before = $product->toArray() + [
            'removed_opening_stock' => $product->stock_quantity,
            'removed_serial_count' => $product->serialNumbers()->count(),
        ];
        DB::transaction(fn () => $product->delete());
        ActivityLogger::record('product.deleted', $product, $before, null);

        return back()->with('success', 'Đã xóa sản phẩm cùng tồn đầu, serial và bảng giá chưa phát sinh giao dịch.');
    }

    private function form(Product $product): View
    {
        return view('products.form', [
            'product' => $product,
            'categories' => ProductCategory::treeOptions()->pluck('tree_label', 'id'),
            'units' => Unit::pluck('name', 'id'),
            'unitFactors' => Unit::pluck('serial_factor', 'id'),
            'assignedSerialCount' => $product->exists ? $product->serialNumbers()->count() : 0,
            'availableSerialCount' => $product->exists ? $product->serialNumbers()->where('status', 'available')->count() : 0,
        ]);
    }

    private function persist(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'max:255', Rule::unique('products')->ignore($product)],
            'sku' => ['nullable', 'max:120', Rule::unique('products')->ignore($product)],
            'product_category_id' => ['required', 'exists:product_categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'description' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $product, $data): void {
            $before = $product->exists ? $product->toArray() : null;
            $data['sku'] = $data['sku'] ?: $this->nextSku();
            $product->fill($data)->save();
            $this->storeLegacyOpeningStockIfPresent($request, $product);
            ActivityLogger::record($before ? 'product.updated' : 'product.created', $product, $before, $product->fresh()->toArray());
        });

        return redirect()->route('products.index')->with('success', 'Đã lưu sản phẩm. Nếu cần nhập tồn đầu kỳ, dùng nút Nhập tồn kho.');
    }

    private function nextSku(): string
    {
        do {
            $sku = 'SP-' . now()->format('Ymd') . '-' . random_int(1000, 9999);
        } while (Product::query()->where('sku', $sku)->exists());

        return $sku;
    }

    private function openingSerialRows(string $payload, string $condition, array $row, int $line): array
    {
        $defaultProvider = trim((string) ($row['manufacturer_warranty_provider'] ?? ''));
        $defaultUntil = trim((string) ($row['manufacturer_warranty_until'] ?? ''));
        $perSerial = [];
        if (filled($row['manufacturer_warranties'] ?? null)) {
            $decoded = json_decode((string) $row['manufacturer_warranties'], true);
            if (! is_array($decoded)) {
                throw ValidationException::withMessages(['rows' => "Dòng {$line}: dữ liệu bảo hành theo serial không hợp lệ."]);
            }
            foreach ($decoded as $serial => $metadata) {
                if (! is_array($metadata)) {
                    continue;
                }
                $perSerial[trim((string) $serial)] = [
                    'provider' => trim((string) ($metadata['provider'] ?? '')),
                    'until' => trim((string) ($metadata['until'] ?? '')),
                ];
            }
        }
        if ($condition !== 'used') {
            $defaultProvider = $defaultUntil = '';
            $perSerial = [];
        }

        $rows = [];
        foreach (preg_split('/[\r\n]+/', $payload) ?: [] as $rawLine) {
            $rawLine = trim($rawLine);
            if ($rawLine === '') continue;
            [$serial, $provider, $until] = array_pad(array_map('trim', preg_split('/[|;]/', $rawLine, 3) ?: []), 3, '');
            if ($serial === '') continue;
            if (isset($perSerial[$serial])) {
                $provider = $perSerial[$serial]['provider'] ?: $provider;
                $until = $perSerial[$serial]['until'] ?: $until;
            }
            $provider = $provider ?: $defaultProvider;
            $until = $until ?: $defaultUntil;
            $date = null;
            if ($provider === '' || $until === '') {
                if ($provider !== '' || $until !== '') {
                    throw ValidationException::withMessages(['rows' => "Dòng {$line}, serial {$serial}: cần nhập đủ Hãng/NPP và ngày còn bảo hành."]);
                }
            } else {
                $date = Carbon::createFromFormat('d/m/Y', $until);
                if (! $date->isFuture()) {
                    throw ValidationException::withMessages(['rows' => "Dòng {$line}, serial {$serial}: ngày bảo hành Hãng/NPP phải lớn hơn hôm nay."]);
                }
            }
            $rows[] = ['serial' => $serial, 'provider' => $provider ?: null, 'until' => $date?->toDateString()];
        }

        return $rows;
    }

    private function storeLegacyOpeningStockIfPresent(Request $request, Product $product): void
    {
        if (! $request->filled('opening_stock')) {
            return;
        }

        $quantity = (int) $request->input('opening_stock', 0);
        if ($quantity <= 0) {
            return;
        }

        $product->loadMissing('unit');
        $condition = config('inventory.used_goods_enabled') ? (string) $request->input('opening_condition', 'new') : 'new';
        $warehouseId = config('inventory.warehouses_enabled')
            ? (int) $request->input('opening_warehouse_id')
            : Warehouse::defaultId();
        $warehouseId = $warehouseId ?: Warehouse::defaultId();

        $serialRows = $this->openingSerialRows((string) $request->input('opening_serials', ''), $condition, [
            'manufacturer_warranty_provider' => $request->input('opening_manufacturer_warranty_provider', ''),
            'manufacturer_warranty_until' => $request->input('opening_manufacturer_warranty_until', ''),
            'manufacturer_warranties' => $request->input('opening_serial_warranties', ''),
        ], 1);
        $required = $quantity * max(1, (int) $product->unit?->serial_factor);

        if (count($serialRows) > $required) {
            throw ValidationException::withMessages(['opening_serials' => "Tồn đầu {$quantity} chỉ cho phép tối đa {$required} serial."]);
        }

        $serials = array_column($serialRows, 'serial');
        if (count($serials) !== count(array_unique($serials))) {
            throw ValidationException::withMessages(['opening_serials' => 'Có serial bị trùng trong danh sách tồn đầu.']);
        }

        $existing = $serials ? SerialNumber::query()->whereIn('serial', $serials)->pluck('serial')->all() : [];
        if ($existing) {
            throw ValidationException::withMessages(['opening_serials' => 'Serial đã tồn tại trong hệ thống: ' . implode(', ', $existing)]);
        }

        StockMovement::query()->create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouseId,
            'user_id' => $request->user()->id,
            'type' => 'opening',
            'condition' => $condition,
            'quantity_delta' => $quantity,
            'unit_cost' => 0,
            'reference' => 'OPENING-' . $product->id,
        ]);

        foreach ($serialRows as $serialRow) {
            SerialNumber::query()->create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouseId,
                'serial' => $serialRow['serial'],
                'condition' => $condition,
                'status' => 'available',
                'manufacturer_warranty_provider' => $serialRow['provider'],
                'manufacturer_warranty_until' => $serialRow['until'],
                'received_at' => now(),
            ]);
        }
    }
}
