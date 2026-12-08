<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Aktivasi dua langkah: cocokkan NIK + tanggal lahir, lalu simpan kata sandi Bcrypt.
 */
class ActivationController extends Controller
{
    private const SESSION_KEY = 'patient_activation';

    private const VERIFICATION_TTL_MINUTES = 10;

    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            return redirect()->route(
                $user->isAdmin() ? 'admin.dashboard' : 'pasien.dashboard',
            );
        }

        $activation = $request->session()->get(self::SESSION_KEY);

        if (is_array($activation) && $this->isVerificationExpired($activation)) {
            $request->session()->forget(self::SESSION_KEY);
            $activation = null;
        }

        return Inertia::render('Patient/Activation', [
            'verified' => is_array($activation),
            'patientName' => $activation['patient_name'] ?? null,
            'prefillNik' => $activation['nik'] ?? $request->query('nik'),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'digits:16'],
            'birth_date' => ['required', 'date_format:Y-m-d'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.date_format' => 'Format tanggal lahir tidak valid.',
        ]);

        $patient = Patient::query()->where('nik', $data['nik'])->first();
        $user = User::query()
            ->where('nik', $data['nik'])
            ->where('role', User::ROLE_PASIEN)
            ->first();

        if (! $patient instanceof Patient || ! $user instanceof User) {
            return back()
                ->withErrors(['nik' => 'Data NIK dan tanggal lahir tidak cocok dengan arsip rumah sakit.'])
                ->onlyInput('nik');
        }

        if ($user->is_password_set) {
            return back()
                ->withErrors(['nik' => 'Akun sudah aktif. Silakan masuk menggunakan kata sandi Anda.'])
                ->onlyInput('nik');
        }

        if (! $patient->birth_date->isSameDay($data['birth_date'])) {
            return back()
                ->withErrors(['nik' => 'Data NIK dan tanggal lahir tidak cocok dengan arsip rumah sakit.'])
                ->onlyInput('nik');
        }

        $request->session()->put(self::SESSION_KEY, [
            'user_id' => $user->user_id,
            'nik' => $user->nik,
            'patient_name' => $patient->full_name,
            'verified_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('pasien.aktivasi')
            ->with('success', 'Identitas berhasil diverifikasi. Buat kata sandi baru Anda.');
    }

    public function store(Request $request, AuditTrail $auditTrail): RedirectResponse
    {
        $activation = $request->session()->get(self::SESSION_KEY);

        if (! is_array($activation) || $this->isVerificationExpired($activation)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('pasien.aktivasi')
                ->withErrors(['nik' => 'Sesi verifikasi kedaluwarsa. Ulangi verifikasi identitas.']);
        }

        $data = $request->validate([
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::query()
            ->where('user_id', $activation['user_id'])
            ->where('role', User::ROLE_PASIEN)
            ->where('is_password_set', false)
            ->first();

        if (! $user instanceof User) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('pasien.login')
                ->withErrors(['nik' => 'Akun tidak dapat diaktifkan lagi. Hubungi petugas pendaftaran.']);
        }

        $user->password_hash = $data['password'];
        $user->is_password_set = true;
        $user->save();

        $auditTrail->record(
            AuditLog::ACTION_ACTIVATE_ACCOUNT,
            'user:'.$user->user_id,
            $user,
        );

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('pasien.dashboard')
            ->with('success', 'Akun Anda aktif. Simpan kata sandi ini baik-baik.');
    }

    /**
     * @param  array{verified_at?: int}  $activation
     */
    private function isVerificationExpired(array $activation): bool
    {
        $verifiedAt = (int) ($activation['verified_at'] ?? 0);

        return now()->timestamp - $verifiedAt >= self::VERIFICATION_TTL_MINUTES * 60;
    }
}
