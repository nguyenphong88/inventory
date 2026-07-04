<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingTransaction extends Model
{
    protected $fillable = ['account_id', 'document_id', 'partner_id', 'created_by', 'direction', 'source', 'category', 'transaction_date', 'amount', 'reference', 'note'];
    protected $casts = ['transaction_date' => 'date', 'amount' => 'int'];

    public function account(): BelongsTo { return $this->belongsTo(AccountingAccount::class); }
    public function document(): BelongsTo { return $this->belongsTo(InventoryDocument::class, 'document_id'); }
    public function partner(): BelongsTo { return $this->belongsTo(Partner::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
