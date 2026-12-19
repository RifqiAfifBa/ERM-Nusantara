<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Layar antrean publik untuk TV ruang tunggu. Halaman ini hanya menampilkan
 * nomor antrean, nama panggilan, dan tujuan poliklinik tanpa data identitas.
 */
class PublicQueueDisplayController extends Controller
{
    public function index(): Response
    {
        $queues = Appointment::query()
            ->today()
            ->with('patient')
            ->orderBy('queue_number')
            ->get();

        $currentQueue = $queues
            ->where('status', Appointment::STATUS_IN_PROGRESS)
            ->sortByDesc(fn (Appointment $appointment): int => $appointment->called_at?->getTimestamp() ?? 0)
            ->first();

        return Inertia::render('Public/QueueDisplay', [
            'facility' => config('clinic.hospital.name'),
            'today' => [
                'iso' => today()->toDateString(),
                'label' => today()->translatedFormat('l, j F Y'),
            ],
            'currentQueue' => $currentQueue instanceof Appointment
                ? $this->queuePayload($currentQueue)
                : null,
            'waitingQueues' => $queues
                ->where('status', Appointment::STATUS_WAITING)
                ->values()
                ->map(fn (Appointment $appointment): array => $this->queuePayload($appointment))
                ->all(),
            'stats' => [
                'waiting' => $queues->where('status', Appointment::STATUS_WAITING)->count(),
                'completed' => $queues->where('status', Appointment::STATUS_COMPLETED)->count(),
            ],
            'pollIntervalMs' => 5000,
        ]);
    }

    /**
     * @return array{
     *     appointment_id: int,
     *     queue_number: string,
     *     patient_name: string,
     *     polyclinic_name: string,
     *     doctor_name: string,
     *     status: string,
     *     call_count: int,
     *     called_at: string|null,
     *     updated_at: string|null
     * }
     */
    private function queuePayload(Appointment $appointment): array
    {
        return [
            'appointment_id' => $appointment->appointment_id,
            'queue_number' => $appointment->queue_number,
            'patient_name' => $appointment->patient->full_name,
            'polyclinic_name' => $appointment->polyclinic_name,
            'doctor_name' => $appointment->doctor_name,
            'status' => $appointment->status,
            'call_count' => (int) $appointment->call_count,
            'called_at' => $appointment->called_at?->toIso8601String(),
            'updated_at' => $appointment->updated_at?->toIso8601String(),
        ];
    }
}
