<?php

namespace App\Http\Controllers;

use App\Models\DocumentItem;
use App\Models\EquipmentUsage;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPrice;
use App\Models\SerialBatch;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\VatTax;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Models\WarrantyCase;
use App\Models\WarrantyCaseItem;
use App\Services\ActivityLogger;
use App\Services\ProductImageService;
use App\Support\SerialUniqueness;
use App\Support\Pagination;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    private const MAX_OPENING_QUANTITY = 200;
    private const MAX_MONEY = 999999999;

    public function __construct(private readonly ProductImageService $productImages) {}

    public function index(Request $request): View
    {
        $query = Product::query()->with(['category.parent', 'unit']);
        if ($categoryId = $request->integer('category')) {
            $query->whereIn('product_category_id', ProductCategory::descendantIds($categoryId));
        }
        if ($term = trim((string) $request->query('q'))) {
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"));
        }

        $categoryOptions = ProductCategory::treeOptions();
        $unitOptions = Unit::query()->orderBy('name')->get(['id', 'name', 'serial_factor']);

        return view('products.index', [
            'products' => $query->orderBy('name')->paginate(Pagination::perPage($request))->withQueryString(),
            'suggestions' => Product::query()->orderBy('name')->get(['name', 'sku']),
            'categories' => $categoryOptions->pluck('tree_label', 'id'),
            'units' => $unitOptions->pluck('name', 'id'),
            'productCategoryOptions' => $categoryOptions,
            'unitOptions' => $unitOptions,
            'vatTaxes' => config('inventory.vat_enabled') ? VatTax::query()->where('active', true)->orderBy('rate')->get() : collect(),
            'canQuickCreateCategory' => auth()->user()?->canDo('product_categories', 'create') ?? false,
            'canQuickCreateUnit' => auth()->user()?->canDo('units', 'create') ?? false,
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
            'image' => $this->productImages->rules(),
        ], array_merge($this->productMessages(), $this->productImages->messages()), $this->productAttributes());
        unset($data['image']);
        $data['sku'] = trim((string) ($data['sku'] ?? '')) ?: $this->nextSku();
        $newImagePath = $this->productImages->store($request);
        if ($newImagePath !== null) {
            $data['image_path'] = $newImagePath;
        }

        try {
            $product = Product::query()->create([
                ...$data,
            ])->load(['category.parent', 'unit']);
        } catch (Throwable $exception) {
            $this->productImages->deleteIfUnused($newImagePath);
            if (! $exception instanceof QueryException) {
                throw $exception;
            }
            throw ValidationException::withMessages(['name' => __('ui.products.save_failed')]);
        }

        ActivityLogger::record('product.quick_created', $product, null, $product->toArray());

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => $product->category?->display_name ?: '-',
            'unit' => $product->unit?->name ?: '-',
            ...$this->productImages->responseData($product),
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
        ], $this->openingStockMessages(), $this->openingStockAttributes());

        try {
            DB::transaction(function () use ($request, $data): void {
                $preparedRows = [];
                $rowKeys = [];
                $requestSerials = [];

                foreach ($data['rows'] as $index => $row) {
                    $product = Product::query()->with('unit')->lockForUpdate()->findOrFail($row['product_id']);
                    if (! $product->unit || (int) $product->unit->serial_factor < 1) {
                        throw ValidationException::withMessages(['rows' => __('ui.products.opening_product_unit_missing', ['line' => $index + 1])]);
                    }
                    $quantity = (int) $row['quantity'];
                    $condition = config('inventory.used_goods_enabled') ? ($row['condition'] ?? 'new') : 'new';
                    $warehouseId = config('inventory.warehouses_enabled') ? (int) $row['warehouse_id'] : Warehouse::defaultId();
                    $serialRows = $this->openingSerialRows((string) ($row['serials'] ?? ''), $condition, $row, $index + 1);
                    $required = $quantity * max(1, (int) $product->unit->serial_factor);
                    $rowKey = $product->id.'|'.$warehouseId.'|'.$condition;

                    if (isset($rowKeys[$rowKey])) {
                        throw ValidationException::withMessages(['rows' => 'Dòng '.($index + 1).' trùng sản phẩm, kho và tình trạng với dòng '.$rowKeys[$rowKey].'.']);
                    }
                    $rowKeys[$rowKey] = $index + 1;

                    if ($serialRows && count($serialRows) !== $required) {
                        throw ValidationException::withMessages(['rows' => __('ui.products.opening_line_serial_limit', [
                            'line' => $index + 1,
                            'quantity' => $quantity,
                            'required' => $required,
                        ])]);
                    }
                    $serials = array_column($serialRows, 'serial');
                    if (SerialUniqueness::hasDuplicates($serials)) {
                        throw ValidationException::withMessages(['rows' => __('ui.products.opening_line_duplicate_serial', ['line' => $index + 1])]);
                    }
                    foreach ($serials as $serial) {
                        $normalizedSerial = mb_strtolower(trim((string) $serial), 'UTF-8');
                        if (isset($requestSerials[$normalizedSerial])) {
                            throw ValidationException::withMessages(['rows' => 'Serial number "'.$serial.'" ở dòng '.($index + 1).' đã trùng với dòng '.$requestSerials[$normalizedSerial].'.']);
                        }
                        $requestSerials[$normalizedSerial] = $index + 1;
                    }
                    $existing = SerialNumber::query()->whereIn('serial', $serials)->pluck('serial')->all();
                    if ($existing) {
                        throw ValidationException::withMessages(['rows' => __('ui.products.opening_line_serial_exists', [
                            'line' => $index + 1,
                            'serials' => implode(', ', $existing),
                        ])]);
                    }

                    $preparedRows[] = compact('row', 'product', 'quantity', 'condition', 'warehouseId', 'serialRows');
                }

                foreach ($preparedRows as $prepared) {
                    ['row' => $row, 'product' => $product, 'quantity' => $quantity, 'condition' => $condition, 'warehouseId' => $warehouseId, 'serialRows' => $serialRows] = $prepared;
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
        } catch (QueryException) {
            throw ValidationException::withMessages(['rows' => __('ui.products.opening_save_failed')]);
        }

        return redirect()->route('inventory.index')->with('success', __('ui.products.opening_stock_saved'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $result = DB::transaction(function () use ($product): array {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            if ($locked->serialNumbers()->exists()) {
                return ['error' => __('ui.products.cannot_delete_has_serials')];
            }
            $hasHistory = DocumentItem::query()->where('product_id', $locked->id)->exists()
                || $locked->stockMovements()->exists()
                || WarrantyCase::query()->where('product_id', $locked->id)->exists()
                || WarrantyCaseItem::query()->where('product_id', $locked->id)->exists()
                || SerialBatch::query()->where('product_id', $locked->id)->exists()
                || ProductPrice::query()->where('product_id', $locked->id)->exists();
            if ($hasHistory) {
                return ['error' => __('ui.products.cannot_delete_has_history')];
            }
            if (WarehouseTransfer::query()->where('product_id', $locked->id)->exists()) {
                return ['error' => __('ui.products.cannot_delete_has_transfers')];
            }
            if (EquipmentUsage::query()->where('product_id', $locked->id)->exists()) {
                return ['error' => __('ui.products.cannot_delete_has_equipment')];
            }
            $before = $locked->toArray();
            $locked->delete();

            return ['before' => $before];
        });
        if (isset($result['error'])) {
            return back()->withErrors(['delete' => $result['error']]);
        }
        $before = $result['before'];
        $this->productImages->deleteIfUnused($before['image_path'] ?? null);
        ActivityLogger::record('product.deleted', $product, $before, null);

        return back()->with('success', __('ui.products.deleted'));
    }

    private function form(Product $product): View
    {
        return view('products.form', [
            'product' => $product,
            'categories' => ProductCategory::treeOptions(),
            'units' => Unit::query()->orderBy('name')->get(['id', 'name', 'serial_factor']),
            'canQuickCreateCategory' => auth()->user()?->canDo('product_categories', 'create') ?? false,
            'canQuickCreateUnit' => auth()->user()?->canDo('units', 'create') ?? false,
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
            'image' => $this->productImages->rules(),
            'remove_image' => ['nullable', 'boolean'],
        ], array_merge($this->productMessages(), $this->productImages->messages()), $this->productAttributes());
        unset($data['image'], $data['remove_image']);

        $oldImagePath = $product->image_path;
        $newImagePath = $this->productImages->store($request);
        if ($newImagePath !== null) {
            $data['image_path'] = $newImagePath;
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        try {
            DB::transaction(function () use ($request, $product, $data): void {
                $before = $product->exists ? $product->toArray() : null;
                $data['sku'] = $data['sku'] ?: $this->nextSku();
                $product->fill($data)->save();
                if ($before && $product->wasChanged('product_category_id')) {
                    WarrantyCaseItem::query()->where('product_id', $product->id)->update([
                        'product_category_id' => $product->product_category_id,
                        'updated_at' => now(),
                    ]);
                }
                $this->storeLegacyOpeningStockIfPresent($request, $product);
                ActivityLogger::record($before ? 'product.updated' : 'product.created', $product, $before, $product->fresh()->toArray());
            });
        } catch (Throwable $exception) {
            $this->productImages->deleteIfUnused($newImagePath);
            if (! $exception instanceof QueryException) {
                throw $exception;
            }
            throw ValidationException::withMessages(['name' => __('ui.products.save_failed')]);
        }

        if ($oldImagePath !== $product->image_path) {
            $this->productImages->deleteIfUnused($oldImagePath);
        }

        return redirect()->route('products.index')->with('success', __('ui.products.saved'));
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
                throw ValidationException::withMessages(['rows' => __('ui.products.opening_serial_warranty_invalid', ['line' => $line])]);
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
        foreach (preg_split('/[\r\n,]+/', $payload) ?: [] as $rawLine) {
            $rawLine = trim($rawLine);
            if ($rawLine === '') {
                continue;
            }
            [$serial, $provider, $until] = array_pad(array_map('trim', preg_split('/[|;]/', $rawLine, 3) ?: []), 3, '');
            if ($serial === '') {
                continue;
            }
            if (isset($perSerial[$serial])) {
                $provider = $perSerial[$serial]['provider'] ?: $provider;
                $until = $perSerial[$serial]['until'] ?: $until;
            }
            $provider = $provider ?: $defaultProvider;
            $until = $until ?: $defaultUntil;
            $date = null;
            if ($provider === '' || $until === '') {
                if ($provider !== '' || $until !== '') {
                    throw ValidationException::withMessages(['rows' => __('ui.products.opening_serial_warranty_required', [
                        'line' => $line,
                        'serial' => $serial,
                    ])]);
                }
            } else {
                try {
                    $date = Carbon::createFromFormat('d/m/Y', $until);
                } catch (\Throwable) {
                    throw ValidationException::withMessages(['rows' => __('ui.products.opening_serial_warranty_format', [
                        'line' => $line,
                        'serial' => $serial,
                    ])]);
                }
                if ($date->format('d/m/Y') !== $until) {
                    throw ValidationException::withMessages(['rows' => __('ui.products.opening_serial_warranty_format', [
                        'line' => $line,
                        'serial' => $serial,
                    ])]);
                }
                if (! $date->isFuture()) {
                    throw ValidationException::withMessages(['rows' => __('ui.products.opening_serial_warranty_future', [
                        'line' => $line,
                        'serial' => $serial,
                    ])]);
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
        if ($quantity > self::MAX_OPENING_QUANTITY) {
            throw ValidationException::withMessages([
                'opening_stock' => 'Số lượng nhập tồn không được vượt quá 200.',
            ]);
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
            throw ValidationException::withMessages(['opening_serials' => __('ui.products.legacy_opening_serial_limit', [
                'quantity' => $quantity,
                'required' => $required,
            ])]);
        }

        $serials = array_column($serialRows, 'serial');
        if (SerialUniqueness::hasDuplicates($serials)) {
            throw ValidationException::withMessages(['opening_serials' => __('ui.products.legacy_opening_duplicate_serial')]);
        }

        $existing = $serials ? SerialNumber::query()->whereIn('serial', $serials)->pluck('serial')->all() : [];
        if ($existing) {
            throw ValidationException::withMessages(['opening_serials' => __('ui.products.legacy_opening_serial_exists', ['serials' => implode(', ', $existing)])]);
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

    private function productMessages(): array
    {
        return [
            'name.required' => __('ui.products.validation_name_required'),
            'name.max' => __('ui.products.validation_name_max'),
            'name.unique' => __('ui.products.validation_name_unique'),
            'sku.max' => __('ui.products.validation_sku_max'),
            'sku.unique' => __('ui.products.sku_unique'),
            'product_category_id.required' => __('ui.products.validation_category_required'),
            'product_category_id.exists' => __('ui.products.validation_category_exists'),
            'unit_id.required' => __('ui.products.validation_unit_required'),
            'unit_id.exists' => __('ui.products.validation_unit_exists'),
            'description.string' => __('ui.products.validation_description_string'),
            'remove_image.boolean' => __('product_images.validation_remove'),
        ];
    }

    private function productAttributes(): array
    {
        return [
            'name' => __('ui.products.fields.name'),
            'sku' => __('ui.products.fields.sku'),
            'product_category_id' => __('ui.products.fields.category'),
            'unit_id' => __('ui.products.fields.unit'),
            'description' => __('ui.products.fields.description'),
            'image' => __('product_images.field'),
        ];
    }

    private function openingStockMessages(): array
    {
        return [
            'rows.required' => __('ui.products.validation_opening_rows_required'),
            'rows.array' => __('ui.products.validation_opening_rows_required'),
            'rows.min' => __('ui.products.validation_opening_rows_required'),
            'rows.max' => __('ui.products.validation_opening_rows_max'),
            'rows.*.product_id.required' => __('ui.products.validation_opening_product_required'),
            'rows.*.product_id.exists' => __('ui.products.validation_opening_product_exists'),
            'rows.*.warehouse_id.required' => __('ui.products.validation_opening_warehouse_required'),
            'rows.*.warehouse_id.exists' => __('ui.products.validation_opening_warehouse_exists'),
            'rows.*.quantity.required' => __('ui.products.validation_opening_quantity_required'),
            'rows.*.quantity.integer' => __('ui.products.validation_opening_quantity_integer'),
            'rows.*.quantity.min' => __('ui.products.validation_opening_quantity_min'),
            'rows.*.quantity.max' => 'Số lượng mỗi dòng không được vượt quá 200.',
            'rows.*.unit_cost.integer' => __('ui.products.validation_opening_unit_cost_integer'),
            'rows.*.unit_cost.min' => __('ui.products.validation_opening_unit_cost_min'),
            'rows.*.unit_cost.max' => 'Đơn giá mỗi dòng không được vượt quá 999.999.999.',
            'rows.*.condition.in' => __('ui.products.validation_opening_condition_invalid'),
            'rows.*.manufacturer_warranty_until.date_format' => __('ui.products.validation_opening_warranty_date_format'),
            'rows.*.manufacturer_warranty_provider.max' => __('ui.products.validation_opening_provider_max'),
            'rows.*.note.max' => __('ui.products.validation_opening_note_max'),
        ];
    }

    private function openingStockAttributes(): array
    {
        return [
            'rows' => __('ui.products.opening.title'),
            'rows.*.product_id' => __('ui.products.fields.name'),
            'rows.*.warehouse_id' => __('ui.products.opening.warehouse'),
            'rows.*.quantity' => __('ui.products.opening.quantity'),
            'rows.*.unit_cost' => __('ui.products.opening.unit_cost'),
            'rows.*.condition' => __('ui.products.opening.condition'),
            'rows.*.manufacturer_warranty_provider' => __('ui.products.opening.default_provider'),
            'rows.*.manufacturer_warranty_until' => __('ui.products.opening.warranty_until'),
            'rows.*.serials' => 'Serial number',
            'rows.*.note' => __('ui.products.opening.note'),
        ];
    }
}
