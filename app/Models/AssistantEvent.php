<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantEvent extends Model
{
    protected $fillable = ['assistant_session_id', 'user_id', 'workflow_id', 'workflow_version', 'step_id', 'action', 'metadata'];
    protected $casts = ['metadata' => 'array'];

    public function session(): BelongsTo { return $this->belongsTo(AssistantSession::class, 'assistant_session_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
