<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Login khusus staf internal. Peran PASIEN tidak boleh masuk lewat pintu ini.
 */
class AuthController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            return redirect()->route(
                $user->isAdmin() ? 'admin.dashboard' : 'pasien.dashboard',
            );
        }

        return Inertia::render('Admin/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username admin wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ], false)) {
            return back()
                ->withErrors(['username' => 'Username atau kata sandi admin tidak sesuai.'])
                ->onlyInput('username');
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isAdmin() || ! $user->is_password_set) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login')
                ->withErrors(['username' => 'Akun ini bukan akun admin yang aktif.'])
                ->withInput(['username' => $credentials['username']]);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('success', 'Selamat datang, '.$user->full_name.'.');
    }
}
