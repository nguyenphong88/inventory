<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseFulfillmentSerial extends Model
{
    protected $fillable = [
        'document_item_id',
        'serial_number_id',
        'active_serial_number_id',
        'scanned_by',
        'released_at',
    ];

    protected $casts = ['released_at' => 'datetime'];

    public function documentItem(): BelongsTo
    {
        return $this->belongsTo(DocumentItem::class);
    }

    public function serialNumber(): BelongsTo
    {
        return $this->belongsTo(SerialNumber::class);
    }

    public function activeSerialNumber(): BelongsTo
    {
        return $this->belongsTo(SerialNumber::class, 'active_serial_number_id');
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
