<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Warehouse extends Model {
    protected $fillable=['name','location','is_default','active'];
    protected $casts=['is_default'=>'bool','active'=>'bool'];
    public function serialNumbers(): HasMany { return $this->hasMany(SerialNumber::class); }
    public function stockMovements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function inventoryZones(): HasMany { return $this->hasMany(InventoryZone::class); }
    public function getDisplayNameAttribute(): string
    {
        $systemWarehouseId = (int) config('inventory.system_default_warehouse_id');
        if ($systemWarehouseId === (int) $this->id) {
            return __('ui.system_reset.default_warehouse');
        }

        // Resets created before the marker use a deliberately narrow, read-only fallback.
        $knownSystemNames = [
            __('ui.system_reset.default_warehouse', [], 'en'),
            __('ui.system_reset.default_warehouse', [], 'vi'),
        ];
        if ($systemWarehouseId === 0
            && $this->is_default
            && blank($this->location)
            && in_array($this->name, $knownSystemNames, true)
            && static::query()->count() === 1) {
            return __('ui.system_reset.default_warehouse');
        }

        return $this->name;
    }
    public static function defaultId(): int { return (int) static::query()->where('is_default',true)->value('id') ?: (int) static::query()->value('id'); }
}
