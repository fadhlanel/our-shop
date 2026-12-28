<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $user = User::create($data);
        $user->load('role');

        $this->activity->log(
            $request->user(),
            'user.created',
            "menambahkan pengguna {$user->name}",
            'Manajemen Pengguna • Role '.Format::roleLabel($user->role?->name),
            $user,
        );

        return back()->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if ($request->user()->is($user) && !$data['is_active']) {
            throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }
        if ($request->user()->is($user) && (int) $data['role_id'] !== (int) $user->role_id) {
            throw ValidationException::withMessages(['role_id' => 'Anda tidak dapat mengubah role akun sendiri.']);
        }

        if (!filled($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);
        $user->load('role');

        $this->activity->log(
            $request->user(),
            'user.updated',
            "memperbarui pengguna {$user->name}",
            'Manajemen Pengguna • Role '.Format::roleLabel($user->role?->name).' • '.($user->is_active ? 'Aktif' : 'Nonaktif'),
            $user,
        );

        return back()->with('success', "Pengguna {$user->name} berhasil diperbarui.");
    }
}
