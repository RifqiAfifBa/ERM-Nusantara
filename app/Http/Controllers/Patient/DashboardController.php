<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Beranda dan riwayat pasien. Data diambil hanya dari NIK milik sesi aktif.
 */
class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $patient = $this->resolvePatient($request);

        $todayQueue = $patient->appointments()
            ->whereDate('visit_date', today())
            ->with('medicalRecord')
            ->orderByRaw(
                "CASE status WHEN 'IN_PROGRESS' THEN 0 WHEN 'WAITING' THEN 1 "
                ."WHEN 'COMPLETED' THEN 2 WHEN 'SKIPPED' THEN 3 ELSE 4 END",
            )
            ->orderBy('queue_number')
            ->first();

        $recentRecords = $patient->medicalRecords()
            ->with(['encounter.appointment', 'prescriptions'])
            ->withCount('prescriptions')
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->limit(5)
            ->get();

        $latestRecord = $recentRecords->first();

        return Inertia::render('Patient/Dashboard', [
            'patient' => $this->patientSummary($patient),
            'todayQueue' => $todayQueue instanceof Appointment
                ? $this->formatAppointment($todayQueue)
                : null,
            'history' => $recentRecords
                ->map(fn (MedicalRecord $record): array => $this->formatRecord($record))
                ->values(),
            'latestRecord' => $latestRecord instanceof MedicalRecord
                ? $this->formatRecord($latestRecord)
                : null,
            'stats' => $this->stats($patient),
        ]);
    }

    public function history(Request $request): Response
    {
        $patient = $this->resolvePatient($request);

        $records = $patient->medicalRecords()
            ->with(['encounter.appointment', 'prescriptions'])
            ->withCount('prescriptions')
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (MedicalRecord $record): array => $this->formatRecord($record));

        return Inertia::render('Patient/History', [
            'patient' => $this->patientSummary($patient),
            'records' => $records,
            'stats' => $this->stats($patient),
        ]);
    }

    private function resolvePatient(Request $request): Patient
    {
        $patient = $request->user()?->patient;

        if (! $patient instanceof Patient) {
            abort(403, 'Akun Anda belum terhubung dengan data pasien rumah sakit.');
        }

        return $patient;
    }

    /**
     * @return array<string, mixed>
     */
    private function patientSummary(Patient $patient): array
    {
        return [
            'patient_id' => $patient->patient_id,
            'nik' => $patient->nik,
            'masked_nik' => Str::mask($patient->nik, '*', 4, 8),
            'full_name' => $patient->full_name,
            'birth_date' => $patient->birth_date?->toDateString(),
            'age' => $patient->birth_date?->age,
            'phone_number' => $patient->phone_number,
            'allergy_notes' => $patient->allergy_notes,
            'initials' => $this->initials($patient->full_name),
            'member_since' => $patient->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, int|string|bool|null>
     */
    private function formatAppointment(Appointment $appointment): array
    {
        return [
            'appointment_id' => $appointment->appointment_id,
            'queue_number' => $appointment->queue_number,
            'polyclinic_name' => $appointment->polyclinic_name,
            'doctor_name' => $appointment->doctor_name,
            'status' => $appointment->status,
            'status_label' => match ($appointment->status) {
                Appointment::STATUS_WAITING => 'MENUNGGU',
                Appointment::STATUS_IN_PROGRESS => 'MASUK RUANGAN',
                Appointment::STATUS_COMPLETED => 'SELESAI',
                Appointment::STATUS_SKIPPED => 'TERLEWAT',
                default => 'BATAL',
            },
            'call_count' => (int) $appointment->call_count,
            'is_emergency' => (bool) $appointment->is_emergency,
            'visit_date' => $appointment->visit_date?->toDateString(),
            'record_id' => $appointment->medicalRecord?->record_id,
            'has_record' => $appointment->medicalRecord !== null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRecord(MedicalRecord $record): array
    {
        $appointment = $record->encounter?->appointment;

        return [
            'record_id' => $record->record_id,
            'visit_date' => $appointment?->visit_date?->toDateString(),
            'polyclinic_name' => $appointment?->polyclinic_name,
            'doctor_name' => $appointment?->doctor_name,
            'doctor_signature' => $record->doctor_signature,
            'icd10_code' => $record->icd10_code,
            'icd10_description' => $record->icd10_description,
            'icd9_code' => $record->icd9_code,
            'icd9_description' => $record->icd9_description,
            'referral_type' => $record->referral_type,
            'referral_target' => $record->referral_target,
            'created_at' => $record->created_at?->toIso8601String(),
            'prescription_count' => (int) ($record->prescriptions_count ?? $record->prescriptions->count()),
            'medications' => $record->prescriptions
                ->map(fn (Prescription $prescription): array => [
                    'prescription_id' => $prescription->prescription_id,
                    'name' => $prescription->medication_name,
                    'dosage' => $prescription->dosage,
                    'instruction' => $prescription->instruction_schedule,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array{totalVisits: int, totalPrescriptions: int, lastVisitDate: string|null, activeQueue: int}
     */
    private function stats(Patient $patient): array
    {
        $lastVisit = $patient->medicalRecords()
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->first();

        return [
            'totalVisits' => $patient->medicalRecords()->count(),
            'totalPrescriptions' => Prescription::query()
                ->whereHas('medicalRecord', fn ($query) => $query->where('patient_id', $patient->patient_id))
                ->count(),
            'lastVisitDate' => $lastVisit?->created_at?->toDateString(),
            'activeQueue' => $patient->appointments()
                ->whereDate('visit_date', today())
                ->whereIn('status', [Appointment::STATUS_WAITING, Appointment::STATUS_IN_PROGRESS])
                ->count(),
        ];
    }

    private function initials(string $name): string
    {
        return Str::of($name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }
}
