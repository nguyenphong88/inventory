<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SerialNumber extends Model
{
    protected $fillable = ['product_id', 'warehouse_id', 'inventory_zone_id', 'source_document_item_id', 'sale_document_item_id', 'serial', 'serial_origin', 'ownership', 'manufacturer_serial', 'identity_idempotency_key', 'condition', 'status', 'disposition', 'manufacturer_warranty_provider', 'manufacturer_warranty_until', 'purchase_warranty_months', 'purchase_warranty_started_at', 'notes', 'received_at', 'sold_at'];
    protected $casts = ['manufacturer_warranty_until' => 'date', 'purchase_warranty_months' => 'int', 'purchase_warranty_started_at' => 'date', 'received_at' => 'datetime', 'sold_at' => 'datetime'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function sourceItem(): BelongsTo { return $this->belongsTo(DocumentItem::class,'source_document_item_id'); }
    public function saleItem(): BelongsTo { return $this->belongsTo(DocumentItem::class,'sale_document_item_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function inventoryZone(): BelongsTo { return $this->belongsTo(InventoryZone::class); }
    public function stateTransitions(): HasMany { return $this->hasMany(SerialStateTransition::class); }
    public function customerAsset(): HasOne { return $this->hasOne(CustomerAsset::class); }
    public function fulfillmentClaims(): HasMany { return $this->hasMany(WarehouseFulfillmentSerial::class); }
    public function activeFulfillmentClaims(): HasMany { return $this->hasMany(WarehouseFulfillmentSerial::class, 'active_serial_number_id'); }

    protected static function booted(): void
    {
        static::creating(function (SerialNumber $serial): void {
            $serial->serial_origin ??= 'manufacturer';
            $serial->ownership ??= 'store_stock';
            if ($serial->serial_origin === 'manufacturer') {
                $serial->manufacturer_serial ??= $serial->serial;
            }
            if ($serial->ownership === 'store_stock'
                && ($serial->status ?? 'available') === 'available'
                && $serial->warehouse_id
                && ! $serial->inventory_zone_id) {
                $serial->inventory_zone_id = InventoryZone::ensureSystemZones((int) $serial->warehouse_id)[InventoryZone::SELLABLE]->getKey();
            }
        });
    }

    public function scopeSellable(Builder $query, ?int $warehouseId = null): Builder
    {
        return $query
            ->when($warehouseId, fn (Builder $builder) => $builder->where('warehouse_id', $warehouseId))
            ->where('ownership', 'store_stock')
            ->where('status', 'available')
            ->whereNull('disposition')
            ->whereHas('inventoryZone', fn (Builder $zone) => $zone->where('code', InventoryZone::SELLABLE));
    }
}
