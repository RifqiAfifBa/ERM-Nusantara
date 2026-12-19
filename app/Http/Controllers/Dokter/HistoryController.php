<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Riwayat pasien yang ditangani dokter beserta akses koreksi RME.
 */
class HistoryController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $doctor */
        $doctor = $request->user();

        $records = MedicalRecord::query()
            ->where(function ($query) use ($doctor): void {
                $query->where('doctor_id', $doctor->user_id)
                    ->orWhereHas('encounter', fn ($encounter) => $encounter->where('doctor_id', $doctor->user_id));
            })
            ->with(['patient', 'encounter.appointment', 'prescriptions'])
            ->withCount('prescriptions')
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (MedicalRecord $record): array => $this->recordPayload($record));

        $completedToday = Appointment::query()
            ->today()
            ->where('doctor_name', $doctor->full_name)
            ->where('status', Appointment::STATUS_COMPLETED)
            ->with(['patient', 'encounter.medicalRecord'])
            ->orderBy('queue_number')
            ->get()
            ->map(fn (Appointment $appointment): array => [
                'appointment_id' => $appointment->appointment_id,
                'queue_number' => $appointment->queue_number,
                'polyclinic_name' => $appointment->polyclinic_name,
                'status' => $appointment->status,
                'is_emergency' => (bool) $appointment->is_emergency,
                'encounter_id' => $appointment->encounter?->encounter_id,
                'record_id' => $appointment->encounter?->medicalRecord?->record_id,
                'patient' => [
                    'patient_id' => $appointment->patient->patient_id,
                    'nik' => $appointment->patient->nik,
                    'no_rm' => $appointment->patient->no_rm,
                    'full_name' => $appointment->patient->full_name,
                    'allergy_notes' => $appointment->patient->allergy_notes,
                ],
            ])
            ->values()
            ->all();

        return Inertia::render('Dokter/History', [
            'records' => $records,
            'completedToday' => $completedToday,
            'stats' => [
                'totalRecords' => MedicalRecord::query()
                    ->where('doctor_id', $doctor->user_id)
                    ->count(),
                'completedToday' => count($completedToday),
            ],
            'doctor' => [
                'full_name' => $doctor->full_name,
                'sip_number' => $doctor->sip_number,
                'str_number' => $doctor->str_number,
            ],
            'today' => [
                'iso' => today()->toDateString(),
                'label' => today()->translatedFormat('l, j F Y'),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function recordPayload(MedicalRecord $record): array
    {
        $appointment = $record->encounter?->appointment;

        return [
            'record_id' => $record->record_id,
            'encounter_id' => $record->encounter_id,
            'visit_date' => $appointment?->visit_date?->toDateString(),
            'polyclinic_name' => $appointment?->polyclinic_name,
            'doctor_name' => $appointment?->doctor_name ?? $record->doctor?->full_name,
            'created_at' => $record->created_at?->toIso8601String(),
            'icd10_code' => $record->icd10_code,
            'icd10_description' => $record->icd10_description,
            'icd9_code' => $record->icd9_code,
            'icd9_description' => $record->icd9_description,
            'referral_type' => $record->referral_type,
            'referral_target' => $record->referral_target,
            'doctor_signature' => $record->doctor_signature,
            'prescription_count' => (int) ($record->prescriptions_count ?? $record->prescriptions->count()),
            'patient' => [
                'patient_id' => $record->patient?->patient_id,
                'nik' => $record->patient?->nik,
                'no_rm' => $record->patient?->no_rm,
                'full_name' => $record->patient?->full_name,
                'allergy_notes' => $record->patient?->allergy_notes,
            ],
            'medications' => $record->prescriptions
                ->map(fn (Prescription $prescription): array => [
                    'name' => $prescription->medication_name,
                    'dosage' => $prescription->dosage,
                    'instruction' => $prescription->instruction_schedule,
                ])
                ->values()
                ->all(),
            'pdf_url' => route('dokter.rme.pdf', ['record' => $record->record_id]),
        ];
    }
}
