<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SerialBatch;
use App\Models\SerialNumber;
use App\Models\Warehouse;
use App\Services\ActivityLogger;
use App\Services\Barcode39;
use App\Services\SerialGenerator;
use App\Support\Pagination;
use App\Support\SerialUniqueness;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SerialToolController extends Controller
{
    public function index(Request $request)
    {
        $this->cleanupStalePendingBatches();
        $targets = [];
        $warehouses = Warehouse::query()->where('active', true)->orderByDesc('is_default')->orderBy('name')->get();
        foreach (Product::query()->with('unit')->orderBy('name')->get() as $product) {
            foreach ($warehouses as $warehouse) {
                $required = max(0, $product->stockInWarehouse($warehouse->id) * max(1, (int) $product->unit->serial_factor));
                $assigned = $product->serialNumbers()->where('warehouse_id', $warehouse->id)->whereIn('status', ['available', 'sold', 'in_use'])->count();
                $missing = max(0, $required - $assigned);
                if ($missing > 0) {
                    $targets[] = ['product' => $product, 'warehouse' => $warehouse, 'missing' => $missing];
                }
            }
        }

        return view('serials.index', [
            'targets' => $targets,
            'batches' => SerialBatch::query()->assigned()->with(['product', 'creator'])->latest()->paginate(Pagination::perPage($request))->withQueryString(),
        ]);
    }

    public function store(Request $request, SerialGenerator $generator)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'condition' => ['required', 'in:new,used'],
            'label_type' => ['required', 'in:qr,barcode'],
            'label_size' => ['required', 'in:small,medium,large'],
        ]);

        $data['manufacturer_warranty_provider'] = null;
        $data['manufacturer_warranty_until'] = null;

        $product = Product::query()->with('unit')->findOrFail($data['product_id']);
        $serials = $generator->generate($product, (int) $data['quantity']);
        $warehouseId = (int) $data['warehouse_id'];

        try {
            $batch = DB::transaction(function () use ($product, $data, $serials, $warehouseId) {
                $batch = SerialBatch::query()->create([
                    'product_id' => $product->id,
                    'created_by' => auth()->id(),
                    'label_type' => $data['label_type'],
                    'label_size' => $data['label_size'],
                    'quantity' => count($serials),
                    'assigned_to_stock' => true,
                    'serials' => $serials,
                ]);
                foreach ($serials as $serial) {
                    SerialNumber::query()->create([
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouseId,
                        'serial' => $serial,
                        'condition' => $data['condition'],
                        'status' => 'available',
                        'manufacturer_warranty_provider' => $data['manufacturer_warranty_provider'] ?? null,
                        'manufacturer_warranty_until' => $data['manufacturer_warranty_until'] ?? null,
                        'received_at' => now(),
                    ]);
                }

                return $batch;
            });
        } catch (QueryException $exception) {
            if (SerialUniqueness::isConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'quantity' => __('ui.serial_tools.serial_conflict_retry'),
                ]);
            }

            throw $exception;
        }
        ActivityLogger::record('serial_batch.created', $batch, null, $batch->toArray());

        return redirect()->route('serials.print', $batch)->with('success', __('ui.serials.created', ['count' => count($serials)]));
    }

    public function quickPurchase(Request $request, SerialGenerator $generator): JsonResponse
    {
        $this->cleanupStalePendingBatches();
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'label_type' => ['nullable', 'in:qr,barcode'],
            'label_size' => ['nullable', 'in:small,medium,large'],
        ]);

        $product = Product::query()->with('unit')->findOrFail($data['product_id']);
        $serials = $generator->generateLoose($product, (int) $data['quantity']);
        $batch = SerialBatch::query()->create([
            'product_id' => $product->id,
            'created_by' => auth()->id(),
            'label_type' => $data['label_type'] ?? 'qr',
            'label_size' => $data['label_size'] ?? 'medium',
            'quantity' => count($serials),
            'assigned_to_stock' => false,
            'serials' => $serials,
        ]);
        ActivityLogger::record('serial_batch.quick_purchase_created', $batch, null, $batch->toArray());

        return response()->json([
            'serials' => $serials,
            'batch_id' => $batch->id,
            'print_url' => route('serials.print', $batch),
        ], 201);
    }

    public function discardQuickPurchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'batch_ids' => ['nullable', 'array'],
            'batch_ids.*' => ['integer'],
        ]);

        $ids = collect($data['batch_ids'] ?? [])->filter()->unique()->values();
        if ($ids->isNotEmpty()) {
            SerialBatch::query()
                ->pending()
                ->where('created_by', auth()->id())
                ->whereIn('id', $ids)
                ->delete();
        }

        return response()->json(['ok' => true]);
    }

    public function print(Request $request, SerialBatch $batch, Barcode39 $barcode)
    {
        $batch->load('product');
        $labels = [];
        $labelSize = (string) $request->query('size', $batch->label_size ?: 'medium');
        if (!in_array($labelSize, ['small', 'medium', 'large'], true)) {
            $labelSize = 'medium';
        }
        $labelType = (string) $request->query('type', $batch->label_type);
        if (!in_array($labelType, ['qr', 'barcode'], true)) {
            $labelType = $batch->label_type === 'qr' ? 'qr' : 'barcode';
        }

        $qrWriter = new Writer(new ImageRenderer(new RendererStyle(256, 4), new SvgImageBackEnd()));
        foreach ($batch->serials as $serial) {
            $labels[] = [
                'serial' => $serial,
                'svg' => $labelType === 'qr' ? $qrWriter->writeString($serial) : $barcode->svg($serial, 40),
            ];
        }

        return view('serials.print', compact('batch', 'labels', 'labelSize', 'labelType'));
    }

    private function cleanupStalePendingBatches(): void
    {
        SerialBatch::query()
            ->pending()
            ->where('created_at', '<', now()->subDay())
            ->delete();
    }
}
