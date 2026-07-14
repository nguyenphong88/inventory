<?php

namespace App\Http\Controllers;

use App\Models\ManagedFile;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPrice;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\ActivityLogger;
use App\Services\FileSecurity;
use App\Support\SerialUniqueness;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\Response;

class ProductImportController extends Controller
{
    private const MAX_OPENING_QUANTITY = 200;
    private const MAX_MONEY = 999999999;

    public function index(): View
    {
        return view('products.import', [
            'headers' => session('import_headers', []),
            'preview' => session('import_preview', []),
            'path' => session('import_path'),
        ]);
    }

    public function preview(Request $request, FileSecurity $security): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480']]);
        $file = $request->file('file');
        $extension = $security->importFile($file, 'file');
        $name = uniqid('products-', true) . '.' . $extension;
        $path = 'uploads/imports/' . $name;
        File::ensureDirectoryExists(public_path('uploads/imports'));
        $file->move(public_path('uploads/imports'), $name);

        ManagedFile::query()->create([
            'uploaded_by' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $name,
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => (int) filesize(public_path($path)),
            'category' => 'import',
        ]);

        $rows = IOFactory::load(public_path($path))->getActiveSheet()->toArray(null, true, true, false);
        if (count($rows) < 2) {
            @unlink(public_path($path));
            ManagedFile::query()->where('path', $path)->delete();
            throw ValidationException::withMessages(['file' => __('ui.imports.empty_file')]);
        }

        session([
            'import_path' => $path,
            'import_headers' => array_map(fn ($value) => (string) $value, $rows[0]),
            'import_preview' => array_slice($rows, 1, 5),
        ]);

