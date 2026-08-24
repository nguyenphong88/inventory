<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class InventoryDocument extends Model
{
    protected $table = 'documents';
    protected $fillable = ['partner_id', 'created_by', 'salesperson_id', 'warehouse_id', 'type', 'fulfillment_mode', 'fulfillment_status', 'warehouse_assigned_to', 'warehouse_started_at', 'fulfilled_at', 'fulfilled_by', 'code', 'document_date', 'payment_method', 'payment_channel', 'payment_status', 'due_date', 'valid_until', 'reference', 'shipping_method', 'shipping_cost', 'note', 'subtotal', 'tax_total', 'grand_total', 'paid_amount'];
    protected $casts = ['document_date' => 'date', 'due_date' => 'date', 'valid_until' => 'date', 'warehouse_started_at' => 'datetime', 'fulfilled_at' => 'datetime', 'shipping_cost' => 'int', 'subtotal' => 'int', 'tax_total' => 'int', 'grand_total' => 'int', 'paid_amount' => 'int'];
    public function items(): HasMany { return $this->hasMany(DocumentItem::class, 'document_id'); }
    public function partner(): BelongsTo { return $this->belongsTo(Partner::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function salesperson(): BelongsTo { return $this->belongsTo(User::class, 'salesperson_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function warehouseAssignee(): BelongsTo { return $this->belongsTo(User::class, 'warehouse_assigned_to'); }
    public function fulfiller(): BelongsTo { return $this->belongsTo(User::class, 'fulfilled_by'); }
    public function accountingTransactions(): HasMany { return $this->hasMany(AccountingTransaction::class, 'document_id'); }
    public function shipments(): HasMany { return $this->hasMany(Shipment::class, 'document_id'); }
    public function inventoryReturns(): HasMany { return $this->hasMany(InventoryReturn::class, 'original_document_id'); }
    public function commerciallyConfirmedCustomerReturns(): HasMany
    {
        return $this->inventoryReturns()
            ->where('inventory_returns.type', InventoryReturn::TYPE_CUSTOMER)
            ->where('inventory_returns.status', InventoryReturn::STATUS_POSTED)
            ->whereNotNull('inventory_returns.commercial_confirmed_at');
    }

    public function commercialSaleStatus(): string
    {
        $returned = $this->relationLoaded('commerciallyConfirmedCustomerReturns')
            ? $this->commerciallyConfirmedCustomerReturns->sum(fn (InventoryReturn $return) => $return->items
                ->whereNotNull('commercial_confirmed_at')->sum('quantity'))
            : $this->commerciallyConfirmedCustomerReturns()
                ->join('inventory_return_items', 'inventory_return_items.inventory_return_id', '=', 'inventory_returns.id')
                ->whereNotNull('inventory_return_items.commercial_confirmed_at')
                ->sum('inventory_return_items.quantity');
        if ((int) $returned < 1) {
            return 'sold';
        }

        $soldQuantity = $this->relationLoaded('items')
            ? $this->items->sum('quantity')
            : $this->items()->sum('quantity');

        return (int) $returned >= (int) $soldQuantity ? 'returned_full' : 'returned_partial';
    }

    public function paymentStatusKey(): string
    {
        return match ((string) $this->payment_status) {
            'paid', '1', 'true' => 'paid',
            'overdue' => 'overdue',
            'unpaid', '0', 'false', '' => 'unpaid',
            default => 'unpaid',
        };
    }

    public function scopeCompletedFulfillment(Builder $query): Builder
    {
        return $query->where(fn (Builder $builder) => $builder
            ->where('fulfillment_mode', '!=', 'warehouse')
            ->orWhere('fulfillment_status', 'fulfilled'));
    }
}
