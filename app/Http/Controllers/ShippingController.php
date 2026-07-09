<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Services\ActivityLogger;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class ShippingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('inventory.shipping_enabled'), 404);

        if (! $this->shippingSchemaReady()) {
            return view('shipping.index', [
                'methods' => collect(),
                'shipments' => $this->emptyPaginator($request),
                'hasWarrantyCaseTable' => Schema::hasTable('warranty_cases'),
                'schemaWarning' => __('ui.shipping_page.schema_unavailable'),
            ]);
        }

        $with = ['method', 'document.partner', 'staff'];
        if (Schema::hasTable('warranty_cases')) {
            $with[] = 'warrantyCase';
        }

        try {
            $methods = ShippingMethod::query()->orderByDesc('active')->orderBy('name')->get();
            $shipments = Shipment::query()
                ->with($with)
                ->latest('id')
                ->paginate(Pagination::perPage($request))
                ->withQueryString();
        } catch (Throwable $exception) {
            report($exception);

            return view('shipping.index', [
                'methods' => collect(),
                'shipments' => $this->emptyPaginator($request),
                'hasWarrantyCaseTable' => Schema::hasTable('warranty_cases'),
                'schemaWarning' => __('ui.shipping_page.schema_unavailable'),
            ]);
        }

        return view('shipping.index', [
            'methods' => $methods,
            'shipments' => $shipments,
            'hasWarrantyCaseTable' => Schema::hasTable('warranty_cases'),
            'schemaWarning' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('inventory.shipping_enabled'), 404);
        $method = ShippingMethod::query()->create($this->validated($request));
        ActivityLogger::record('shipping.method_created', $method, null, $method->toArray());

        return back()->with('success', __('ui.shipping.created'));
    }

    public function update(Request $request, ShippingMethod $shippingMethod): RedirectResponse
    {
        abort_unless(config('inventory.shipping_enabled'), 404);
        $before = $shippingMethod->toArray();
        $shippingMethod->update($this->validated($request));
        ActivityLogger::record('shipping.method_updated', $shippingMethod, $before, $shippingMethod->toArray());

        return back()->with('success', __('ui.shipping.updated'));
    }

    public function destroy(ShippingMethod $shippingMethod): RedirectResponse
    {
        abort_unless(config('inventory.shipping_enabled'), 404);
        if ($shippingMethod->shipments()->exists()) {
            return back()->withErrors(['shipping' => __('ui.shipping.cannot_delete_in_use')]);
        }

        $before = $shippingMethod->toArray();
        $shippingMethod->delete();
        ActivityLogger::record('shipping.method_deleted', $shippingMethod, $before, null);

        return back()->with('success', __('ui.shipping.deleted'));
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

    private function shippingSchemaReady(): bool
    {
        if (! Schema::hasTable('shipping_methods') || ! Schema::hasTable('shipments')) {
            return false;
        }

        $requiredShipmentColumns = [
            'shipping_method_id',
            'document_id',
            'staff_id',
            'stage',
            'method_name',
            'tracking_code',
            'cost',
            'charge_amount',
            'status',
        ];

        foreach ($requiredShipmentColumns as $column) {
            if (! Schema::hasColumn('shipments', $column)) {
                return false;
            }
        }

        return true;
    }

    private function emptyPaginator(Request $request): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            [],
            0,
            Pagination::perPage($request),
            1,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }
}
