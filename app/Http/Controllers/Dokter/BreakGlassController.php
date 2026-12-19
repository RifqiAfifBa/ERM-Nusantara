<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\QueueWorkflowService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Protokol break-glass: dokter membuka kunjungan darurat pasien yang sudah
 * terdaftar dengan alasan wajib yang dicatat permanen di audit trail.
 */
class BreakGlassController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dokter/BreakGlass');
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'q.required' => 'Masukkan minimal dua karakter NIK, nomor RM, atau nama pasien.',
            'q.min' => 'Pencarian membutuhkan minimal dua karakter.',
        ]);

        $term = Str::of($validated['q'])->replace(['%', '_'], '')->trim()->toString();

        $patients = Patient::query()
            ->where(function ($query) use ($term): void {
                $query->where('nik', 'like', $term.'%')
                    ->orWhere('no_rm', 'like', $term.'%')
                    ->orWhere('full_name', 'like', '%'.$term.'%');
            })
            ->orderBy('full_name')
            ->limit(10)
            ->get()
            ->map(fn (Patient $patient): array => [
                'patient_id' => $patient->patient_id,
                'nik' => $patient->nik,
                'no_rm' => $patient->no_rm,
                'full_name' => $patient->full_name,
                'birth_date' => $patient->birth_date?->toDateString(),
                'age' => $patient->birth_date?->age,
                'allergy_notes' => $patient->allergy_notes,
            ]);

        return response()->json(['patients' => $patients]);
    }

    public function store(
        Request $request,
        QueueWorkflowService $queueWorkflow,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,patient_id'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'patient_id.required' => 'Pilih pasien darurat dari hasil pencarian.',
            'patient_id.exists' => 'Pasien tidak ditemukan.',
            'reason.required' => 'Alasan akses darurat wajib diisi.',
            'reason.min' => 'Alasan akses darurat minimal 10 karakter agar dapat diaudit.',
            'reason.max' => 'Alasan akses darurat maksimal 500 karakter.',
        ]);

        /** @var User $doctor */
        $doctor = $request->user();
        $patient = Patient::query()->findOrFail($data['patient_id']);

        try {
            $result = $queueWorkflow->startEmergencyConsultation($doctor, $patient);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $auditTrail->record(
            AuditLog::ACTION_BREAK_GLASS,
            'patient:'.$patient->patient_id,
            $doctor,
            trim($data['reason']),
        );

        $auditTrail->record(
            AuditLog::ACTION_CREATE_APPOINTMENT,
            'appointment:'.$result['appointment']->appointment_id,
            $doctor,
            'Kunjungan darurat break-glass untuk pasien #'.$patient->patient_id,
        );

        return redirect()
            ->route('dokter.rme.form', $result['encounter'])
            ->with(
                'success',
                "Akses darurat dibuka untuk {$patient->full_name} ({$patient->no_rm}). Alasan tercatat di audit trail.",
            );
    }
}
