<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Services\AuditTrail;
use Illuminate\Http\RedirectResponse;

/**
 * Loket hanya dapat membatalkan antrean yang belum dipanggil ke ruang periksa.
 */
class QueueController extends Controller
{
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
