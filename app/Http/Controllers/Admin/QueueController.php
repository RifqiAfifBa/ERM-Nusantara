<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQueueEntryRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Services\AuditTrail;
use App\Services\QueueNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Loket memasukkan pasien terdaftar ke antrean hari ini dan hanya dapat
 * membatalkan antrean yang belum dipanggil ke ruang periksa.
 */
class QueueController extends Controller
{
    public function store(
        StoreQueueEntryRequest $request,
        QueueNumberService $queueNumbers,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        $data = $request->validated();
        $patient = Patient::query()->findOrFail($data['patient_id']);

        $hasActiveQueue = Appointment::query()
            ->today()
            ->active()
            ->where('patient_id', $patient->patient_id)
            ->where('polyclinic_name', $data['polyclinic_name'])
            ->exists();

        if ($hasActiveQueue) {
            return back()->withErrors([
                'patient_id' => "{$patient->full_name} sudah memiliki antrean aktif di {$data['polyclinic_name']} hari ini.",
            ]);
        }

        $appointment = DB::transaction(function () use ($data, $patient, $queueNumbers, $auditTrail): Appointment {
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

        return back()->with(
            'success',
            "{$patient->full_name} masuk antrean {$appointment->queue_number} di {$appointment->polyclinic_name}.",
        );
    }

    public function cancel(Appointment $appointment, AuditTrail $auditTrail): RedirectResponse
    {
        if (! $appointment->visit_date->isToday()) {
            return back()->with('error', 'Hanya antrean hari ini yang dapat dibatalkan.');
        }

        if ($appointment->status === Appointment::STATUS_IN_PROGRESS) {
            return back()->with('error', 'Pasien sedang dilayani dokter. Pembatalan tidak dapat dilakukan dari loket.');
        }

        if ($appointment->status === Appointment::STATUS_COMPLETED) {
            return back()->with('error', 'Antrean yang sudah selesai tidak dapat dibatalkan.');
        }

        if (in_array($appointment->status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_SKIPPED], true)) {
            return back()->with('error', 'Antrean ini sudah dibatalkan atau ditandai terlewat sebelumnya.');
        }

        $appointment->status = Appointment::STATUS_CANCELLED;
        $appointment->save();

        $auditTrail->record(
            AuditLog::ACTION_CANCEL_QUEUE,
            'appointment:'.$appointment->appointment_id,
        );

        return back()->with(
            'success',
            "Antrean {$appointment->queue_number} berhasil dibatalkan.",
        );
    }
}
