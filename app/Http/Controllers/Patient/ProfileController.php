<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Services\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pasien hanya dapat memperbarui kontak dan catatan alergi; identitas dikelola petugas.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $patient = $this->resolvePatient($request);
        $user = $request->user();

        return Inertia::render('Patient/Profile', [
            'profile' => [
                'patient_id' => $patient->patient_id,
                'nik' => $patient->nik,
                'full_name' => $patient->full_name,
                'birth_date' => $patient->birth_date?->toDateString(),
                'age' => $patient->birth_date?->age,
                'phone_number' => $patient->phone_number,
                'allergy_notes' => $patient->allergy_notes,
                'member_since' => $user?->created_at?->toIso8601String(),
            ],
            'stats' => [
                'totalVisits' => $patient->medicalRecords()->count(),
                'totalAppointments' => $patient->appointments()->count(),
            ],
        ]);
    }

    public function update(Request $request, AuditTrail $auditTrail): RedirectResponse
    {
        $patient = $this->resolvePatient($request);

        $data = $request->validate([
            'phone_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)8[1-9][0-9]{7,10}$/',
            ],
            'allergy_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'phone_number.required' => 'Nomor WhatsApp wajib diisi.',
            'phone_number.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'allergy_notes.max' => 'Catatan alergi maksimal 500 karakter.',
        ]);

        $patient->fill($data)->save();

        $auditTrail->record(
            AuditLog::ACTION_UPDATE_PROFILE,
            'patient:'.$patient->patient_id,
        );

        return back()->with('success', 'Kontak dan catatan alergi berhasil diperbarui.');
    }

    public function updatePassword(Request $request, AuditTrail $auditTrail): RedirectResponse
    {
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

        return back()->with('success', 'Kata sandi portal berhasil diperbarui.');
    }

    private function resolvePatient(Request $request): Patient
    {
        $patient = $request->user()?->patient;

        if (! $patient instanceof Patient) {
            abort(403, 'Akun Anda belum terhubung dengan data pasien rumah sakit.');
        }

        return $patient;
    }
}
