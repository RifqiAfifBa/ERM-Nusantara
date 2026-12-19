<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Login dokter memakai username dan kata sandi khusus peran DOKTER.
 */
class AuthController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            return redirect()->route($user->homeRouteName());
        }

        return Inertia::render('Dokter/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username dokter wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ], false)) {
            return back()
                ->withErrors(['username' => 'Username atau kata sandi dokter tidak sesuai.'])
                ->onlyInput('username');
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isDokter() || ! $user->is_active || ! $user->is_password_set) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('dokter.login')
                ->withErrors(['username' => 'Akun ini bukan akun dokter yang aktif.'])
                ->withInput(['username' => $credentials['username']]);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('dokter.dashboard'))
            ->with('success', 'Selamat datang, '.$user->full_name.'.');
    }
}
