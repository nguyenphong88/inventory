<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InventoryReturnItem extends Model
{
    public const DISPOSITION_RETURNED_SUPPLIER = 'returned_supplier';
    public const DISPOSITION_RESTOCK = 'restock';
    public const DISPOSITION_QUARANTINE = 'quarantine';

    protected $fillable = [
        'inventory_return_id',
        'original_document_item_id',
        'product_id',
        'serial_number_id',
        'quantity',
        'disposition',
        'unit_amount',
        'net_amount',
        'tax_amount',
        'gross_amount',
        'commercial_confirmed_at',
        'commercial_confirmed_by',
        'serial_claim_key',
        'previous_sold_at',
        'note',
    ];

    protected $casts = [
        'quantity' => 'int',
        'unit_amount' => 'int',
        'net_amount' => 'int',
        'tax_amount' => 'int',
        'gross_amount' => 'int',
        'serial_number_id' => 'int',
        'previous_sold_at' => 'datetime',
        'commercial_confirmed_at' => 'datetime',
    ];

    public static function dispositions(): array
    {
        return [
            self::DISPOSITION_RETURNED_SUPPLIER,
            self::DISPOSITION_RESTOCK,
            self::DISPOSITION_QUARANTINE,
        ];
    }

    public static function serialClaimKey(int $originalDocumentItemId, int $serialNumberId): string
    {
        return $originalDocumentItemId.':'.$serialNumberId;
    }

    public function inventoryReturn(): BelongsTo
    {
        return $this->belongsTo(InventoryReturn::class);
    }

    public function originalDocumentItem(): BelongsTo
    {
        return $this->belongsTo(DocumentItem::class, 'original_document_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function serialNumber(): BelongsTo
    {
        return $this->belongsTo(SerialNumber::class);
    }

    public function stockMovement(): HasOne
    {
        return $this->hasOne(StockMovement::class)
            ->whereNull('reversal_of_stock_movement_id');
    }
}
