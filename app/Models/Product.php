<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['product_category_id', 'unit_id', 'name', 'sku', 'description', 'image_path', 'active'];
    protected $casts = ['active' => 'bool'];

    public function category(): BelongsTo { return $this->belongsTo(ProductCategory::class, 'product_category_id'); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function serialNumbers(): HasMany { return $this->hasMany(SerialNumber::class); }
    public function stockMovements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function prices(): HasMany { return $this->hasMany(ProductPrice::class); }
    public function getStockQuantityAttribute(): int { return (int) $this->stockMovements()->sum('quantity_delta'); }
    public function getAvailableSerialCountAttribute(): int { return $this->serialNumbers()->where('status', 'available')->count(); }
    public function getStockValueAttribute(): int { $cost=(int)$this->stockMovements()->whereIn('type',['opening','purchase'])->latest('id')->value('unit_cost'); return max(0,$this->stock_quantity)*$cost; }
    public function stockInWarehouse(int $warehouseId): int { return (int) $this->stockMovements()->where('warehouse_id',$warehouseId)->sum('quantity_delta'); }
}
