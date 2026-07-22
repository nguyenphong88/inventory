<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ActivityLogger
{
    public static function record(string $action, Model|string $subject, ?array $before, ?array $after, ?string $reason = null): void
    {
        $subjectType = $subject instanceof Model ? $subject::class : $subject;
        $subjectId = $subject instanceof Model ? $subject->getKey() : null;
        DB::table('activity_logs')->insert([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'before' => $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after' => $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            'reason' => $reason,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
