<?php

namespace App\Http\Controllers;

use App\Models\InventoryReturn;
use App\Support\Pagination;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryReturnListController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $allowedTypes = collect([
            InventoryReturn::TYPE_SUPPLIER => $user?->canDo('purchase', 'view'),
            InventoryReturn::TYPE_CUSTOMER => $user?->canDo('sale', 'view'),
        ])->filter()->keys()->all();

        abort_if($allowedTypes === [], 403, __('ui.errors.forbidden'));

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'in:supplier,customer'],
            'status' => ['nullable', 'in:draft,posted,voided'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $requestedType = match ($filters['type'] ?? null) {
            'supplier' => InventoryReturn::TYPE_SUPPLIER,
            'customer' => InventoryReturn::TYPE_CUSTOMER,
            default => null,
        };
        $term = trim((string) ($filters['q'] ?? ''));
        $escaped = addcslashes($term, '\\%_');

        $returns = InventoryReturn::query()
            ->with(['originalDocument', 'partner', 'warehouse', 'creator'])
            ->withCount('items')
            ->withSum('items as quantity_total', 'quantity')
            ->whereIn('type', $allowedTypes)
            ->when($user?->isSalesProfile(), fn ($query) => $query
                ->where('type', InventoryReturn::TYPE_CUSTOMER)
                ->whereHas('originalDocument', fn ($document) => $document
                    ->whereRaw('COALESCE(salesperson_id, created_by) = ?', [$user->id])))
            ->when($requestedType, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('return_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('return_date', '<=', $date))
            ->when($term !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('code', 'like', '%'.$escaped.'%')
                ->orWhereHas('originalDocument', fn ($document) => $document->where('code', 'like', '%'.$escaped.'%'))
                ->orWhereHas('partner', fn ($partner) => $partner->where('name', 'like', '%'.$escaped.'%'))))
            ->latest('return_date')
            ->latest('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();

        return view('inventory-returns.index', compact('returns', 'filters', 'allowedTypes'));
    }
}
