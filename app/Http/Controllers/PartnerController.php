<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function index(Request $request): View
    {
        $viewer = $request->user();
        $returnOffset = DB::table('inventory_returns')
            ->join('documents', 'documents.id', '=', 'inventory_returns.original_document_id')
            ->join('inventory_return_items', 'inventory_return_items.inventory_return_id', '=', 'inventory_returns.id')
            ->selectRaw('COALESCE(SUM(inventory_return_items.gross_amount), 0)')
            ->whereColumn('documents.partner_id', 'partners.id')
            ->where('inventory_returns.type', 'customer_return')
            ->where('inventory_returns.status', 'posted')
            ->whereNotNull('inventory_return_items.commercial_confirmed_at')
            ->when($viewer?->isSalesProfile(), fn ($returns) => $returns
                ->where(fn ($owned) => $owned
                    ->where('documents.salesperson_id', $viewer->getKey())
                    ->orWhere(fn ($legacy) => $legacy
                        ->whereNull('documents.salesperson_id')
                        ->where('documents.created_by', $viewer->getKey()))));

        $query = Partner::query()->withSum(
            ['documents as sales_revenue' => fn ($builder) => $builder
                ->where('type', 'sale')
                ->completedFulfillment()
                ->when($viewer?->isSalesProfile(), fn ($documents) => $documents->where(
                    fn ($owned) => $owned
                        ->where('salesperson_id', $viewer->getKey())
                        ->orWhere(fn ($legacy) => $legacy
                            ->whereNull('salesperson_id')
                            ->where('created_by', $viewer->getKey()))
                ))],
            'grand_total'
        )->selectSub($returnOffset, 'confirmed_return_offset');

        if (in_array($request->query('role'), ['customer', 'supplier'], true)) {
            $query->whereIn('role', [$request->query('role'), 'both']);
        }

        if ($term = trim((string) $request->query('q'))) {
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('address', 'like', "%{$term}%"));
        }

        $partners = $query->orderBy('name')->paginate(Pagination::perPage($request))->withQueryString();
        $partners->getCollection()->each(function (Partner $partner): void {
            $partner->sales_revenue = (int) $partner->sales_revenue - (int) $partner->confirmed_return_offset;
        });

        return view('partners.index', [
            'partners' => $partners,
            'suggestions' => Partner::query()->orderBy('name')->get(['name', 'phone']),
        ]);
    }

    public function create(): View
    {
        return view('partners.form', ['partner' => new Partner()]);
    }

    public function edit(Partner $partner): View
    {
        $this->abortSalesSupplierMutation(request(), $partner);

        return view('partners.form', compact('partner'));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->persist($request, new Partner());
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        return $this->persist($request, $partner);
    }

    public function quickStore(Request $request): JsonResponse
    {
        $this->abortSalesSupplierMutation($request);

        try {
            $partner = Partner::query()->create($this->validated($request));
        } catch (QueryException) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => __('ui.partners.save_failed')]);
        }
        ActivityLogger::record('partner.created', $partner, null, $partner->toArray());

        return response()->json(['id' => $partner->id, 'name' => $partner->name, 'phone' => $partner->phone], 201);
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        if ($partner->documents()->exists()) {
            return back()->withErrors(['delete' => __('ui.partners.cannot_delete_has_documents')]);
        }

        $before = $partner->toArray();
        $partner->delete();
        ActivityLogger::record('partner.deleted', $partner, $before, null);

        return back()->with('success', __('ui.partners.deleted'));
    }

    private function persist(Request $request, Partner $partner): RedirectResponse
    {
        $this->abortSalesSupplierMutation($request, $partner);

        $before = $partner->exists ? $partner->toArray() : null;
        try {
            $partner->fill($this->validated($request))->save();
        } catch (QueryException) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => __('ui.partners.save_failed')]);
        }
        ActivityLogger::record($before ? 'partner.updated' : 'partner.created', $partner, $before, $partner->fresh()->toArray());

        return redirect()->route('partners.index')->with('success', __('ui.partners.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'role' => ['required', 'in:supplier,customer,both'],
            'type' => ['required', 'in:individual,company'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^(0\d{9}|84\d{9})$/'],
            'address' => ['required', 'string'],
            'tax_code' => ['nullable', 'required_if:type,company', 'regex:/^\d{10}(-?\d{3})?$/', Rule::unique('partners', 'tax_code')->ignore($request->route('partner'))],
            'representative' => ['nullable', 'required_if:type,company', 'string', 'max:255'],
            'invoice_email' => ['nullable', 'email', 'max:255'],
            'tax_status' => ['nullable', 'string', 'max:255'],
            'tax_authority' => ['nullable', 'string', 'max:255'],
            'tax_lookup_source' => ['nullable', 'string', 'max:255'],
            'tax_lookup_at' => ['nullable', 'date'],
        ], [
            'role.required' => __('ui.partners.validation_role_required'),
            'role.in' => __('ui.partners.validation_role_invalid'),
            'type.required' => __('ui.partners.validation_type_required'),
            'type.in' => __('ui.partners.validation_type_invalid'),
            'name.required' => __('ui.partners.validation_name_required'),
            'name.max' => __('ui.partners.validation_name_max'),
            'phone.required' => __('ui.partners.phone_required'),
            'phone.regex' => __('ui.partners.phone_format'),
            'address.required' => __('ui.partners.validation_address_required'),
            'address.string' => __('ui.partners.validation_address_required'),
            'tax_code.required_if' => __('ui.partners.tax_code_required_company'),
            'tax_code.regex' => __('ui.partners.tax_code_format'),
            'tax_code.unique' => __('ui.partners.tax_code_unique'),
            'representative.required_if' => __('ui.partners.representative_required_company'),
            'representative.max' => __('ui.partners.validation_representative_max'),
            'invoice_email.email' => __('ui.partners.invoice_email_format'),
            'invoice_email.max' => __('ui.partners.validation_invoice_email_max'),
        ], [
            'role' => __('ui.partners.fields.role'),
            'type' => __('ui.partners.fields.type'),
            'name' => __('ui.partners.fields.name'),
            'phone' => __('ui.partners.fields.phone'),
            'address' => __('ui.partners.fields.address'),
            'tax_code' => __('ui.partners.fields.tax_code'),
            'representative' => __('ui.partners.fields.representative'),
            'invoice_email' => __('ui.partners.fields.invoice_email'),
        ]);

        if ($data['type'] === 'individual') {
            $data['tax_code'] = null;
            $data['representative'] = null;
            $data['invoice_email'] = null;
            $data['tax_status'] = null;
            $data['tax_authority'] = null;
            $data['tax_lookup_source'] = null;
            $data['tax_lookup_at'] = null;
        }

        return $data;
    }

    private function abortSalesSupplierMutation(Request $request, ?Partner $partner = null): void
    {
        if ($request->user()?->permissionRole() !== 'sales') {
            return;
        }

        $requestedRole = (string) $request->input('role');
        abort_if(
            in_array($requestedRole, ['supplier', 'both'], true)
                || ($partner && in_array($partner->role, ['supplier', 'both'], true)),
            403,
            __('ui.errors.forbidden')
        );
    }
}
