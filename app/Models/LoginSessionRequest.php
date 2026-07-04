<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginSessionRequest extends Model
{
    protected $fillable = ['user_id', 'token', 'current_session_id', 'new_session_id', 'ip_address', 'user_agent', 'status', 'expires_at', 'resolved_at'];
    protected $casts = ['expires_at' => 'datetime', 'resolved_at' => 'datetime'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
