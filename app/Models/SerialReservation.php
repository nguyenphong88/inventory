<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerialReservation extends Model
{
    protected $fillable = [
        'serial_number_id', 'serial_key', 'serial_text', 'user_id', 'session_key',
        'tab_token', 'context', 'expires_at',
    ];

    protected $casts = ['expires_at' => 'datetime'];

    public function serialNumber(): BelongsTo
    {
        return $this->belongsTo(SerialNumber::class);
    }
}
