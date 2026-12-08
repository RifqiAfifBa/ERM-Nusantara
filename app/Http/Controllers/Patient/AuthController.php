<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Login pasien memakai NIK 16 digit dan kata sandi mandiri.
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

        return Inertia::render('Patient/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nik' => ['required', 'digits:16'],
            'password' => ['required', 'string'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::query()
            ->where('nik', $credentials['nik'])
            ->where('role', User::ROLE_PASIEN)
            ->first();

        // Akun baru atau baru direset diarahkan ke aktivasi sebelum mencoba login.
        if ($user instanceof User && ! $user->is_password_set) {
            return redirect()
                ->route('pasien.aktivasi', ['nik' => $credentials['nik']])
                ->with('success', 'Akun Anda belum aktif. Verifikasi tanggal lahir lalu buat kata sandi.');
        }

        if (! Auth::attempt([
            'nik' => $credentials['nik'],
            'password' => $credentials['password'],
        ], false)) {
            return back()
                ->withErrors(['nik' => 'NIK atau kata sandi tidak sesuai. Periksa kembali data Anda.'])
                ->onlyInput('nik');
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isPasien()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('pasien.login')
                ->withErrors(['nik' => 'Akun ini tidak dapat digunakan di portal pasien.']);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('pasien.dashboard'))
            ->with('success', 'Selamat datang kembali, '.$user->full_name.'.');
    }
}
