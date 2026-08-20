<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryReturn extends Model
{
    public const TYPE_SUPPLIER = 'supplier_return';
    public const TYPE_CUSTOMER = 'customer_return';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_POSTED = 'posted';
    public const STATUS_VOIDED = 'voided';

    protected $fillable = [
        'type',
        'status',
        'code',
        'idempotency_key',
        'original_document_id',
        'warranty_case_id',
        'warranty_case_snapshot',
        'partner_id',
        'warehouse_id',
        'created_by',
        'return_date',
        'reason',
        'note',
        'return_shipping_bearer',
        'return_shipping_amount',
        'commercial_total',
        'debt_offset',
        'refund_due',
        'financial_status',
        'posted_at',
        'commercial_confirmed_at',
        'commercial_confirmed_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected $casts = [
        'return_date' => 'date',
        'posted_at' => 'datetime',
        'voided_at' => 'datetime',
        'commercial_total' => 'int',
        'return_shipping_amount' => 'int',
        'debt_offset' => 'int',
        'refund_due' => 'int',
        'warranty_case_snapshot' => 'array',
        'commercial_confirmed_at' => 'datetime',
    ];

    public static function types(): array
    {
        return [self::TYPE_SUPPLIER, self::TYPE_CUSTOMER];
    }

    public static function statuses(): array
    {
        return [self::STATUS_DRAFT, self::STATUS_POSTED, self::STATUS_VOIDED];
    }

    public function expectedOriginalDocumentType(): string
    {
        return $this->type === self::TYPE_SUPPLIER ? 'purchase' : 'sale';
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    public function isCommerciallyConfirmed(): bool
    {
        return $this->type === self::TYPE_CUSTOMER
            && $this->isPosted()
            && $this->commercial_confirmed_at !== null;
    }

    public function originalDocument(): BelongsTo
    {
        return $this->belongsTo(InventoryDocument::class, 'original_document_id');
    }

    public function warrantyCase(): BelongsTo
    {
        return $this->belongsTo(WarrantyCase::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function commercialConfirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'commercial_confirmed_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryReturnItem::class);
    }

    public function accountingTransactions(): HasMany
    {
        return $this->hasMany(AccountingTransaction::class);
    }
}
