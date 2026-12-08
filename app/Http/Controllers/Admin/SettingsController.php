<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Profil admin dan informasi keamanan operasional. Identitas fasilitas bersifat konfigurasi.
 */
class SettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Admin/Settings', [
            'profile' => [
                'full_name' => $user->full_name,
                'username' => $user->username,
                'last_updated' => $user->updated_at?->toIso8601String(),
            ],
            'facility' => config('clinic.hospital'),
            'security' => [
                'session_driver' => config('session.driver'),
                'cache_store' => config('cache.default'),
                'queue_connection' => config('queue.default'),
                'audit_mode' => 'Tabel audit bersifat INSERT-only melalui trigger basis data.',
                'encryption' => 'Data medis sensitif dienkripsi AES-256 dengan APP_KEY.',
            ],
        ]);
    }

    public function updateProfile(Request $request, AuditTrail $auditTrail): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => [
                'required',
                'string',
                'alpha_dash',
                'min:4',
                'max:30',
                Rule::unique('users', 'username')->ignore($user->user_id, 'user_id'),
            ],
        ], [
            'full_name.required' => 'Nama lengkap admin wajib diisi.',
            'username.required' => 'Username admin wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan akun lain.',
        ]);

        $user->fill($data)->save();

        $auditTrail->record(
            AuditLog::ACTION_UPDATE_PROFILE,
            'user:'.$user->user_id,
        );

        return back()->with('success', 'Profil admin berhasil diperbarui.');
    }

    public function updatePassword(Request $request, AuditTrail $auditTrail): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'confirmed',
                'different:current_password',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        if (! Hash::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $user->password_hash = $data['password'];
        $user->save();
        $request->session()->regenerate();

        $auditTrail->record(
            AuditLog::ACTION_UPDATE_PASSWORD,
            'user:'.$user->user_id,
        );

        return back()->with('success', 'Kata sandi admin berhasil diperbarui.');
    }
}
