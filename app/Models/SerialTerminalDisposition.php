<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable document for a serial that has finally left controlled stock.
 * A serial never changes warehouse for this operation; its physical location
 * is cleared only when the corresponding negative stock movement is recorded.
 */
class SerialTerminalDisposition extends Model
{
    public const TYPE_SUPPLIER_RETURN = 'supplier_return';
    public const TYPE_LIQUIDATION = 'liquidation';
    public const TYPE_SCRAP = 'scrap';

    protected $fillable = [
        'code', 'serial_number_id', 'warehouse_id', 'source_document_id',
        'source_document_item_id', 'partner_id', 'type', 'reason', 'note',
        'authorized_by', 'processed_at', 'idempotency_key',
    ];

    protected $casts = ['processed_at' => 'datetime'];

    public function serialNumber(): BelongsTo { return $this->belongsTo(SerialNumber::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function sourceDocument(): BelongsTo { return $this->belongsTo(InventoryDocument::class, 'source_document_id'); }
    public function sourceDocumentItem(): BelongsTo { return $this->belongsTo(DocumentItem::class, 'source_document_item_id'); }
    public function partner(): BelongsTo { return $this->belongsTo(Partner::class); }
    public function authorizer(): BelongsTo { return $this->belongsTo(User::class, 'authorized_by'); }
}
