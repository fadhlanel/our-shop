<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStoreSettingRequest;
use App\Models\ActivityLog;
use App\Models\StoreSetting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(): Response
    {
        $logs = ActivityLog::with('user:id,name')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'title' => trim(($log->user?->name ?? 'Sistem').' '.($log->metadata['title'] ?? $log->action)),
                'detail' => $log->metadata['detail'] ?? null,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        $store = StoreSetting::current();

        return Inertia::render('Settings/Index', [
            'storeSetting' => [
                'name' => $store->name,
                'address_contact' => $store->address_contact ?? '',
                'receipt_footer' => $store->receipt_footer ?? '',
            ],
            'activityLogs' => $logs,
        ]);
    }

    public function updateStore(UpdateStoreSettingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $settings = StoreSetting::query()->first();

        if (!$settings) {
            $settings = new StoreSetting(['name' => StoreSetting::DEFAULT_NAME]);
        }

        $settings->fill([
            'name' => $data['name'],
            'address_contact' => filled($data['address_contact'] ?? null) ? $data['address_contact'] : null,
            'receipt_footer' => filled($data['receipt_footer'] ?? null) ? $data['receipt_footer'] : StoreSetting::DEFAULT_FOOTER,
        ])->save();

        $this->activity->log(
            $request->user(),
            'settings.updated',
            'memperbarui pengaturan toko',
            'Pengaturan Toko • Nama toko '.$settings->name,
            $settings,
        );

        return back()->with('success', 'Pengaturan toko berhasil disimpan.');
    }
}
