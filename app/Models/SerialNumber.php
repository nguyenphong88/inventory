<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerialNumber extends Model
{
    protected $fillable = ['product_id', 'warehouse_id', 'source_document_item_id', 'sale_document_item_id', 'serial', 'condition', 'status', 'manufacturer_warranty_provider', 'manufacturer_warranty_until', 'purchase_warranty_months', 'purchase_warranty_started_at', 'notes', 'received_at', 'sold_at'];
    protected $casts = ['manufacturer_warranty_until' => 'date', 'purchase_warranty_months' => 'int', 'purchase_warranty_started_at' => 'date', 'received_at' => 'datetime', 'sold_at' => 'datetime'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function sourceItem(): BelongsTo { return $this->belongsTo(DocumentItem::class,'source_document_item_id'); }
    public function saleItem(): BelongsTo { return $this->belongsTo(DocumentItem::class,'sale_document_item_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
