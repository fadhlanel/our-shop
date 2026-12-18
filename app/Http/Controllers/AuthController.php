<?php
namespace App\Http\Controllers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
class AuthController extends Controller
{
    public function create(): Response { return Inertia::render('Auth/Login'); }
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['username'=>'required|string','password'=>'required|string']);
        if (!Auth::attempt($credentials, $request->boolean('remember'))) return back()->withErrors(['username'=>'Username atau password salah.'])->onlyInput('username');
        $request->session()->regenerate(); return redirect()->intended(route('dashboard'));
    }
    public function destroy(Request $request): RedirectResponse { Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect()->route('login'); }
}
