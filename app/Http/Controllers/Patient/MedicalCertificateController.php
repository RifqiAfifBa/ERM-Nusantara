<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MedicalCertificate;
use App\Models\Patient;
use App\Services\AuditTrail;
use App\Services\MedicalCertificatePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Portal pasien untuk melihat, mempratinjau, dan mengunduh Surat Sakit
 * serta Surat Keterangan Medis yang telah diterbitkan dokter.
 */
class MedicalCertificateController extends Controller
{
    public function index(Request $request): Response
    {
        $patient = $this->resolvePatient($request);

        $certificates = $patient->medicalCertificates()
            ->with(['doctor', 'medicalRecord.encounter.appointment'])
            ->orderByDesc('issued_at')
            ->orderByDesc('certificate_id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (MedicalCertificate $certificate): array => $this->formatCertificate($certificate));

        $baseQuery = $patient->medicalCertificates();

        return Inertia::render('Patient/MedicalCertificates', [
            'patient' => [
                'patient_id' => $patient->patient_id,
                'full_name' => $patient->full_name,
                'masked_nik' => Str::mask($patient->nik, '*', 4, 8),
                'no_rm' => $patient->no_rm,
            ],
            'certificates' => $certificates,
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'sickLeave' => (clone $baseQuery)->where('type', MedicalCertificate::TYPE_SICK_LEAVE)->count(),
                'other' => (clone $baseQuery)->where('type', '!=', MedicalCertificate::TYPE_SICK_LEAVE)->count(),
            ],
        ]);
    }

    public function stream(
        Request $request,
        MedicalCertificate $certificate,
        MedicalCertificatePdfService $pdfService,
        AuditTrail $auditTrail,
    ): HttpResponse {
        $patient = $this->resolvePatient($request);
        $this->ensureOwnership($patient, $certificate);

        $auditTrail->record(
            AuditLog::ACTION_EXPORT_CERTIFICATE_PDF,
            'certificate:'.$certificate->certificate_id,
        );

        return $pdfService->make($certificate)->stream($pdfService->filename($certificate));
    }

    public function download(
        Request $request,
        MedicalCertificate $certificate,
        MedicalCertificatePdfService $pdfService,
        AuditTrail $auditTrail,
    ): HttpResponse {
        $patient = $this->resolvePatient($request);
        $this->ensureOwnership($patient, $certificate);

        $auditTrail->record(
            AuditLog::ACTION_EXPORT_CERTIFICATE_PDF,
            'certificate:'.$certificate->certificate_id,
        );

        return $pdfService->make($certificate)->download($pdfService->filename($certificate));
    }

    private function resolvePatient(Request $request): Patient
    {
        $patient = $request->user()?->patient;

        if (! $patient instanceof Patient) {
            abort(403, 'Akun Anda belum terhubung dengan data pasien rumah sakit.');
        }

        return $patient;
    }

    private function ensureOwnership(Patient $patient, MedicalCertificate $certificate): void
    {
        if ((int) $certificate->patient_id !== (int) $patient->patient_id) {
            abort(403, 'Surat keterangan ini bukan milik akun pasien Anda.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCertificate(MedicalCertificate $certificate): array
    {
        $appointment = $certificate->medicalRecord?->encounter?->appointment;

        return [
            'certificate_id' => $certificate->certificate_id,
            'record_id' => $certificate->record_id,
            'certificate_number' => $certificate->certificate_number,
            'type' => $certificate->type,
            'type_label' => $certificate->typeLabel(),
            'start_date' => $certificate->start_date?->toDateString(),
            'end_date' => $certificate->end_date?->toDateString(),
            'rest_days' => $certificate->rest_days,
            'purpose' => $certificate->purpose,
            'notes' => $certificate->notes,
            'doctor_name' => $certificate->doctor?->full_name ?? $certificate->doctor_signature,
            'polyclinic_name' => $appointment?->polyclinic_name ?? '-',
            'visit_date' => $appointment?->visit_date?->toDateString(),
            'issued_at' => $certificate->issued_at?->toIso8601String() ?? $certificate->created_at?->toIso8601String(),
            'stream_url' => route('pasien.certificates.stream', $certificate),
            'download_url' => route('pasien.certificates.download', $certificate),
        ];
    }
}
