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
use App\Services\VietnameseNumber;
use App\Support\Pagination;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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
        $query = InventoryDocument::query()
            ->with(['partner', 'creator', 'warehouse'])
            ->where('type', $type);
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
        if ($type === 'sale') {
            $saleUserStats = (clone $query)
                ->select('created_by', DB::raw('COUNT(*) as document_count'), DB::raw('COALESCE(SUM(grand_total),0) as total_amount'))
                ->groupBy('created_by')
                ->with('creator')
                ->orderByDesc('document_count')
                ->get();
        }
        $documents = $query->latest('document_date')->paginate(Pagination::perPage($request))->withQueryString();
        $suggestions = InventoryDocument::query()->with('partner')->where('type', $type)->latest('id')->limit(100)->get();

        return view('documents.index', compact('type', 'documents', 'suggestions', 'saleUserStats'));
    }

    public function create(string $type): View
    {
        $type = $this->validType($type);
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
        $this->authorizeDocumentAction($type, 'edit');
        return view('documents.form', $this->formPayload($type, $this->loadDocument($document)));
    }

    public function store(Request $request, string $type, InventoryService $inventory): RedirectResponse
    {
        $type = $this->validType($type);
        $this->authorizeDocumentAction($type, 'create');
        $document = $inventory->createDocument($this->validatedDocument($request, $type), (int) $request->user()->getKey());

        return $this->afterSave($request, $type, $document, __('ui.documents.saved'));
    }

    public function update(Request $request, string $type, InventoryDocument $document, InventoryService $inventory): RedirectResponse
    {
        $this->guardDocument($type, $document);
        $this->authorizeDocumentAction($type, 'edit');
        $document = $inventory->updateDocument($document, $this->validatedDocument($request, $type), (int) $request->user()->getKey());

        return $this->afterSave($request, $type, $document, __('ui.documents.updated'));
    }

    public function show(string $type, InventoryDocument $document): View
    {
        $this->guardDocument($type, $document);
        $this->authorizeDocumentAction($type, 'view');
        return view('documents.show', ['document' => $this->loadDocument($document), 'type' => $type]);
    }

    public function print(string $type, InventoryDocument $document, VietnameseNumber $words): View
    {
        $this->guardDocument($type, $document);
        $this->authorizeDocumentAction($type, 'print');
        return view('documents.print', $this->printPayload($type, $document, $words, true));
    }

    public function pdf(string $type, InventoryDocument $document, VietnameseNumber $words, PdfRenderer $pdf)
    {
        $this->guardDocument($type, $document);
        $this->authorizeDocumentAction($type, 'print');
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
        $this->authorizeDocumentAction($type, 'edit');
        abort_if($type === 'quotation', 404);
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
        $this->authorizeDocumentAction($type, 'delete');
        $inventory->deleteDocument($document);

        return redirect()->route('documents.index', $type)->with('success', $type === 'quotation' ? __('ui.documents.quotation_deleted') : __('ui.documents.document_deleted'));
    }

    private function validatedDocument(Request $request, string $type): array
    {
        $this->normalizeDateInputs($request);
        if (
            $type !== 'quotation'
            && config('inventory.accounting_enabled')
            && $request->input('payment_method') === 'paid'
            && ! $request->filled('payment_channel')
        ) {
            $request->merge(['payment_channel' => 'cash']);
        }

        $data = $request->validate([
            'partner_id' => ['required', 'exists:partners,id'],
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
            'shipments' => ['nullable', 'array'],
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99999'],
            'items.*.serials' => [$type === 'quotation' ? 'nullable' : 'required'],
            'items.*.quick_serial_batch_ids' => ['nullable', 'string', 'max:255'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'items.*.warranty_id' => ['nullable', 'exists:warranties,id'],
            'items.*.condition' => ['nullable', 'in:new,used'],
            'items.*.manufacturer_warranty_provider' => ['nullable', 'string', 'max:255'],
            'items.*.manufacturer_warranty_until' => ['nullable', 'date_format:d/m/Y'],
            'items.*.manufacturer_warranties' => ['nullable', 'string'],
            'items.*.show_manufacturer_warranty' => ['nullable', 'boolean'],
            'items.*.vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.vat_tax_id' => ['nullable', 'exists:vat_taxes,id'],
        ]);

        $data['type'] = $type;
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
            $data['payment_method'] = 'paid';
            $data['payment_channel'] = null;
            $data['payment_status'] = 'paid';
            $data['due_date'] = null;
            $data['valid_until'] = $documentDate->copy()->addDays((int) $data['validity_days'])->toDateString();
        } elseif ($data['payment_method'] === 'debt') {
            $data['payment_channel'] = null;
            $data['payment_status'] = 'unpaid';
            $data['due_date'] = $documentDate->copy()->addDays((int) $data['debt_days'])->toDateString();
        } else {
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

    private function normalizeDateInputs(Request $request): void
    {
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
            'products' => Product::query()->with(['unit', 'category.parent'])->orderBy('name')->get(),
            'categories' => ProductCategory::treeOptions(),
            'units' => Unit::query()->orderBy('name')->get(),
            'warranties' => Warranty::query()->orderBy('months')->get(),
            'vatTaxes' => config('inventory.vat_enabled') ? VatTax::query()->where('active', true)->orderBy('rate')->get() : collect(),
            'warehouses' => Warehouse::query()->where('active',true)->orderByDesc('is_default')->orderBy('name')->get(),
            'shippingMethods' => config('inventory.shipping_enabled') ? ShippingMethod::query()->where('active', true)->orderBy('name')->get() : collect(),
            'users' => User::query()->orderBy('name')->get(),
        ];
    }

    private function loadDocument(InventoryDocument $document): InventoryDocument
    {
        return $document->load(['partner', 'creator', 'warehouse', 'shipments.method', 'shipments.staff', 'items.product.unit', 'items.product.category.parent', 'items.warranty', 'items.vatTax', 'items.sourceSerials', 'items.soldSerials']);
    }

    private function guardDocument(string $type, InventoryDocument $document): void
    {
        $this->validType($type);
        abort_unless($document->type === $type, 404);
    }

    private function authorizeDocumentAction(string $type, string $action): void
    {
        abort_unless(auth()->user()?->canDo($type, $action), 403, __('ui.errors.forbidden'));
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
