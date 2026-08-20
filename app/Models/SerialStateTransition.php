<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerialStateTransition extends Model
{
    protected $fillable = [
        'serial_number_id', 'inventory_return_item_id', 'warehouse_id',
        'serial_terminal_disposition_id',
        'from_zone_id', 'to_zone_id', 'actor_id', 'action', 'inspection_result',
        'before_state', 'after_state', 'reason', 'idempotency_key',
    ];

    protected $casts = ['before_state' => 'array', 'after_state' => 'array'];

    public function serialNumber(): BelongsTo { return $this->belongsTo(SerialNumber::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
    public function fromZone(): BelongsTo { return $this->belongsTo(InventoryZone::class, 'from_zone_id'); }
    public function toZone(): BelongsTo { return $this->belongsTo(InventoryZone::class, 'to_zone_id'); }
    public function inventoryReturnItem(): BelongsTo { return $this->belongsTo(InventoryReturnItem::class); }
    public function terminalDisposition(): BelongsTo { return $this->belongsTo(SerialTerminalDisposition::class, 'serial_terminal_disposition_id'); }
}
