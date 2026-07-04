<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingAccount extends Model
{
    protected $fillable = ['name', 'type', 'opening_balance', 'active'];
    protected $casts = ['opening_balance' => 'int', 'active' => 'boolean'];

    public function transactions(): HasMany { return $this->hasMany(AccountingTransaction::class, 'account_id'); }

    public function getCurrentBalanceAttribute(): int
    {
        $receipts = (int) $this->transactions()->where('direction', 'receipt')->sum('amount');
        $payments = (int) $this->transactions()->where('direction', 'payment')->sum('amount');
        return (int) $this->opening_balance + $receipts - $payments;
    }
}
