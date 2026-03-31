<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public static function log(
        string $action,
        ?Model $subject = null,
        ?int $siteId = null,
        string $actor = 'admin',
        ?array $properties = null,
    ): ActivityLog {
        return ActivityLog::create([
            'site_id' => $siteId ?? ($subject && method_exists($subject, 'site') ? $subject->site_id ?? null : null),
            'actor' => $actor,
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
        ]);
    }
}
