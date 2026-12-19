<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Patient;
use App\Support\ClinicCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ringkasan operasional harian: statistik, antrean, dan formulir pendaftaran.
 */
class DashboardController extends Controller
{
    public function index(Request $request, ClinicCatalog $catalog): Response
    {
        $today = today();

        $queues = Appointment::query()
            ->today()
            ->with('patient')
            ->orderByRaw(
                "CASE status WHEN 'IN_PROGRESS' THEN 0 WHEN 'WAITING' THEN 1 "
                ."WHEN 'COMPLETED' THEN 2 WHEN 'SKIPPED' THEN 3 ELSE 4 END",
            )
            ->orderBy('queue_number')
            ->get()
            ->map(fn (Appointment $appointment): array => [
                'appointment_id' => $appointment->appointment_id,
                'queue_number' => $appointment->queue_number,
                'polyclinic_name' => $appointment->polyclinic_name,
                'doctor_name' => $appointment->doctor_name,
                'status' => $appointment->status,
                'visit_date' => $appointment->visit_date->toDateString(),
                'patient' => [
                    'patient_id' => $appointment->patient->patient_id,
                    'nik' => $appointment->patient->nik,
                    'no_rm' => $appointment->patient->no_rm,
                    'full_name' => $appointment->patient->full_name,
                    'birth_date' => $appointment->patient->birth_date?->toDateString(),
                    'phone_number' => $appointment->patient->phone_number,
                    'allergy_notes' => $appointment->patient->allergy_notes,
                ],
            ]);

        $currentQueue = $queues->firstWhere('status', Appointment::STATUS_IN_PROGRESS);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'totalPatients' => Patient::query()->count(),
                'todayVisits' => Appointment::query()->today()->count(),
                'waitingQueue' => Appointment::query()
                    ->today()
                    ->where('status', Appointment::STATUS_WAITING)
                    ->count(),
                'completedRecords' => Appointment::query()
                    ->today()
                    ->where('status', Appointment::STATUS_COMPLETED)
                    ->count(),
            ],
            'queues' => $queues,
            'currentQueue' => $currentQueue,
            'polyclinics' => $catalog->frontendOptions(),
            'today' => [
                'iso' => $today->toDateString(),
                'label' => $today->translatedFormat('l, j F Y'),
            ],
        ]);
    }
}
