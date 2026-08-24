<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use App\Models\InventoryZone;
use App\Models\SerialNumber;
use App\Services\CustomerReturnService;
use App\Services\ReturnAccountingService;
use App\Services\SupplierReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryReturnController extends Controller
{
    public function create(string $type, InventoryDocument $document): View
    {
        $this->guardTypeAndDocument($type, $document);
        $this->authorizeReturn($type, 'create');
        $document->load([
            'partner',
            'warehouse',
            'items.product.unit',
            'items.sourceSerials',
            'items.soldSerials',
        ]);

        return view('inventory-returns.form', compact('type', 'document'));
    }

    public function store(
        Request $request,
        string $type,
        InventoryDocument $document,
        SupplierReturnService $supplierReturns,
        CustomerReturnService $customerReturns,
    ): RedirectResponse {
        $this->guardTypeAndDocument($type, $document);
        $this->authorizeReturn($type, 'create');
        $data = $request->validate([
            'return_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'return_shipping_bearer' => [$type === 'customer' ? 'required' : 'prohibited', 'in:store,customer'],
            'return_shipping_amount' => [$type === 'customer' ? 'nullable' : 'prohibited', 'integer', 'min:0'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'warranty_case_id' => ['nullable', 'integer', 'exists:warranty_cases,id'],
            'action' => ['required', 'in:draft,post'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.original_document_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['prohibited'],
            'items.*.serial_number_ids' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.serial_number_ids.*' => ['integer', 'distinct'],
            'items.*.disposition' => ['prohibited'],
            'items.*.note' => ['nullable', 'string', 'max:1000'],
        ]);
        $data += [
            'original_document_id' => $document->getKey(),
            'partner_id' => $document->partner_id,
            'warehouse_id' => $document->warehouse_id,
        ];
        $service = $type === 'supplier' ? $supplierReturns : $customerReturns;
        $return = $service->createDraft($data, (int) $request->user()->getKey());
        if ($request->input('action') === 'post') {
            $return = $service->post($return, (int) $request->user()->getKey());
        }

        $messageKey = $return->isPosted()
            ? 'ui.inventory_returns.posted'
            : 'ui.inventory_returns.saved';

        return redirect()->route('inventory-returns.show', $return)
            ->with('success', __($messageKey, ['code' => $return->code]));
    }

    public function show(InventoryReturn $return): View
    {
        $type = $return->type === InventoryReturn::TYPE_SUPPLIER ? 'supplier' : 'customer';
        $this->authorizeReturn($type, 'view');
        $this->guardReturnRecord($return);
        $return->load([
            'originalDocument',
            'partner',
            'warehouse',
            'creator',
            'voider',
            'items.product',
            'items.serialNumber',
            'items.stockMovement',
            'accountingTransactions.account',
            'accountingTransactions.creator',
        ]);
        $returnItemLocations = $this->authorizedReturnItemLocations($return);

        $canSettleRefund = config('inventory.accounting_enabled')
            && $return->isPosted()
            && $return->financial_status === 'refund_due'
            && (int) $return->refund_due > 0
            && auth()->user()?->canDo('accounting', 'create');
        $refundAccounts = $canSettleRefund
            ? AccountingAccount::query()->where('active', true)->orderBy('type')->orderBy('name')->get()
            : collect();

        return view('inventory-returns.show', compact(
            'return',
            'type',
            'canSettleRefund',
            'refundAccounts',
            'returnItemLocations',
        ));
    }

    public function post(
        Request $request,
        InventoryReturn $return,
        SupplierReturnService $supplierReturns,
        CustomerReturnService $customerReturns,
    ): RedirectResponse {
        $type = $return->type === InventoryReturn::TYPE_SUPPLIER ? 'supplier' : 'customer';
        $this->authorizeReturn($type, 'edit');
        $this->guardReturnRecord($return);
        $service = $type === 'supplier' ? $supplierReturns : $customerReturns;
        $return = $service->post($return, (int) $request->user()->getKey());

        return back()->with('success', __('ui.inventory_returns.posted', ['code' => $return->code]));
    }

    public function void(
        Request $request,
        InventoryReturn $return,
        SupplierReturnService $supplierReturns,
        CustomerReturnService $customerReturns,
    ): RedirectResponse {
        $type = $return->type === InventoryReturn::TYPE_SUPPLIER ? 'supplier' : 'customer';
        $this->authorizeReturn($type, 'delete', true);
        $this->guardReturnRecord($return);
        $data = $request->validate(['void_reason' => ['required', 'string', 'max:255']]);
        $service = $type === 'supplier' ? $supplierReturns : $customerReturns;
        $return = $service->void($return, (int) $request->user()->getKey(), $data['void_reason']);

        return back()->with('success', __('ui.inventory_returns.voided', ['code' => $return->code]));
    }

    public function settleRefund(
        Request $request,
        InventoryReturn $return,
        ReturnAccountingService $accounting,
    ): RedirectResponse {
        abort_unless(config('inventory.accounting_enabled'), 404);
        $type = $return->type === InventoryReturn::TYPE_SUPPLIER ? 'supplier' : 'customer';
        $this->authorizeReturn($type, 'view');
        $this->guardReturnRecord($return);
        abort_unless($request->user()?->canDo('accounting', 'create'), 403);
        $data = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounting_accounts,id'],
            'transaction_date' => ['required', 'date'],
            'expected_refund_due' => ['required', 'integer', 'min:1'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $accounting->settleRefund(
            $return,
            (int) $data['account_id'],
            (int) $request->user()->getKey(),
            $data,
        );

        return back()->with(
            'success',
            __($type === 'supplier'
                ? 'ui.inventory_returns.supplier_refund_received_success'
                : 'ui.inventory_returns.customer_refund_paid_success', ['code' => $return->code]),
        );
    }

    private function guardTypeAndDocument(string $type, InventoryDocument $document): void
    {
        $expectedDocumentType = $type === 'supplier' ? 'purchase' : 'sale';
        abort_unless(in_array($type, ['supplier', 'customer'], true)
            && $document->type === $expectedDocumentType, 404);
        abort_unless(
            auth()->user()?->canAccessDocumentRecord($document),
            403,
            __('ui.errors.forbidden')
        );
    }

    private function guardReturnRecord(InventoryReturn $return): void
    {
        $document = $return->relationLoaded('originalDocument')
            ? $return->originalDocument
            : $return->originalDocument()->first();

        abort_unless(
            $document && auth()->user()?->canAccessDocumentRecord($document),
            403,
            __('ui.errors.forbidden')
        );
    }

    private function authorizeReturn(string $type, string $action, bool $adminOnly = false): void
    {
        $module = $type === 'supplier' ? 'purchase' : 'sale';
        $user = auth()->user();
        abort_unless($user?->canDo($module, $action) && (! $adminOnly || $user->isAdmin()), 403);
    }

    private function authorizedReturnItemLocations(InventoryReturn $return): array
    {
        if ($return->type !== InventoryReturn::TYPE_CUSTOMER || ! auth()->check()) {
            return [];
        }

        $return->load(['items.serialNumber.warehouse', 'items.serialNumber.inventoryZone']);

        $locations = [];
        foreach ($return->items as $item) {
            $serial = $item->serialNumber;
            if (! $serial instanceof SerialNumber || ! $this->canViewSerialLocation($serial)) {
                continue;
            }

            $zone = $serial->inventoryZone;
            if ($zone && (int) $zone->warehouse_id !== (int) $serial->warehouse_id) {
                $zone = null;
            }

            $locations[$item->getKey()] = [
                'status' => $serial->status,
                'warehouse' => $serial->warehouse?->name,
                'zone' => $this->localizedZoneName($zone),
            ];
        }

        return $locations;
    }

    private function canViewSerialLocation(SerialNumber $serial): bool
    {
        $user = auth()->user();
        if ($user?->canDo('warehouse', 'view')) {
            return true;
        }

        return match ($serial->status) {
            'quarantine' => $user?->canDo('inventory', 'view_quarantine') ?? false,
            'defective' => $user?->canDo('inventory', 'manage_defective') ?? false,
            default => false,
        };
    }

    private function localizedZoneName(?InventoryZone $zone): ?string
    {
        if (! $zone) {
            return null;
        }

        return match ($zone->code) {
            InventoryZone::SELLABLE => __('ui.inventory_page.saleable_zone'),
            InventoryZone::QUARANTINE => __('ui.inventory_page.zone_quarantine'),
            InventoryZone::DEFECTIVE => __('ui.inventory_page.zone_defective'),
            default => $zone->name,
        };
    }
}
