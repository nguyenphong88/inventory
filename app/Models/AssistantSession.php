<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssistantSession extends Model
{
    protected $fillable = ['user_id', 'workflow_id', 'workflow_version', 'current_step', 'status', 'context', 'last_activity_at'];
    protected $casts = ['context' => 'array', 'last_activity_at' => 'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function events(): HasMany { return $this->hasMany(AssistantEvent::class); }
}
