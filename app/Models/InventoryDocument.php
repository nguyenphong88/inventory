<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryDocument extends Model
{
    protected $table = 'documents';
    protected $fillable = ['partner_id', 'created_by', 'salesperson_id', 'warehouse_id', 'type', 'code', 'document_date', 'payment_method', 'payment_channel', 'payment_status', 'due_date', 'valid_until', 'reference', 'shipping_method', 'shipping_cost', 'note', 'subtotal', 'tax_total', 'grand_total', 'paid_amount'];
    protected $casts = ['document_date' => 'date', 'due_date' => 'date', 'valid_until' => 'date', 'shipping_cost' => 'int', 'subtotal' => 'int', 'tax_total' => 'int', 'grand_total' => 'int', 'paid_amount' => 'int'];
    public function items(): HasMany { return $this->hasMany(DocumentItem::class, 'document_id'); }
    public function partner(): BelongsTo { return $this->belongsTo(Partner::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function salesperson(): BelongsTo { return $this->belongsTo(User::class, 'salesperson_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function accountingTransactions(): HasMany { return $this->hasMany(AccountingTransaction::class, 'document_id'); }
    public function shipments(): HasMany { return $this->hasMany(Shipment::class, 'document_id'); }
    public function inventoryReturns(): HasMany { return $this->hasMany(InventoryReturn::class, 'original_document_id'); }
}