        return redirect()->route('products.import');
    }

    public function store(Request $request): RedirectResponse
    {
        $path = session('import_path');
        if (! $path || ! is_file(public_path($path))) {
            return back()->withErrors(['file' => __('ui.imports.expired_file')]);
        }

        $map = $request->validate([
            'name_col' => ['required', 'integer', 'min:0'],
            'sku_col' => ['nullable', 'integer', 'min:0'],
            'category_col' => ['nullable', 'integer', 'min:0'],
            'unit_col' => ['nullable', 'integer', 'min:0'],
            'stock_col' => ['nullable', 'integer', 'min:0'],
            'serial_col' => ['nullable', 'integer', 'min:0'],
            'condition_col' => ['nullable', 'integer', 'min:0'],
            'default_condition' => [config('inventory.used_goods_enabled') ? 'required' : 'nullable', 'in:new,used'],
            'buy_col' => ['nullable', 'integer', 'min:0'],
            'sale_col' => ['nullable', 'integer', 'min:0'],
            'description_col' => ['nullable', 'integer', 'min:0'],
        ]);

        $rows = IOFactory::load(public_path($path))->getActiveSheet()->toArray(null, true, true, false);
        array_shift($rows);
        $groups = $this->groupRows($rows, $map);
        $created = 0;
        $updated = 0;

        try {
            DB::transaction(function () use ($groups, &$created, &$updated): void {
                foreach ($groups as $group) {
                    $product = $this->findOrCreateProduct($group);
                    $product->wasRecentlyCreated ? $created++ : $updated++;
                    $this->applyOpeningStock($product, $group);
                    $this->applyPrices($product, $group);
                    ActivityLogger::record('product.imported', $product, null, $product->fresh()->toArray());
                }
            });
        } catch (QueryException $exception) {
            if (SerialUniqueness::isConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'import' => __('ui.imports.serial_conflict_retry'),
                ]);
            }

            throw $exception;
        }

        session()->forget(['import_path', 'import_headers', 'import_preview']);

        return redirect()->route('products.index')->with('success', __('ui.imports.success', [
            'created' => $created,
            'updated' => $updated,
        ]));
    }

    public function template(): Response
    {
        $csv = "\xEF\xBB\xBF" . __('ui.imports.template_header') . "\n";
        $csv .= __('ui.imports.template_row_with_stock') . "\n";
        $csv .= __('ui.imports.template_row_same_product') . "\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="mau-import-san-pham.csv"',
        ]);
    }

    private function groupRows(array $rows, array $map): array
    {
        $groups = [];
        foreach ($rows as $line => $row) {
            $name = trim((string) ($row[$map['name_col']] ?? ''));
            if ($name === '') {
                continue;
            }

            $sku = isset($map['sku_col']) ? trim((string) ($row[$map['sku_col']] ?? '')) : '';
            $key = mb_strtolower($sku !== '' ? 'sku:' . $sku : 'name:' . $name);
            $unitName = isset($map['unit_col']) ? trim((string) ($row[$map['unit_col']] ?? '')) : '';
            $stock = isset($map['stock_col']) ? (int) preg_replace('/[^\d-]/', '', (string) ($row[$map['stock_col']] ?? 0)) : 0;

            if ($stock < 0) {
                throw ValidationException::withMessages(['import' => __('ui.imports.negative_stock', ['line' => $line + 2])]);
            }
            if ($stock > self::MAX_OPENING_QUANTITY) {
                throw ValidationException::withMessages(['import' => 'Số lượng tại dòng '.($line + 2).' không được vượt quá 200.']);
            }

            $serials = isset($map['serial_col'])
                ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', (string) ($row[$map['serial_col']] ?? '')) ?: [])))
                : [];
            $condition = 'new';
            if (config('inventory.used_goods_enabled')) {
                $rawCondition = isset($map['condition_col']) ? trim((string) ($row[$map['condition_col']] ?? '')) : '';
                $condition = $rawCondition === '' ? $map['default_condition'] : $this->condition($rawCondition, $line + 2);
            }

            $categoryName = isset($map['category_col']) ? trim((string) ($row[$map['category_col']] ?? '')) : '';
            $description = isset($map['description_col']) ? trim((string) ($row[$map['description_col']] ?? '')) : '';
            $buyPrice = isset($map['buy_col']) ? $this->money($row[$map['buy_col']] ?? 0) : 0;
            $salePrice = isset($map['sale_col']) ? $this->money($row[$map['sale_col']] ?? 0) : 0;

            if ($buyPrice > self::MAX_MONEY || $salePrice > self::MAX_MONEY) {
                throw ValidationException::withMessages(['import' => 'Giá mua và giá bán tại dòng '.($line + 2).' không được vượt quá 999.999.999.']);
            }

            $groups[$key] ??= [
                'name' => $name,
                'sku' => $sku,
                'category' => $categoryName,
                'unit' => $unitName ?: __('ui.imports.default_unit'),
                'description' => $description,
                'condition' => $condition,
                'stock' => 0,
                'serials' => [],
                'buy_price' => $buyPrice,
                'sale_price' => $salePrice,
            ];

            $groups[$key]['stock'] += $stock > 0 ? $stock : count($serials);
            $groups[$key]['serials'] = array_merge($groups[$key]['serials'], $serials);
            $groups[$key]['buy_price'] = $buyPrice ?: $groups[$key]['buy_price'];
            $groups[$key]['sale_price'] = $salePrice ?: $groups[$key]['sale_price'];
        }

        foreach ($groups as $group) {
            if ($group['stock'] > self::MAX_OPENING_QUANTITY) {
                throw ValidationException::withMessages(['import' => 'Tổng số lượng nhập cho sản phẩm "'.$group['name'].'" không được vượt quá 200.']);
            }
            if (SerialUniqueness::hasDuplicates($group['serials'])) {
                throw ValidationException::withMessages(['import' => __('ui.imports.duplicate_serial_file', ['name' => $group['name']])]);
            }
        }

        return array_values($groups);
    }

    private function findOrCreateProduct(array $group): Product
    {
        $categoryId = $this->resolveCategoryId($group['category']);
        $unit = Unit::query()->firstOrCreate(['name' => $group['unit']], ['serial_factor' => 1]);
        $product = $group['sku'] !== ''
            ? Product::query()->where('sku', $group['sku'])->first()
            : Product::query()->where('name', $group['name'])->first();

        if ($product) {
            return $product;
        }

        return Product::query()->create([
            'name' => $group['name'],
            'sku' => $group['sku'] ?: $this->nextSku(),
            'product_category_id' => $categoryId,
            'unit_id' => $unit->id,
            'description' => $group['description'] ?: null,
        ]);
    }

    private function applyOpeningStock(Product $product, array $group): void
    {
        $stock = (int) $group['stock'];
        if ($stock <= 0) {
            return;
        }

        $factor = max(1, (int) $product->unit()->value('serial_factor'));
        $required = $stock * $factor;
        if (count($group['serials']) > $required) {
            throw ValidationException::withMessages(['import' => __('ui.imports.serial_limit', [
                'name' => $product->name,
                'stock' => $stock,
                'required' => $required,
            ])]);
        }

        $existing = SerialNumber::query()
            ->whereIn('serial', $group['serials'])
            ->pluck('serial')
            ->all();
        if ($existing) {
            throw ValidationException::withMessages(['import' => __('ui.imports.duplicate_serial_system', [
                'name' => $product->name,
                'serials' => implode(', ', $existing),
            ])]);
        }

        $warehouseId = Warehouse::defaultId();
        StockMovement::query()->create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouseId,
            'user_id' => auth()->id(),
            'type' => 'opening',
            'condition' => $group['condition'],
            'quantity_delta' => $stock,
            'reference' => 'IMPORT-' . $product->id,
        ]);

        foreach ($group['serials'] as $serial) {
            SerialNumber::query()->create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouseId,
                'serial' => $serial,
                'condition' => $group['condition'],
                'status' => 'available',
                'received_at' => now(),
            ]);
        }
    }

    private function applyPrices(Product $product, array $group): void
    {
        foreach (['buy_price' => 'purchase', 'sale_price' => 'sale'] as $key => $type) {
            if ((int) $group[$key] > 0) {
                ProductPrice::query()->create([
                    'product_id' => $product->id,
                    'type' => $type,
                    'price' => (int) $group[$key],
                    'effective_at' => now(),
                ]);
            }
        }
    }

    private function resolveCategoryId(string $categoryName): ?int
    {
        $categoryName = trim($categoryName);
        if ($categoryName === '') {
            return null;
        }

        $parts = array_values(array_filter(array_map('trim', preg_split('/[>\/\\\\|]+/u', $categoryName))));
        if (count($parts) > 1) {
            $parent = ProductCategory::query()->firstOrCreate(['name' => $parts[0], 'parent_id' => null], ['vat_rate' => 0]);
            $parentId = $parent->id;

            foreach (array_slice($parts, 1) as $part) {
                $parent = ProductCategory::query()->firstOrCreate(['name' => $part, 'parent_id' => $parentId], ['vat_rate' => 0]);
                $parentId = $parent->id;
            }

            return $parentId;
        }

        return ProductCategory::query()->firstOrCreate(['name' => $categoryName], ['vat_rate' => 0])->id;
    }

    private function money(mixed $value): int
    {
        return (int) preg_replace('/\D/', '', (string) $value);
    }

    private function condition(string $value, int $line): string
    {
        $normalized = Str::of($value)->ascii()->lower()->trim()->toString();
        if (in_array($normalized, ['new', 'moi', 'hang moi'], true)) {
            return 'new';
        }
        if (in_array($normalized, ['used', 'cu', 'hang cu', 'secondhand'], true)) {
            return 'used';
        }

        throw ValidationException::withMessages(['import' => __('ui.imports.invalid_condition', ['line' => $line])]);
    }

    private function nextSku(): string
    {
        do {
            $sku = 'SP-' . now()->format('Ymd') . '-' . random_int(1000, 9999);
        } while (Product::query()->where('sku', $sku)->exists());

        return $sku;
    }
}
