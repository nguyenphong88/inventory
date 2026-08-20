<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAsset extends Model
{
    protected $fillable = [
        'serial_number_id', 'customer_id', 'customer_name_snapshot', 'customer_phone_snapshot',
        'product_description', 'first_warranty_case_id', 'needs_review', 'review_note',
    ];

    protected $casts = ['needs_review' => 'boolean'];

    public function serialNumber(): BelongsTo { return $this->belongsTo(SerialNumber::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Partner::class, 'customer_id'); }
    public function firstWarrantyCase(): BelongsTo { return $this->belongsTo(WarrantyCase::class, 'first_warranty_case_id'); }
}
