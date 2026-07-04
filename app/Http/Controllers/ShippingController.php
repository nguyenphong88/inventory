<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('inventory.shipping_enabled'), 404);

        return view('shipping.index', [
            'methods' => ShippingMethod::query()->orderByDesc('active')->orderBy('name')->get(),
            'shipments' => Shipment::query()
                ->with(['method', 'document.partner', 'warrantyCase', 'staff'])
                ->latest('id')
                ->paginate(Pagination::perPage($request))
                ->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('inventory.shipping_enabled'), 404);
        $data = $this->validated($request);
        $method = ShippingMethod::query()->create($data);
        ActivityLogger::record('shipping.method_created', $method, null, $method->toArray());

        return back()->with('success', 'Đã tạo hình thức vận chuyển.');
    }

    public function update(Request $request, ShippingMethod $shippingMethod): RedirectResponse
    {
        abort_unless(config('inventory.shipping_enabled'), 404);
        $before = $shippingMethod->toArray();
        $shippingMethod->update($this->validated($request));
        ActivityLogger::record('shipping.method_updated', $shippingMethod, $before, $shippingMethod->toArray());

        return back()->with('success', 'Đã cập nhật hình thức vận chuyển.');
    }

    public function destroy(ShippingMethod $shippingMethod): RedirectResponse
    {
        abort_unless(config('inventory.shipping_enabled'), 404);
        if ($shippingMethod->shipments()->exists()) {
            return back()->withErrors(['shipping' => 'Không thể xóa hình thức đã được dùng trong lượt vận chuyển. Hãy tắt hoạt động nếu không dùng nữa.']);
        }
        $before = $shippingMethod->toArray();
        $shippingMethod->delete();
        ActivityLogger::record('shipping.method_deleted', $shippingMethod, $before, null);

        return back()->with('success', 'Đã xóa hình thức vận chuyển.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:self,staff,carrier,third_party,other'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'tracking_url_template' => ['nullable', 'string', 'max:500'],
            'requires_staff' => ['nullable', 'boolean'],
            'requires_tracking_code' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['requires_staff'] = $request->boolean('requires_staff');
        $data['requires_tracking_code'] = $request->boolean('requires_tracking_code');
        $data['active'] = $request->boolean('active', true);

        return $data;
    }
}
