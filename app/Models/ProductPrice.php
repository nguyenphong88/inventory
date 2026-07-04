<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ProductPrice extends Model {
    protected $fillable = ['product_id', 'document_item_id', 'type', 'price', 'effective_at'];
    protected $casts = ['price' => 'int', 'effective_at' => 'datetime'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function documentItem(): BelongsTo { return $this->belongsTo(DocumentItem::class); }
}
