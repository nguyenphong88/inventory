<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Warehouse extends Model {
    protected $fillable=['name','location','is_default','active'];
    protected $casts=['is_default'=>'bool','active'=>'bool'];
    public function serialNumbers(): HasMany { return $this->hasMany(SerialNumber::class); }
    public function stockMovements(): HasMany { return $this->hasMany(StockMovement::class); }
    public static function defaultId(): int { return (int) static::query()->where('is_default',true)->value('id') ?: (int) static::query()->value('id'); }
}
