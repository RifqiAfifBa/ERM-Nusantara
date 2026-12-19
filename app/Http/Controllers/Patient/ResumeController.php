<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Services\AuditTrail;
use App\Services\QrCodeService;
use App\Services\ResumePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Pratinjau, unduhan resume medis, dan paspor QR pasien.
 */
class ResumeController extends Controller
{
    public function preview(Request $request): Response
    {
        $patient = $this->resolvePatient($request);
        $record = $this->findRecord($request, $patient);

        return Inertia::render('Patient/ResumePdf', [
            'patient' => $this->patientSummary($patient),
            'record' => $record === null ? null : $this->recordSummary($record),
            'streamUrl' => $record === null
                ? null
                : route('pasien.pdf.stream', ['record' => $record->record_id]),
            'downloadUrl' => $record === null
                ? null
                : route('pasien.pdf.download', ['record' => $record->record_id]),
        ]);
    }

    public function stream(
        Request $request,
        ResumePdfService $resumePdf,
        AuditTrail $auditTrail,
    ): HttpResponse {
        $patient = $this->resolvePatient($request);
        $record = $this->findRecord($request, $patient);

        abort_if($record === null, 404, 'Resume medis belum tersedia.');

        $auditTrail->record(AuditLog::ACTION_EXPORT_PDF, 'record:'.$record->record_id);

        return $resumePdf->make($record)->stream($resumePdf->filename($record));
    }

    public function download(
        Request $request,
        ResumePdfService $resumePdf,
        AuditTrail $auditTrail,
    ): HttpResponse {
        $patient = $this->resolvePatient($request);
        $record = $this->findRecord($request, $patient);

        abort_if($record === null, 404, 'Resume medis belum tersedia.');

        $auditTrail->record(AuditLog::ACTION_EXPORT_PDF, 'record:'.$record->record_id);

        return $resumePdf->make($record)->download($resumePdf->filename($record));
    }

    public function qrPassport(
        Request $request,
        QrCodeService $qrCodeService,
        ResumePdfService $resumePdf,
    ): Response {
        $patient = $this->resolvePatient($request);
        $record = $this->findRecord($request, $patient);
        $verificationUrl = $record === null ? null : $resumePdf->verificationUrl($record);

        return Inertia::render('Patient/QrPassport', [
            'patient' => $this->patientSummary($patient),
            'record' => $record === null ? null : $this->recordSummary($record),
            'qrDataUri' => $verificationUrl === null
                ? null
                : $qrCodeService->dataUri(
                    $verificationUrl,
                    (int) config('clinic.verification.qr_size', 360),
                    (int) config('clinic.verification.qr_margin', 4),
                ),
            'verificationUrl' => $verificationUrl,
            'verificationCode' => $record === null ? null : $resumePdf->verificationCode($record),
            'validUntil' => $record === null
                ? null
                : now()->addDays((int) config('clinic.verification.ttl_days', 90))->toIso8601String(),
        ]);
    }

    private function resolvePatient(Request $request): Patient
    {
        $patient = $request->user()?->patient;

        if (! $patient instanceof Patient) {
            abort(403, 'Akun Anda belum terhubung dengan data pasien rumah sakit.');
        }

        return $patient;
    }

    private function findRecord(Request $request, Patient $patient): ?MedicalRecord
    {
        $recordId = $request->integer('record');

        return $patient->medicalRecords()
            ->with(['encounter.appointment', 'prescriptions'])
            ->when($recordId > 0, fn ($query) => $query->whereKey($recordId))
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function patientSummary(Patient $patient): array
    {
        return [
            'patient_id' => $patient->patient_id,
            'nik' => $patient->nik,
            'masked_nik' => Str::mask($patient->nik, '*', 4, 8),
            'full_name' => $patient->full_name,
            'birth_date' => $patient->birth_date?->toDateString(),
            'age' => $patient->birth_date?->age,
            'phone_number' => $patient->phone_number,
            'allergy_notes' => $patient->allergy_notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function recordSummary(MedicalRecord $record): array
    {
        $appointment = $record->encounter?->appointment;

        return [
            'record_id' => $record->record_id,
            'visit_date' => $appointment?->visit_date?->toDateString(),
            'polyclinic_name' => $appointment?->polyclinic_name,
            'doctor_name' => $appointment?->doctor_name,
            'doctor_signature' => $record->doctor_signature,
            'icd10_code' => $record->icd10_code,
            'icd10_description' => $record->icd10_description,
            'icd9_code' => $record->icd9_code,
            'icd9_description' => $record->icd9_description,
            'referral_type' => $record->referral_type,
            'referral_target' => $record->referral_target,
            'created_at' => $record->created_at?->toIso8601String(),
        ];
    }
}
