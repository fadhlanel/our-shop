<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(): Response
    {
        $logs = ActivityLog::with('user:id,name')
            ->latest('id')
            ->paginate(20)
            ->through(fn (ActivityLog $log) => [
                'id' => $log->id,
                'title' => trim(($log->user?->name ?? 'Sistem').' '.($log->metadata['title'] ?? $log->action)),
                'detail' => $log->metadata['detail'] ?? null,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('ActivityLogs/Index', [
            'activityLogs' => $logs,
        ]);
    }
}
