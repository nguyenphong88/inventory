<?php

namespace App\Http\Controllers;

use App\Models\InventoryDocument;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\Unit;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Warranty;
use App\Models\VatTax;
use App\Models\Warehouse;
use App\Services\ActivityLogger;
use App\Services\InventoryService;
use App\Services\PdfRenderer;
use App\Services\ShipmentService;
use App\Services\SalesRevenueService;
use App\Services\VietnameseNumber;
use App\Support\Pagination;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DocumentController extends Controller
{
    public function purchaseIndex(Request $request): View
    {
        return $this->index($request, 'purchase');
    }

    public function saleIndex(Request $request): View
    {
        return $this->index($request, 'sale');
    }

    public function quotationIndex(Request $request): View
    {
        return $this->index($request, 'quotation');
    }

    public function index(Request $request, string $type): View
    {
        $type = $this->validType($type);
        $this->authorizeDocumentAction($type, 'view');
        $user = auth()->user();
        $restrictToOwnDocuments = $user?->isSalesProfile() ?? false;
        $hideFinancials = ! $user?->isAdmin() && $user?->permissionRole() === 'warehouse';
        $query = InventoryDocument::query()
            ->with(['partner', 'creator', 'warehouse'])
            ->where('type', $type);
        if ($hideFinancials) {
            $query->select([
                'id', 'type', 'code', 'document_date', 'partner_id', 'warehouse_id', 'created_by',
                'salesperson_id', 'fulfillment_mode', 'fulfillment_status', 'updated_at',
            ]);
        }
        if ($type === 'sale' && ! $hideFinancials) {
            $query->with(['items', 'commerciallyConfirmedCustomerReturns.items']);
        }
        if ($restrictToOwnDocuments) {
            $type === 'sale'
                ? $query->whereRaw('COALESCE(salesperson_id, created_by) = ?', [$user->id])
                : $query->where('created_by', $user->id);
        }
        if ($term = trim((string) $request->query('q'))) {
            $query->where(fn ($builder) => $builder->where('code', 'like', "%{$term}%")
                ->orWhere('reference', 'like', "%{$term}%")
                ->orWhereHas('partner', fn ($partner) => $partner->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")));
        }
        if ($request->query('status') === 'overdue') {
            $query->whereIn('payment_status', ['unpaid', 'overdue'])->whereDate('due_date', '<=', today());
        } elseif ($request->query('status') === 'unpaid') {
            $query->whereIn('payment_status', ['unpaid', 'overdue']);
        }
        if ($dateFrom = $this->requestDate($request->query('date_from'))) {
            $query->whereDate('document_date', '>=', $dateFrom);
        }
        if ($dateTo = $this->requestDate($request->query('date_to'))) {
            $query->whereDate('document_date', '<=', $dateTo);
        }
        $saleUserStats = collect();
        $selectedSellerId = null;
        if ($type === 'sale') {
            $sellerFilter = $request->validate([
                'created_by' => ['nullable', 'integer', 'exists:users,id'],
                'fulfillment_status' => ['nullable', 'in:pending,picking,ready,returned,fulfilled'],
            ]);
            $selectedSellerId = ! $restrictToOwnDocuments && isset($sellerFilter['created_by'])
                ? (int) $sellerFilter['created_by']
                : null;
            if (! $restrictToOwnDocuments && ! $hideFinancials) {
                $saleUserStats = (clone $query)
                    ->completedFulfillment()
                    ->leftJoin('users', 'users.id', '=', DB::raw('COALESCE(documents.salesperson_id, documents.created_by)'))
                    ->selectRaw('COALESCE(documents.salesperson_id, documents.created_by) as user_id')
                    ->selectRaw('COALESCE(users.name, ?) as user_name', [__('ui.documents.unknown_user')])
                    ->selectRaw('COUNT(*) as document_count')
                    ->selectRaw('COALESCE(SUM(documents.grand_total),0) as total_amount')
                    ->groupBy(DB::raw('COALESCE(documents.salesperson_id, documents.created_by)'), 'users.name')
                    ->orderByDesc('document_count')
                    ->get();
                $returnOffsets = app(SalesRevenueService::class)
                    ->confirmedReturnQuery()
                    ->selectRaw('COALESCE(documents.salesperson_id, documents.created_by) as user_id')
                    ->selectRaw('COALESCE(SUM(inventory_return_items.gross_amount), 0) as total_amount')
                    ->groupBy(DB::raw('COALESCE(documents.salesperson_id, documents.created_by)'))
                    ->pluck('total_amount', 'user_id');
                $saleUserStats->each(function ($stat) use ($returnOffsets): void {
                    $stat->total_amount = (int) $stat->total_amount - (int) ($returnOffsets[$stat->user_id] ?? 0);
                });
            }
            if ($selectedSellerId) {
                $query->whereRaw('COALESCE(documents.salesperson_id, documents.created_by) = ?', [$selectedSellerId]);
            }
            if ($fulfillmentStatus = $sellerFilter['fulfillment_status'] ?? null) {
                $query->where('fulfillment_mode', 'warehouse')
                    ->where('fulfillment_status', $fulfillmentStatus);
            }
        }
        $documents = $query
            ->orderByDesc('document_date')
            ->orderByDesc('code')
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
        $suggestions = InventoryDocument::query()
            ->select(['id', 'type', 'code', 'partner_id'])
            ->with('partner')
            ->where('type', $type)
            ->when($restrictToOwnDocuments && $type === 'sale', fn ($builder) => $builder->whereRaw('COALESCE(salesperson_id, created_by) = ?', [$user->id]))
            ->when($restrictToOwnDocuments && $type !== 'sale', fn ($builder) => $builder->where('created_by', $user->id))
            ->latest('id')
            ->limit(100)
            ->get();

        return view('documents.index', compact('type', 'documents', 'suggestions', 'saleUserStats', 'selectedSellerId', 'restrictToOwnDocuments', 'hideFinancials'));
    }

    public function create(string $type): View
    {
        $type = $this->validType($type);
        $this->abortWarehouseProfileBusinessMutation($type, auth()->user());
        $this->authorizeDocumentAction($type, 'create');
        return view('documents.form', $this->formPayload($type));
    }

    public function serialLookup(Request $request, string $type): JsonResponse
    {
        $type = $this->validType($type);
        $this->authorizeDocumentAction($type, 'create');
        abort_if($type !== 'sale', 404);
        $data = $request->validate([
            'serial' => ['required', 'string', 'max:255'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
        ]);

        $warehouseId = config('inventory.warehouses_enabled')
            ? (int) ($data['warehouse_id'] ?? Warehouse::defaultId())
            : Warehouse::defaultId();
        $serial = SerialNumber::query()
            ->with(['product.category.parent', 'product.unit'])
            ->where('serial', trim($data['serial']))
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'available')
            ->whereDoesntHave('fulfillmentClaims')
            ->first();

        if (! $serial) {
            return response()->json(['found' => false], 404);
        }

        return response()->json([
            'found' => true,
            'product_id' => $serial->product_id,
            'product' => $serial->product?->name,
            'sku' => $serial->product?->sku,
            'category' => $serial->product?->category?->display_name ?: '-',
            'unit' => $serial->product?->unit?->name ?: '-',
            'serial' => $serial->serial,
        ]);
    }

    public function edit(string $type, InventoryDocument $document): View
    {
        $this->guardDocument($type, $document);
        $user = auth()->user();
        $warehouseSale = $type === 'sale' && $document->fulfillment_mode === 'warehouse';
        $warehouseProfile = ! $user?->isAdmin() && $user?->permissionRole() === 'warehouse';
        $canEditBusiness = ! $warehouseProfile && ($user?->canDo($type, 'edit') ?? false);
        $canManageWarehouse = $warehouseSale && ($user?->canDo('warehouse', 'manage') ?? false);
        abort_unless($canEditBusiness || $canManageWarehouse, 403, __('ui.errors.forbidden'));

        $warehouseOperationMode = $canManageWarehouse && (
            ! $canEditBusiness
            || (
                (int) $document->warehouse_assigned_to === (int) $user?->id
                && in_array($document->fulfillment_status, ['picking', 'ready'], true)
            )
        );
        $warehouseCanProcess = $canManageWarehouse
            && (int) $document->warehouse_assigned_to === (int) $user?->id
            && in_array($document->fulfillment_status, ['picking', 'ready'], true);
        if (! $warehouseOperationMode) {
            abort_if(
                $warehouseSale && ! in_array($document->fulfillment_status, ['pending', 'returned'], true),
                409,
                __('ui.warehouse_fulfillment.edit_locked')
            );
        }

        return view('documents.form', [
            ...$this->formPayload($type, $this->loadDocument($document)),
            'warehouseOperationMode' => $warehouseOperationMode,
            'canManageWarehouseFulfillment' => $canManageWarehouse,
            'warehouseCanProcess' => $warehouseCanProcess,
        ]);
    }

    public function store(Request $request, string $type, InventoryService $inventory): RedirectResponse
    {
        $type = $this->validType($type);
        $this->abortWarehouseProfileBusinessMutation($type, $request->user());
        $this->authorizeDocumentAction($type, 'create');
        $document = $this->persistDocument($request, $type, $inventory);

        return $this->afterSave($request, $type, $document, __('ui.documents.saved'));
    }

    public function update(Request $request, string $type, InventoryDocument $document, InventoryService $inventory): RedirectResponse
    {
        $this->guardDocument($type, $document);
        $this->abortWarehouseProfileBusinessMutation($type, $request->user());
        $this->authorizeDocumentAction($type, 'edit');
        $document = $this->persistDocument($request, $type, $inventory, $document);

        return $this->afterSave($request, $type, $document, __('ui.documents.updated'));
    }

    public function show(string $type, InventoryDocument $document): View
    {
        $this->guardDocument($type, $document);
        $user = auth()->user();
        $canViewBusiness = $user?->canDo($type, 'view') ?? false;
        $canViewWarehouse = $type === 'sale'
            && $document->fulfillment_mode === 'warehouse'
            && ($user?->canDo('warehouse', 'view') ?? false);
        $canManageWarehouse = $canViewWarehouse
            && ($user?->canDo('warehouse', 'manage') ?? false);
        abort_unless($canViewBusiness || $canViewWarehouse, 403, __('ui.errors.forbidden'));

        return view('documents.show', [
            'document' => $this->loadDocument($document),
            'type' => $type,
            'warehouseOnlyView' => ! $canViewBusiness && $canViewWarehouse && ! $canManageWarehouse,
        ]);
    }

    public function print(string $type, InventoryDocument $document, VietnameseNumber $words): View
    {
        $this->guardDocument($type, $document);
        $this->authorizeDocumentAction($type, 'print');
        $this->assertCustomerPrintReady($document);
        return view('documents.print', $this->printPayload($type, $document, $words, true));
    }

    public function pdf(string $type, InventoryDocument $document, VietnameseNumber $words, PdfRenderer $pdf)
    {
        $this->guardDocument($type, $document);
        $this->authorizeDocumentAction($type, 'print');
        $this->assertCustomerPrintReady($document);
        try {
            $html = view('documents.print', $this->printPayload($type, $document, $words, false))->render();
            return $pdf->inline($html, strtolower($document->code) . '.pdf');
        } catch (\Throwable $e) {
            report($e);
            return response(__('ui.documents.pdf_failed'), 503, ['Content-Type'=>'text/plain; charset=UTF-8']);
        }
    }

    public function updatePayment(Request $request, string $type, InventoryDocument $document): RedirectResponse
    {
        $this->guardDocument($type, $document);
        abort_if($request->user()?->permissionRole() === 'sales', 403, __('ui.errors.forbidden'));
        $this->abortWarehouseProfileBusinessMutation($type, $request->user());
        $this->authorizeDocumentAction($type, 'edit');
        abort_if($type === 'quotation', 404);
        $this->assertWarehouseFulfillmentCompleted(
            $document,
            __('ui.warehouse_fulfillment.payment_pending')
        );
        if (config('inventory.accounting_enabled')) {
            return redirect()->route('accounting.index', ['document' => $document->id])
                ->with('success', __('ui.documents.accounting_required'));
        }
        $data = $request->validate(['payment_status' => ['required', 'in:paid,unpaid']]);
        $before = $document->toArray();
        $document->update([
            'payment_status' => $data['payment_status'],
            'payment_method' => $data['payment_status'] === 'paid' ? 'paid' : $document->payment_method,
            'due_date' => $data['payment_status'] === 'paid' ? null : $document->due_date,
        ]);
        ActivityLogger::record('document.payment_updated', $document, $before, $document->fresh()->toArray());

        return back()->with('success', __('ui.documents.payment_updated'));
    }

    public function destroy(string $type, InventoryDocument $document, InventoryService $inventory): RedirectResponse
    {
        $this->guardDocument($type, $document);
        $this->abortWarehouseProfileBusinessMutation($type, auth()->user());
        $this->authorizeDocumentAction($type, 'delete');
        if ($document->inventoryReturns()->exists()) {
            throw ValidationException::withMessages([
                'document' => __('ui.documents.return_linked_delete_forbidden'),
            ]);
        }
        $inventory->deleteDocument($document);

        return redirect()->route('documents.index', $type)->with('success', $type === 'quotation' ? __('ui.documents.quotation_deleted') : __('ui.documents.document_deleted'));
    }

    private function validatedDocument(
        Request $request,
        string $type,
        ?InventoryDocument $document = null
    ): array
    {
        $this->normalizeDateInputs($request);
        if ($type === 'sale') {
            $request->merge([
                'fulfillment_mode' => $document?->fulfillment_mode
                    ?? config('inventory.sale_fulfillment_mode', 'direct'),
            ]);
        }
        $warehouseSale = $type === 'sale'
            && $request->input('fulfillment_mode', 'direct') === 'warehouse';
        if (
            $type !== 'quotation'
            && config('inventory.accounting_enabled')
            && $request->input('payment_method') === 'paid'
            && ! $request->filled('payment_channel')
        ) {
            $request->merge(['payment_channel' => 'cash']);
        }

        $data = $request->validate([
            '_items_expected_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            '_shipments_expected_count' => ['nullable', 'integer', 'min:0', 'max:1'],
            '_serial_reservation_token' => ['nullable', 'string', 'min:16', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'fulfillment_mode' => [$type === 'sale' ? 'required' : 'exclude', 'in:direct,warehouse'],
            'partner_id' => ['required', 'exists:partners,id'],
            'salesperson_id' => [$type === 'sale' ? 'nullable' : 'exclude', 'exists:users,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'document_date' => ['required', 'date_format:d/m/Y'],
            'payment_method' => ['required', 'in:paid,debt'],
            'payment_channel' => config('inventory.accounting_enabled') && $type !== 'quotation'
                ? ['nullable', 'required_if:payment_method,paid', 'in:cash,bank']
                : ['nullable'],
            'payment_status' => ['nullable', 'in:paid,unpaid'],
            'debt_days' => ['nullable', 'required_if:payment_method,debt', 'integer', 'min:1', 'max:3650'],
            'validity_days' => [$type === 'quotation' ? 'required' : 'nullable', 'integer', 'min:1', 'max:3650'],
            'reference' => ['nullable', 'string', 'max:100'],
            'shipments' => ['nullable', 'array', 'max:1'],
            'shipments.*.shipping_method_id' => ['nullable', 'exists:shipping_methods,id'],
            'shipments.*.staff_id' => ['nullable', 'exists:users,id'],
            'shipments.*.stage' => ['nullable', 'in:incoming,outgoing,purchase_inbound'],
            'shipments.*.direction' => ['nullable', 'in:incoming,outgoing'],
            'shipments.*.method_name' => ['nullable', 'string', 'max:120'],
            'shipments.*.carrier_name' => ['nullable', 'string', 'max:120'],
            'shipments.*.tracking_code' => ['nullable', 'string', 'max:120'],
            'shipments.*.contact_name' => ['nullable', 'string', 'max:120'],
            'shipments.*.contact_phone' => ['nullable', 'string', 'max:30'],
            'shipments.*.cost' => ['nullable', 'integer', 'min:0'],
            'shipments.*.charge_amount' => ['nullable', 'integer', 'min:0'],
            'shipments.*.payer' => ['nullable', 'in:store,partner,customer,supplier,provider'],
            'shipments.*.status' => ['nullable', 'in:pending,shipping,received,cancelled,lost'],
            'shipments.*.show_on_print' => ['nullable', 'boolean'],
            'shipments.*.note' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1', 'max:1000'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:200'],
            'items.*.serials' => [$type === 'quotation' || $warehouseSale ? 'nullable' : 'required'],
            'items.*.quick_serial_batch_ids' => ['nullable', 'string', 'max:255'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'items.*.warranty_id' => ['nullable', 'exists:warranties,id'],
            'items.*.condition' => [$warehouseSale ? 'required' : 'nullable', 'in:new,used'],
            'items.*.manufacturer_warranty_provider' => ['nullable', 'string', 'max:255'],
            'items.*.manufacturer_warranty_until' => ['nullable', 'date_format:d/m/Y'],
            'items.*.manufacturer_warranties' => ['nullable', 'string'],
            'items.*.show_manufacturer_warranty' => ['nullable', 'boolean'],
            'items.*.vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.vat_tax_id' => ['nullable', 'exists:vat_taxes,id'],
        ], [
            'partner_id.required' => __('ui.documents.validation_partner_required'),
            'partner_id.exists' => __('ui.documents.validation_partner_exists'),
            'salesperson_id.exists' => __('ui.documents.validation_salesperson_exists'),
            'warehouse_id.exists' => __('ui.documents.validation_warehouse_exists'),
            'document_date.required' => __('ui.documents.validation_document_date_required'),
            'document_date.date_format' => __('ui.documents.validation_document_date_format'),
            'payment_method.required' => __('ui.documents.validation_payment_method_required'),
            'payment_channel.required_if' => __('ui.documents.validation_payment_channel_required'),
            'debt_days.required_if' => __('ui.documents.validation_debt_days_required'),
            'validity_days.required' => __('ui.documents.validation_validity_days_required'),
            '_items_expected_count.max' => __('ui.documents.validation_items_max', ['max' => 1000]),
            '_shipments_expected_count.max' => __('ui.documents.validation_shipments_max'),
            'shipments.max' => __('ui.documents.validation_shipments_max'),
            'items.required' => __('ui.documents.validation_items_required'),
            'items.min' => __('ui.documents.validation_items_required'),
            'items.max' => __('ui.documents.validation_items_max', ['max' => 1000]),
            'items.*.product_id.required' => __('ui.documents.validation_item_product_required'),
            'items.*.product_id.exists' => __('ui.documents.validation_item_product_exists'),
            'items.*.quantity.required' => __('ui.documents.validation_item_quantity_required'),
            'items.*.quantity.integer' => __('ui.documents.validation_item_quantity_integer'),
            'items.*.quantity.min' => __('ui.documents.validation_item_quantity_min'),
            'items.*.quantity.max' => __('ui.documents.validation_item_quantity_max'),
            'items.*.serials.required' => __('ui.documents.validation_item_serials_required'),
            'items.*.unit_price.required' => __('ui.documents.validation_item_price_required'),
            'items.*.unit_price.integer' => __('ui.documents.validation_item_price_integer'),
            'items.*.unit_price.min' => __('ui.documents.validation_item_price_min'),
            'items.*.unit_price.max' => __('ui.documents.validation_item_price_max'),
            'items.*.manufacturer_warranty_until.date_format' => __('ui.documents.validation_manufacturer_warranty_format'),
            'items.*.vat_tax_id.exists' => __('ui.documents.validation_vat_exists'),
        ]);

        $expectedItems = (int) ($data['_items_expected_count'] ?? count($data['items'] ?? []));
        $expectedShipments = (int) ($data['_shipments_expected_count'] ?? count($data['shipments'] ?? []));
        unset($data['_items_expected_count'], $data['_shipments_expected_count']);

        if ($expectedItems !== count($data['items'] ?? [])) {
            throw ValidationException::withMessages([
                'items' => __('ui.documents.validation_request_truncated', [
                    'expected' => $expectedItems,
                    'received' => count($data['items'] ?? []),
                ]),
            ]);
        }

        if ($expectedShipments !== count($data['shipments'] ?? [])) {
            throw ValidationException::withMessages([
                'shipments' => __('ui.documents.validation_shipping_request_truncated', [
                    'expected' => $expectedShipments,
                    'received' => count($data['shipments'] ?? []),
                ]),
            ]);
        }

        $data['type'] = $type;
        if ($type === 'sale' && (auth()->user()?->isSalesProfile() ?? false)) {
            $data['salesperson_id'] = auth()->id();
        }
        $data['warehouse_id'] = config('inventory.warehouses_enabled')
            ? (int) ($data['warehouse_id'] ?? Warehouse::defaultId())
            : Warehouse::defaultId();
        $partner = Partner::query()->findOrFail($data['partner_id']);
        $allowedRoles = $type === 'purchase' ? ['supplier', 'both'] : ['customer', 'both'];
        if (! in_array($partner->role, $allowedRoles, true)) {
            return throw \Illuminate\Validation\ValidationException::withMessages([
                'partner_id' => $type === 'purchase' ? __('ui.documents.partner_must_be_supplier') : __('ui.documents.partner_must_be_customer'),
            ]);
        }

        $documentDate = Carbon::createFromFormat('d/m/Y', $data['document_date']);
        $data['document_date'] = $documentDate->toDateString();
        if ($type === 'quotation') {
            $data['salesperson_id'] = null;
            $data['payment_method'] = 'paid';
            $data['payment_channel'] = null;
            $data['payment_status'] = 'paid';
            $data['due_date'] = null;
            $data['valid_until'] = $documentDate->copy()->addDays((int) $data['validity_days'])->toDateString();
        } elseif ($data['payment_method'] === 'debt') {
            if ($type === 'sale') {
                $data['salesperson_id'] = (int) ($data['salesperson_id'] ?? auth()->id());
            }
            $data['payment_channel'] = null;
            $data['payment_status'] = 'unpaid';
            $data['due_date'] = $documentDate->copy()->addDays((int) $data['debt_days'])->toDateString();
        } else {
            if ($type === 'sale') {
                $data['salesperson_id'] = (int) ($data['salesperson_id'] ?? auth()->id());
            }
            $data['payment_status'] = 'paid';
            $data['due_date'] = null;
            $data['payment_channel'] = config('inventory.accounting_enabled') ? $data['payment_channel'] : null;
        }
        unset($data['debt_days'], $data['validity_days']);
        if ($type === 'quotation' || ! config('inventory.shipping_enabled')) {
            $data['shipping_method'] = null;
            $data['shipping_cost'] = 0;
            $data['shipments'] = [];
        } else {
            $data['shipments'] = array_slice(app(ShipmentService::class)->normalize($data['shipments'] ?? []), 0, 1);
            $data['shipping_method'] = collect($data['shipments'])->pluck('method_name')->filter()->join(', ') ?: null;
            $data['shipping_cost'] = app(ShipmentService::class)->chargeTotal($data['shipments']);
        }

        foreach ($data['items'] as &$item) {
            if (filled($item['manufacturer_warranty_until'] ?? null)) {
                $item['manufacturer_warranty_until'] = Carbon::createFromFormat('d/m/Y', $item['manufacturer_warranty_until'])->toDateString();
            }
            $item['show_manufacturer_warranty'] = (bool) ($item['show_manufacturer_warranty'] ?? false);
            if ($type === 'purchase' && ($item['condition'] ?? 'new') === 'used' && filled($item['manufacturer_warranty_until'] ?? null) && ! Carbon::parse($item['manufacturer_warranty_until'])->isFuture()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['items' => __('ui.documents.manufacturer_warranty_future')]);
            }
        }

        return $data;
    }

    private function persistDocument(Request $request, string $type, InventoryService $inventory, ?InventoryDocument $document = null): InventoryDocument
    {
        try {
            $data = $this->validatedDocument($request, $type, $document);

            return $document
                ? $inventory->updateDocument($document, $data, (int) $request->user()->getKey())
                : $inventory->createDocument($data, (int) $request->user()->getKey());
        } catch (ValidationException $exception) {
            throw $this->contextualizeDocumentValidation($exception, $request);
        } catch (QueryException $exception) {
            report($exception);
            throw ValidationException::withMessages([
                'document' => $this->databaseSaveMessage($exception),
            ]);
        } catch (Throwable $exception) {
            $incident = now()->format('ymd-His') . '-' . Str::upper(Str::random(6));
            Log::error('document_save_failed', [
                'incident' => $incident,
                'document_type' => $type,
                'document_id' => $document?->getKey(),
                'user_id' => $request->user()?->getKey(),
                'partner_id' => $request->input('partner_id'),
                'warehouse_id' => $request->input('warehouse_id'),
                'item_count' => count((array) $request->input('items', [])),
                'product_ids' => collect((array) $request->input('items', []))->pluck('product_id')->filter()->values()->all(),
                'exception' => $exception,
            ]);
            throw ValidationException::withMessages([
                'document' => __('ui.documents.save_failed_incident', ['incident' => $incident]),
            ]);
        }
    }

    private function contextualizeDocumentValidation(ValidationException $exception, Request $request): ValidationException
    {
        $items = array_values((array) $request->input('items', []));
        $productIds = collect($items)->pluck('product_id')->filter()->unique()->values();
        $productNames = Product::query()->whereIn('id', $productIds)->pluck('name', 'id');
        $messages = [];

        foreach ($exception->errors() as $key => $errors) {
            if (preg_match('/^items\.(\d+)(?:\.|$)/', (string) $key, $matches)) {
                $index = (int) $matches[1];
                $productId = $items[$index]['product_id'] ?? null;
                $product = $productNames->get($productId) ?: __('ui.documents.unknown_product');
                $prefix = __('ui.documents.item_error_context', [
                    'line' => $index + 1,
                    'product' => $product,
                ]);
                $messages[$key] = array_map(
                    fn (string $message): string => $prefix . ': ' . $message,
                    (array) $errors
                );
                continue;
            }

            $messages[$key] = $errors;
        }

        return ValidationException::withMessages($messages)->status($exception->status);
    }

    private function databaseSaveMessage(QueryException $exception): string
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (string) ($exception->errorInfo[1] ?? '');
        $message = strtolower($exception->getMessage());

        if (in_array($driverCode, ['1451', '1452'], true) || str_contains($message, 'foreign key')) {
            return __('ui.documents.save_failed_reference');
        }

        if ($driverCode === '1062' || str_contains($message, 'duplicate')) {
            return __('ui.documents.save_failed_duplicate');
        }

        if ($sqlState === '22003' || str_contains($message, 'out of range')) {
            return __('ui.documents.save_failed_number');
        }

        if (str_contains($message, 'deadlock') || str_contains($message, 'lock wait timeout')) {
            return __('ui.documents.save_failed_busy');
        }

        return __('ui.documents.save_failed');
    }

    private function normalizeDateInputs(Request $request): void
    {
        if ($request->filled('document_date')) {
            $request->merge([
                'document_date' => $this->normalizeVietnameseDate((string) $request->input('document_date')),
            ]);
        }

        $items = $request->input('items', []);
        foreach ($items as $index => $item) {
            if (filled($item['manufacturer_warranty_until'] ?? null)) {
                $items[$index]['manufacturer_warranty_until'] = $this->normalizeVietnameseDate((string) $item['manufacturer_warranty_until']);
            }
            if (filled($item['manufacturer_warranties'] ?? null)) {
                $decoded = json_decode((string) $item['manufacturer_warranties'], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $serial => $meta) {
                        if (is_array($meta) && filled($meta['until'] ?? null)) {
                            $decoded[$serial]['until'] = $this->normalizeVietnameseDate((string) $meta['until']);
                        }
                    }
                    $items[$index]['manufacturer_warranties'] = json_encode($decoded, JSON_UNESCAPED_UNICODE);
                }
            }
        }

        $request->merge(['items' => $items]);
    }

    private function normalizeVietnameseDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $isoDate)) {
            return $isoDate[3] . '/' . $isoDate[2] . '/' . $isoDate[1];
        }
        $digits = preg_replace('/\D+/', '', $value);
        if (! preg_match('/[\/\-.]/', $value) && in_array(strlen((string) $digits), [6, 8], true)) {
            $day = substr((string) $digits, 0, 2);
            $month = substr((string) $digits, 2, 2);
            $year = substr((string) $digits, 4);
            if (strlen($year) === 2) {
                $year = ((int) $year >= 70 ? '19' : '20') . $year;
            }

            return $day . '/' . $month . '/' . $year;
        }
        $parts = preg_split('/[\/\-.]/', $value);
        if (count($parts) !== 3) {
            return $value;
        }
        [$day, $month, $year] = array_map('trim', $parts);
        if ($day === '' || $month === '' || $year === '') {
            return $value;
        }
        if (strlen($year) === 2) {
            $year = ((int) $year >= 70 ? '19' : '20') . $year;
        }

        return str_pad($day, 2, '0', STR_PAD_LEFT) . '/' . str_pad($month, 2, '0', STR_PAD_LEFT) . '/' . str_pad($year, 4, '0', STR_PAD_LEFT);
    }

    private function afterSave(Request $request, string $type, InventoryDocument $document, string $message): RedirectResponse
    {
        if ($request->input('action') === 'print') {
            if ($document->fulfillment_mode === 'warehouse'
                && $document->fulfillment_status !== 'fulfilled') {
                return redirect()->route('documents.show', [$type, $document])
                    ->with('success', __('ui.warehouse_fulfillment.saved_pending'));
            }
            return redirect()->route('documents.print', [$type, $document]);
        }

        return redirect()->route('documents.index', $type)->with('success', $message);
    }

    private function formPayload(string $type, ?InventoryDocument $document = null): array
    {
        $partnerRole = $type === 'purchase' ? ['supplier', 'both'] : ['customer', 'both'];
        return [
            'type' => $type,
            'document' => $document,
            'partners' => Partner::query()->whereIn('role', $partnerRole)->orderBy('name')->get(),
            'products' => Product::query()
                ->with(['unit', 'category.parent'])
                ->withCount([
                    'serialNumbers as available_serial_count' => fn ($query) => $query->where('status', 'available'),
                ])
                ->withSum('stockMovements as stock_total', 'quantity_delta')
                ->orderBy('name')
                ->get(),
            'categories' => ProductCategory::treeOptions(),
            'units' => Unit::query()->orderBy('name')->get(),
            'warranties' => Warranty::query()->orderBy('months')->get(),
            'vatTaxes' => config('inventory.vat_enabled') ? VatTax::query()->where('active', true)->orderBy('rate')->get() : collect(),
            'warehouses' => Warehouse::query()->where('active',true)->orderByDesc('is_default')->orderBy('name')->get(),
            'shippingMethods' => config('inventory.shipping_enabled') ? ShippingMethod::query()->where('active', true)->orderBy('name')->get() : collect(),
            'users' => (auth()->user()?->isSalesProfile() ?? false)
                ? User::query()->whereKey(auth()->id())->get()
                : User::query()->orderBy('name')->get(),
        ];
    }

    private function loadDocument(InventoryDocument $document): InventoryDocument
    {
        return $document
            ->load([
                'partner',
                'creator',
                'salesperson',
                'warehouse',
                'warehouseAssignee',
                'fulfiller',
                'shipments.method',
                'shipments.staff',
                'items.product.unit',
                'items.product.category.parent',
                'items.warranty',
                'items.vatTax',
                'items.sourceSerials',
                'items.soldSerials',
                'items.fulfillmentSerials.serialNumber',
                'inventoryReturns' => fn ($query) => $query->latest('return_date')->latest('id'),
                'inventoryReturns.items.serialNumber',
            ])
            ->loadCount('inventoryReturns');
    }

    private function guardDocument(string $type, InventoryDocument $document): void
    {
        $this->validType($type);
        abort_unless($document->type === $type, 404);
        abort_unless(
            auth()->user()?->canAccessDocumentRecord($document),
            403,
            __('ui.errors.forbidden')
        );
    }

    private function assertCustomerPrintReady(InventoryDocument $document): void
    {
        $this->assertWarehouseFulfillmentCompleted(
            $document,
            __('ui.warehouse_fulfillment.print_pending')
        );
    }

    private function assertWarehouseFulfillmentCompleted(
        InventoryDocument $document,
        string $message
    ): void {
        abort_if(
            $document->type === 'sale'
                && $document->fulfillment_mode === 'warehouse'
                && $document->fulfillment_status !== 'fulfilled',
            409,
            $message
        );
    }

    private function authorizeDocumentAction(string $type, string $action): void
    {
        abort_unless(auth()->user()?->canDo($type, $action), 403, __('ui.errors.forbidden'));
    }

    private function abortWarehouseProfileBusinessMutation(string $type, ?User $user): void
    {
        abort_if(
            $type === 'sale'
            && ! $user?->isAdmin()
            && $user?->permissionRole() === 'warehouse',
            403,
            __('ui.errors.forbidden')
        );
    }

    private function validType(string $type): string
    {
        abort_unless(in_array($type, ['purchase', 'sale', 'quotation'], true), 404);
        return $type;
    }

    private function requestDate(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->toDateString();
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function printPayload(string $type, InventoryDocument $document, VietnameseNumber $words, bool $autoPrint): array
    {
        $settings = DB::table('settings')->pluck('value', 'key');
        $logoPath = public_path($settings['store_logo'] ?? 'images/store-logo.png');
        $logo = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath)) : null;
        $printTotal = config('inventory.shipping_enabled')
            ? (int) $document->grand_total
            : max(0, (int) $document->grand_total - (int) $document->shipping_cost);

        return [
            'document' => $this->loadDocument($document),
            'type' => $type,
            'printTotal' => $printTotal,
            'amountInWords' => $words->words($printTotal),
            'autoPrint' => $autoPrint,
            'settings' => $settings,
            'logoDataUri' => $logo,
        ];
    }
}
