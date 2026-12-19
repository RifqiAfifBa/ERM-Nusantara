<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Support\ClinicCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ringkasan antrean pribadi dokter untuk satu hari praktik.
 */
class DashboardController extends Controller
{
    public function index(Request $request, ClinicCatalog $catalog): Response
    {
        /** @var User $doctor */
        $doctor = $request->user();
        $profile = $catalog->doctorProfile($doctor->full_name);

        $appointments = Appointment::query()
            ->today()
            ->where('doctor_name', $doctor->full_name)
            ->with(['patient', 'encounter.medicalRecord'])
            ->orderByRaw(
                "CASE status WHEN 'IN_PROGRESS' THEN 0 WHEN 'WAITING' THEN 1 "
                ."WHEN 'COMPLETED' THEN 2 WHEN 'SKIPPED' THEN 3 ELSE 4 END",
            )
            ->orderBy('queue_number')
            ->get();

        $queues = $appointments
            ->map(fn (Appointment $appointment): array => $this->queuePayload($appointment))
            ->values()
            ->all();

        $currentQueue = collect($queues)->firstWhere('status', Appointment::STATUS_IN_PROGRESS);
        $waiting = $appointments->where('status', Appointment::STATUS_WAITING)->count();
        $completed = $appointments->where('status', Appointment::STATUS_COMPLETED)->count();
        $skipped = $appointments->where('status', Appointment::STATUS_SKIPPED)->count();

        return Inertia::render('Dokter/Dashboard', [
            'doctor' => [
                'user_id' => $doctor->user_id,
                'full_name' => $doctor->full_name,
                'username' => $doctor->username,
                'sip_number' => $doctor->sip_number ?? $profile['sip_number'],
                'str_number' => $doctor->str_number ?? $profile['str_number'],
                'specialization' => $profile['specialization'],
                'polyclinics' => $catalog->polyclinicNamesForDoctor($doctor->full_name),
            ],
            'stats' => [
                'waiting' => $waiting,
                'inProgress' => $appointments->where('status', Appointment::STATUS_IN_PROGRESS)->count(),
                'completed' => $completed,
                'skipped' => $skipped,
                'todayVisits' => $appointments->count(),
            ],
            'queues' => $queues,
            'currentQueue' => $currentQueue,
            'today' => [
                'iso' => today()->toDateString(),
                'label' => today()->translatedFormat('l, j F Y'),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function queuePayload(Appointment $appointment): array
    {
        $patient = $appointment->patient;
        $encounter = $appointment->encounter;
        $record = $encounter?->medicalRecord;

        return [
            'appointment_id' => $appointment->appointment_id,
            'queue_number' => $appointment->queue_number,
            'polyclinic_name' => $appointment->polyclinic_name,
            'doctor_name' => $appointment->doctor_name,
            'status' => $appointment->status,
            'call_count' => (int) $appointment->call_count,
            'is_emergency' => (bool) $appointment->is_emergency,
            'called_at' => $appointment->called_at?->toIso8601String(),
            'visit_date' => $appointment->visit_date?->toDateString(),
            'encounter_id' => $encounter?->encounter_id,
            'record_id' => $record?->record_id,
            'can_recall' => $appointment->status === Appointment::STATUS_IN_PROGRESS
                && (int) $appointment->call_count < 3,
            'can_skip' => in_array($appointment->status, [Appointment::STATUS_WAITING, Appointment::STATUS_IN_PROGRESS], true)
                && (int) $appointment->call_count >= 3,
            'patient' => [
                'patient_id' => $patient->patient_id,
                'nik' => $patient->nik,
                'no_rm' => $patient->no_rm,
                'full_name' => $patient->full_name,
                'birth_date' => $patient->birth_date?->toDateString(),
                'age' => $patient->birth_date?->age,
                'phone_number' => $patient->phone_number,
                'allergy_notes' => $patient->allergy_notes,
            ],
        ];
    }
}
