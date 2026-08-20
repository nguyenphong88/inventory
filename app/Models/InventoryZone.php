<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryZone extends Model
{
    public const SELLABLE = 'sellable';
    public const QUARANTINE = 'quarantine';
    public const DEFECTIVE = 'defective';

    protected $fillable = ['warehouse_id', 'code', 'name', 'is_system', 'active'];
    protected $casts = ['is_system' => 'bool', 'active' => 'bool'];

    public static function ensureSystemZones(int $warehouseId): array
    {
        $zones = [];
        foreach ([
            self::SELLABLE => 'Khu hàng có thể bán',
            self::QUARANTINE => 'Hàng chờ kiểm tra',
            self::DEFECTIVE => 'Kho hàng lỗi',
        ] as $code => $name) {
            $zones[$code] = static::query()->updateOrCreate(
                ['warehouse_id' => $warehouseId, 'code' => $code],
                ['name' => $name, 'is_system' => true, 'active' => true]
            );
        }

        return $zones;
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function serialNumbers(): HasMany
    {
        return $this->hasMany(SerialNumber::class);
    }
}
