<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VatTax extends Model
{
    protected $fillable = ['name', 'rate', 'active'];
    protected $casts = ['rate' => 'decimal:2', 'active' => 'bool'];

    public function categories(): HasMany
    {
        return $this->hasMany(ProductCategory::class);
    }

    public function getDisplayNameAttribute(): string
    {
        $rate = rtrim(rtrim(number_format((float) $this->rate, 2, ',', '.'), '0'), ',');
        return trim($this->name . ' (' . $rate . '%)');
    }
}
