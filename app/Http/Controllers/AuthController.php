<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (!Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            $inactive = User::where('username', $credentials['username'])->where('is_active', false)->exists();

            return back()
                ->withErrors(['username' => $inactive ? 'Akun Anda dinonaktifkan. Hubungi pemilik toko.' : 'Username atau password salah.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $this->activity->log(Auth::user(), 'auth.login', 'masuk ke aplikasi', 'Autentikasi • Sesi baru');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->activity->log($request->user(), 'auth.logout', 'keluar dari aplikasi', 'Autentikasi • Sesi berakhir');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
