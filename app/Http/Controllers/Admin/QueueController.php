<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Services\AuditTrail;
use Illuminate\Http\RedirectResponse;

/**
 * Pemanggilan antrean satu per satu agar ruang tunggu tidak menerima dua panggilan aktif.
 */
class QueueController extends Controller
{
    public function callNext(AuditTrail $auditTrail): RedirectResponse
    {
        $currentlyCalled = Appointment::query()
            ->today()
            ->where('status', Appointment::STATUS_IN_PROGRESS)
            ->with('patient')
            ->first();

        if ($currentlyCalled instanceof Appointment) {
            return back()->with(
                'error',
                "Masih ada pasien dipanggil: {$currentlyCalled->queue_number} - {$currentlyCalled->patient->full_name}. "
                .'Selesaikan atau batalkan antrean tersebut terlebih dahulu.',
            );
        }

        $next = Appointment::query()
            ->today()
            ->where('status', Appointment::STATUS_WAITING)
            ->orderBy('queue_number')
            ->first();

        if (! $next instanceof Appointment) {
            return back()->with('error', 'Tidak ada antrean berstatus menunggu untuk hari ini.');
        }

        $next->status = Appointment::STATUS_IN_PROGRESS;
        $next->save();
        $next->loadMissing('patient');

        $auditTrail->record(
            AuditLog::ACTION_CALL_QUEUE,
            'appointment:'.$next->appointment_id,
        );

        return back()->with(
            'success',
            "Memanggil {$next->queue_number} - {$next->patient->full_name} ke {$next->polyclinic_name}.",
        );
    }

    public function cancel(Appointment $appointment, AuditTrail $auditTrail): RedirectResponse
    {
        if (! $appointment->visit_date->isToday()) {
            return back()->with('error', 'Hanya antrean hari ini yang dapat dibatalkan.');
        }

        if ($appointment->status === Appointment::STATUS_COMPLETED) {
            return back()->with('error', 'Antrean yang sudah selesai tidak dapat dibatalkan.');
        }

        if ($appointment->status === Appointment::STATUS_CANCELLED) {
            return back()->with('error', 'Antrean ini sudah dibatalkan sebelumnya.');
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
