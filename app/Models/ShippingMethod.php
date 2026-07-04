<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingMethod extends Model
{
    protected $fillable = ['name', 'type', 'contact_name', 'contact_phone', 'tracking_url_template', 'requires_staff', 'requires_tracking_code', 'active'];
    protected $casts = ['requires_staff' => 'bool', 'requires_tracking_code' => 'bool', 'active' => 'bool'];

    public function shipments(): HasMany { return $this->hasMany(Shipment::class); }
}
