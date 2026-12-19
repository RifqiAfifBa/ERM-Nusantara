<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\QueueWorkflowService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Panggilan antrean oleh dokter: panggil berikutnya, panggil ulang, terlewat,
 * dan membuka formulir pemeriksaan.
 */
class QueueController extends Controller
{
    public function callNext(
        Request $request,
        QueueWorkflowService $queueWorkflow,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();

        try {
            $appointment = $queueWorkflow->callNext($doctor);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $auditTrail->record(
            AuditLog::ACTION_CALL_QUEUE,
            'appointment:'.$appointment->appointment_id,
        );

        return back()->with(
            'success',
            "Memanggil {$appointment->queue_number} - {$appointment->patient->full_name} ke {$appointment->polyclinic_name}.",
        );
    }

    public function recall(
        Request $request,
        Appointment $appointment,
        QueueWorkflowService $queueWorkflow,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();

        try {
            $appointment = $queueWorkflow->recall($doctor, $appointment);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $auditTrail->record(
            AuditLog::ACTION_CALL_QUEUE,
            'appointment:'.$appointment->appointment_id,
        );

        return back()->with(
            'success',
            "Panggilan ulang {$appointment->queue_number} - {$appointment->patient->full_name} "
            ."({$appointment->call_count}/3).",
        );
    }

    public function skip(
        Request $request,
        Appointment $appointment,
        QueueWorkflowService $queueWorkflow,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();

        try {
            $appointment = $queueWorkflow->skip($doctor, $appointment);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $auditTrail->record(
            AuditLog::ACTION_SKIP_QUEUE,
            'appointment:'.$appointment->appointment_id,
        );

        return back()->with(
            'success',
            "Antrean {$appointment->queue_number} - {$appointment->patient->full_name} "
            .'ditandai terlewat dan dipindahkan ke urutan bawah.',
        );
    }

    public function startRme(
        Request $request,
        Appointment $appointment,
        QueueWorkflowService $queueWorkflow,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $wasWaiting = $appointment->status === Appointment::STATUS_WAITING;

        try {
            $encounter = $queueWorkflow->startConsultation($doctor, $appointment);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($wasWaiting) {
            $auditTrail->record(
                AuditLog::ACTION_CALL_QUEUE,
                'appointment:'.$appointment->appointment_id,
            );
        }

        return redirect()->route('dokter.rme.form', $encounter);
    }
}
