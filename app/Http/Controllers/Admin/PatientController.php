<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\QueueNumberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pencarian identitas, pendaftaran pasien/antrean baru, dan reset aktivasi akun.
 */
class PatientController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'q.required' => 'Masukkan minimal dua karakter NIK atau nama pasien.',
            'q.min' => 'Pencarian membutuhkan minimal dua karakter.',
        ]);

        $term = Str::of($validated['q'])->replace(['%', '_'], '')->trim()->toString();

        $patients = Patient::query()
            ->with('user')
            ->where(function ($query) use ($term): void {
                $query->where('nik', 'like', $term.'%')
                    ->orWhere('no_rm', 'like', $term.'%')
                    ->orWhere('full_name', 'like', '%'.$term.'%');
            })
            ->orderBy('full_name')
            ->limit(8)
            ->get()
            ->map(fn (Patient $patient): array => [
                'patient_id' => $patient->patient_id,
                'nik' => $patient->nik,
                'no_rm' => $patient->no_rm,
                'full_name' => $patient->full_name,
                'birth_date' => $patient->birth_date?->toDateString(),
                'phone_number' => $patient->phone_number,
                'allergy_notes' => $patient->allergy_notes,
                'has_portal_account' => $patient->user !== null,
                'is_password_set' => (bool) $patient->user?->is_password_set,
            ]);

        return response()->json(['patients' => $patients]);
    }

    public function store(
        StoreAppointmentRequest $request,
        QueueNumberService $queueNumbers,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        $data = $request->validated();

        if (Patient::query()->where('nik', $data['nik'])->exists()) {
            $hasActiveQueue = Appointment::query()
                ->today()
                ->active()
                ->whereHas('patient', fn ($query) => $query->where('nik', $data['nik']))
                ->where('polyclinic_name', $data['polyclinic_name'])
                ->exists();

            if ($hasActiveQueue) {
                return back()
                    ->withErrors([
                        'nik' => 'Pasien sudah memiliki antrean aktif pada poliklinik yang sama hari ini.',
                    ])
                    ->withInput();
            }
        }

        $appointment = DB::transaction(function () use ($data, $queueNumbers, $auditTrail): Appointment {
            $patient = Patient::query()->where('nik', $data['nik'])->first();

            if ($patient instanceof Patient) {
                $patient->fill([
                    'full_name' => $data['full_name'],
                    'birth_date' => $data['birth_date'],
                    'phone_number' => $data['phone_number'],
                ])->save();
            } else {
                $patient = Patient::create([
                    'nik' => $data['nik'],
                    'full_name' => $data['full_name'],
                    'birth_date' => $data['birth_date'],
                    'phone_number' => $data['phone_number'],
                    'allergy_notes' => null,
                ]);
            }

            $user = User::query()->where('nik', $data['nik'])->first();

            if ($user instanceof User && ! $user->isPasien()) {
                throw ValidationException::withMessages([
                    'nik' => 'NIK ini terdaftar sebagai akun staf dan tidak dapat didaftarkan sebagai pasien.',
                ]);
            }

            if ($user instanceof User) {
                $user->full_name = $data['full_name'];
                $user->save();
            } else {
                User::create([
                    'nik' => $data['nik'],
                    'username' => null,
                    'password_hash' => null,
                    'full_name' => $data['full_name'],
                    'role' => User::ROLE_PASIEN,
                    'is_password_set' => false,
                ]);
            }

            $appointment = Appointment::create([
                'patient_id' => $patient->patient_id,
                'queue_number' => $queueNumbers->next($data['polyclinic_name']),
                'polyclinic_name' => $data['polyclinic_name'],
                'doctor_name' => $data['doctor_name'],
                'status' => Appointment::STATUS_WAITING,
                'visit_date' => today(),
            ]);

            $auditTrail->record(
                AuditLog::ACTION_CREATE_APPOINTMENT,
                'appointment:'.$appointment->appointment_id,
            );

            return $appointment;
        });

        return redirect()
            ->route('admin.dashboard')
            ->with(
                'success',
                "Pendaftaran berhasil. Nomor antrean {$appointment->queue_number} atas nama {$data['full_name']}.",
            );
    }

    public function resetPassword(Patient $patient, AuditTrail $auditTrail): RedirectResponse
    {
        $user = User::query()
            ->where('nik', $patient->nik)
            ->where('role', User::ROLE_PASIEN)
            ->first();

        if (! $user instanceof User) {
            return back()->with('error', 'Akun portal untuk pasien ini tidak ditemukan.');
        }

        $user->password_hash = null;
        $user->is_password_set = false;
        $user->save();

        $auditTrail->record(
            AuditLog::ACTION_RESET_PASSWORD,
            'user:'.$user->user_id,
        );

        return back()->with(
            'success',
            "Kata sandi {$patient->full_name} direset. Pasien wajib melakukan aktivasi ulang dengan NIK dan tanggal lahir.",
        );
    }
}
