<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Partner::query()->withSum(['documents as sales_revenue' => fn ($builder) => $builder->where('type', 'sale')], 'grand_total');
        if(in_array($request->query('role'),['customer','supplier'],true))$query->whereIn('role',[$request->query('role'),'both']);
        if ($term = trim((string) $request->query('q'))) {
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('address', 'like', "%{$term}%"));
        }
        return view('partners.index', [
            'partners' => $query->orderBy('name')->paginate(Pagination::perPage($request))->withQueryString(),
            'suggestions' => Partner::query()->orderBy('name')->get(['name','phone']),
        ]);
    }
    public function create(): View { return view('partners.form', ['partner' => new Partner()]); }
    public function edit(Partner $partner): View { return view('partners.form', compact('partner')); }
    public function store(Request $request): RedirectResponse { return $this->persist($request, new Partner()); }
    public function update(Request $request, Partner $partner): RedirectResponse { return $this->persist($request, $partner); }

    public function quickStore(Request $request): JsonResponse
    {
        $partner = Partner::query()->create($this->validated($request));
        ActivityLogger::record('partner.created', $partner, null, $partner->toArray());

        return response()->json(['id' => $partner->id, 'name' => $partner->name, 'phone' => $partner->phone], 201);
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        if ($partner->documents()->exists()) return back()->withErrors(['delete' => 'Không thể xóa đối tác đã có phiếu.']);
        $before = $partner->toArray();
        $partner->delete();
        ActivityLogger::record('partner.deleted', $partner, $before, null);

        return back()->with('success', 'Đã xóa đối tác.');
    }

    private function persist(Request $request, Partner $partner): RedirectResponse
    {
        $before = $partner->exists ? $partner->toArray() : null;
        $partner->fill($this->validated($request))->save();
        ActivityLogger::record($before ? 'partner.updated' : 'partner.created', $partner, $before, $partner->fresh()->toArray());

        return redirect()->route('partners.index')->with('success', 'Đã lưu đối tác.');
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
            'tax_status' => ['nullable', 'string', 'max:255'], 'tax_authority' => ['nullable', 'string', 'max:255'],
            'tax_lookup_source' => ['nullable', 'string', 'max:255'], 'tax_lookup_at' => ['nullable', 'date'],
        ], [
            'phone.required'=>'Vui lòng nhập số điện thoại.',
            'phone.regex'=>'Số điện thoại phải gồm 10 số bắt đầu bằng 0 hoặc 11 số bắt đầu bằng 84.',
            'tax_code.required_if'=>'Doanh nghiệp bắt buộc phải có mã số thuế.',
            'tax_code.regex'=>'Mã số thuế phải gồm 10 số hoặc mã chi nhánh 13 số.',
            'tax_code.unique'=>'Mã số thuế này đã được sử dụng bởi đối tác khác.',
            'representative.required_if'=>'Doanh nghiệp bắt buộc phải có người đại diện.',
            'invoice_email.email'=>'Email nhận hóa đơn không đúng định dạng.',
        ]);
        if ($data['type'] === 'individual') {
            $data['tax_code'] = null;
            $data['representative'] = null;
            $data['invoice_email'] = null; $data['tax_status'] = null; $data['tax_authority'] = null;
            $data['tax_lookup_source'] = null; $data['tax_lookup_at'] = null;
        }
        return $data;
    }
}
