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
                'logo_url' => $store->logo_path ? asset('storage/'.$store->logo_path) : null,
                'qris_url' => $store->qris_path ? asset('storage/'.$store->qris_path) : null,
                'bank_details' => $store->bank_details ?? [],
            ],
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
            'logo_path' => $request->hasFile('logo') ? $request->file('logo')->store('logos', 'public') : $settings->logo_path,
            'qris_path' => $request->hasFile('qris') ? $request->file('qris')->store('qris', 'public') : $settings->qris_path,
            'bank_details' => [
                'bca' => $data['bank_bca'] ?? null,
                'bri' => $data['bank_bri'] ?? null,
                'mandiri' => $data['bank_mandiri'] ?? null,
            ],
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
