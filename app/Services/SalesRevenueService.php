<?php

namespace App\Services;

use App\Models\InventoryDocument;
use App\Models\InventoryReturn;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesRevenueService
{
    /** Revenue is recognized on sale date; confirmed return offsets are dated by return_date. */
    public function forPeriod(CarbonInterface $from, CarbonInterface $to, ?int $salespersonId = null): array
    {
        $sales = InventoryDocument::query()
            ->where('type', 'sale')
            ->completedFulfillment()
            ->whereBetween('document_date', [$from->toDateString(), $to->toDateString()])
            ->when($salespersonId, fn (Builder $query, int $id) => $this->forSalesperson($query, $id));
        $gross = (int) $sales->sum('grand_total');

        $returns = $this->confirmedReturnQuery()
            ->whereBetween('inventory_returns.return_date', [$from->toDateString(), $to->toDateString()])
            ->when($salespersonId, fn (Builder $query, int $id) => $query
                ->whereRaw('COALESCE(documents.salesperson_id, documents.created_by) = ?', [$id]));
        $offset = (int) $returns->sum('inventory_return_items.gross_amount');

        return ['gross' => $gross, 'return_offset' => $offset, 'net' => $gross - $offset];
    }

    public function dailyForPeriod(CarbonInterface $from, CarbonInterface $to, ?int $salespersonId = null): Collection
    {
        $daily = InventoryDocument::query()
            ->where('type', 'sale')
            ->completedFulfillment()
            ->whereBetween('document_date', [$from->toDateString(), $to->toDateString()])
            ->when($salespersonId, fn (Builder $query, int $id) => $this->forSalesperson($query, $id))
            ->selectRaw('document_date as day, SUM(grand_total) as amount')
            ->groupBy('document_date')
            ->pluck('amount', 'day')
            ->map(fn ($amount) => (int) $amount);

        $this->confirmedReturnQuery()
            ->whereBetween('inventory_returns.return_date', [$from->toDateString(), $to->toDateString()])
            ->when($salespersonId, fn (Builder $query, int $id) => $query
                ->whereRaw('COALESCE(documents.salesperson_id, documents.created_by) = ?', [$id]))
            ->selectRaw('inventory_returns.return_date as day, SUM(inventory_return_items.gross_amount) as amount')
            ->groupBy('inventory_returns.return_date')
            ->pluck('amount', 'day')
            ->each(function ($amount, $day) use ($daily): void {
                $daily->put($day, (int) ($daily->get($day, 0) - $amount));
            });

        return $daily->sortKeys();
    }

    public function confirmedReturnQuery(): Builder
    {
        $query = InventoryReturn::query()
            ->join('documents', 'documents.id', '=', 'inventory_returns.original_document_id')
            ->join('inventory_return_items', 'inventory_return_items.inventory_return_id', '=', 'inventory_returns.id')
            ->where('inventory_returns.type', InventoryReturn::TYPE_CUSTOMER)
            ->where('inventory_returns.status', InventoryReturn::STATUS_POSTED);

        return $this->commercialReturnSchemaReady()
            ? $query->whereNotNull('inventory_return_items.commercial_confirmed_at')
            : $query->whereRaw('1 = 0');
    }

    protected function commercialReturnSchemaReady(): bool
    {
        return Schema::hasTable('inventory_returns')
            && Schema::hasTable('inventory_return_items')
            && Schema::hasColumn('inventory_return_items', 'commercial_confirmed_at');
    }

    private function forSalesperson(Builder $query, int $salespersonId): Builder
    {
        return $query->whereRaw('COALESCE(salesperson_id, created_by) = ?', [$salespersonId]);
    }
}
