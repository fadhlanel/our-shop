<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStoreSettingRequest;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Format;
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
        $users = User::with('role:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'role_id' => $u->role_id,
                'role_name' => Format::roleLabel($u->role?->name),
                'is_active' => $u->is_active,
            ]);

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
            'users' => $users,
            'roles' => Role::orderBy('id')->get(['id', 'name'])->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => Format::roleLabel($r->name),
            ]),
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
