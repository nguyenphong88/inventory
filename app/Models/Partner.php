<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Partner extends Model {
    protected $fillable = ['role', 'type', 'name', 'phone', 'address', 'tax_code', 'representative', 'invoice_email', 'tax_status', 'tax_authority', 'tax_lookup_source', 'tax_lookup_at'];
    protected $casts = ['tax_lookup_at' => 'datetime'];
    public function documents(): HasMany { return $this->hasMany(InventoryDocument::class); }
}
