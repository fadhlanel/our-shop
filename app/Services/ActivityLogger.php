<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public function log(User|int|null $user, string $action, string $title, ?string $detail = null, ?Model $subject = null, array $extra = []): ActivityLog
    {
        $userId = $user instanceof User ? $user->id : $user;

        return ActivityLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => array_merge(['title' => $title, 'detail' => $detail], $extra),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
