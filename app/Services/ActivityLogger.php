<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLogger
{
    public static function log(string $action, string $description, ?Model $subject = null, ?int $userId = null): void
    {
        ActivityLog::create([
            'user_id'      => $userId ?? auth()->id(),
            'action'       => $action,
            'description'  => Str::limit($description, 480, ''),
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id'   => $subject?->getKey(),
            'ip_address'   => request()?->ip(),
            'user_agent'   => Str::limit((string) request()?->userAgent(), 250, ''),
        ]);
    }
}
