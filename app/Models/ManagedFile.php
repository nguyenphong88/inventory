<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManagedFile extends Model
{
    protected $fillable = ['uploaded_by', 'original_name', 'stored_name', 'path', 'mime_type', 'size', 'category'];
    protected $casts = ['size' => 'int'];
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function isImage(): bool { return str_starts_with((string) $this->mime_type, 'image/'); }
}
