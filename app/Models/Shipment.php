<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    protected $fillable = ['shipping_method_id', 'document_id', 'warranty_case_id', 'staff_id', 'stage', 'direction', 'method_name', 'carrier_name', 'tracking_code', 'contact_name', 'contact_phone', 'cost', 'charge_amount', 'payer', 'status', 'show_on_print', 'note'];
    protected $casts = ['cost' => 'int', 'charge_amount' => 'int', 'show_on_print' => 'bool'];

    public function method(): BelongsTo { return $this->belongsTo(ShippingMethod::class, 'shipping_method_id'); }
    public function document(): BelongsTo { return $this->belongsTo(InventoryDocument::class, 'document_id'); }
    public function warrantyCase(): BelongsTo { return $this->belongsTo(WarrantyCase::class); }
    public function staff(): BelongsTo { return $this->belongsTo(User::class, 'staff_id'); }
}
