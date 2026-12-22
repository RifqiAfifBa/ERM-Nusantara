<?php

namespace App\Http\Controllers;

use App\Models\MedicalCertificate;
use App\Models\MedicalRecord;
use App\Services\MedicalCertificatePdfService;
use App\Services\ResumePdfService;
use App\Support\ClinicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman verifikasi publik dari QR resume. URL wajib bertanda tangan dan belum kedaluwarsa.
 */
class PublicVerificationController extends Controller
{
    public function show(
        Request $request,
        MedicalRecord $record,
        ResumePdfService $resumePdf,
    ): Response {
        $record->loadMissing(['patient', 'doctor', 'encounter.appointment', 'encounter.informedConsents']);

        $patient = $record->patient;
        $appointment = $record->encounter?->appointment;
        $doctorProfile = app(ClinicCatalog::class)->doctorProfile(
            $record->doctor?->full_name ?? $appointment?->doctor_name ?? '',
        );

        if ($patient === null || $appointment === null) {
            abort(404, 'Data resume medis tidak lengkap.');
        }

        $expires = $request->query('expires');

        return Inertia::render('Public/Verification', [
            'valid' => true,
            'verification' => [
                'code' => $resumePdf->verificationCode($record),
                'generated_at' => $record->created_at?->toIso8601String(),
                'valid_until' => is_numeric($expires)
                    ? Carbon::createFromTimestamp((int) $expires)->toIso8601String()
                    : null,
                'checked_at' => now()->toIso8601String(),
            ],
            'patient' => [
                'masked_name' => $this->maskName($patient->full_name),
                'masked_nik' => Str::mask($patient->nik, '*', 4, 8),
                'birth_year' => $patient->birth_date?->year,
            ],
            'record' => [
                'record_id' => $record->record_id,
                'visit_date' => $appointment->visit_date?->toDateString(),
                'polyclinic_name' => $appointment->polyclinic_name,
                'doctor_name' => $record->doctor?->full_name ?? $appointment->doctor_name,
                'doctor_sip_number' => $record->doctor?->sip_number ?? $doctorProfile['sip_number'],
                'doctor_str_number' => $record->doctor?->str_number ?? $doctorProfile['str_number'],
                'icd10_code' => $record->icd10_code,
                'icd10_description' => $record->icd10_description,
                'referral_type' => $record->referral_type,
                'referral_target' => $record->referral_target,
                'consent_count' => $record->encounter->informedConsents->count(),
                'signed_at' => $record->created_at?->toIso8601String(),
            ],
            'facility' => config('clinic.hospital'),
        ]);
    }

    public function showCertificate(
        Request $request,
        MedicalCertificate $certificate,
        MedicalCertificatePdfService $pdfService,
    ): Response {
        $certificate->loadMissing(['patient', 'doctor', 'medicalRecord.encounter.appointment']);

        $patient = $certificate->patient;
        $appointment = $certificate->medicalRecord?->encounter?->appointment;
        $doctorName = $certificate->doctor?->full_name
            ?? $certificate->doctor_signature
            ?? $appointment?->doctor_name
            ?? '';
        $doctorProfile = app(ClinicCatalog::class)->doctorProfile($doctorName);

        if ($patient === null || $certificate->medicalRecord === null) {
            abort(404, 'Data surat keterangan medis tidak lengkap.');
        }

        $expires = $request->query('expires');

        return Inertia::render('Public/Verification', [
            'valid' => true,
            'documentType' => 'certificate',
            'verification' => [
                'code' => $pdfService->verificationCode($certificate),
                'generated_at' => $certificate->issued_at?->toIso8601String() ?? $certificate->created_at?->toIso8601String(),
                'valid_until' => is_numeric($expires)
                    ? Carbon::createFromTimestamp((int) $expires)->toIso8601String()
                    : null,
                'checked_at' => now()->toIso8601String(),
            ],
            'patient' => [
                'masked_name' => $this->maskName($patient->full_name),
                'masked_nik' => Str::mask($patient->nik, '*', 4, 8),
                'birth_year' => $patient->birth_date?->year,
            ],
            'certificate' => [
                'certificate_number' => $certificate->certificate_number,
                'type' => $certificate->type,
                'type_label' => $certificate->typeLabel(),
                'start_date' => $certificate->start_date?->toDateString(),
                'end_date' => $certificate->end_date?->toDateString(),
                'rest_days' => $certificate->rest_days,
                'purpose' => $certificate->purpose,
                'polyclinic_name' => $appointment?->polyclinic_name ?? '-',
                'doctor_name' => $doctorName,
                'doctor_sip_number' => $certificate->doctor?->sip_number ?? $doctorProfile['sip_number'],
                'doctor_str_number' => $certificate->doctor?->str_number ?? $doctorProfile['str_number'],
                'signed_at' => $certificate->issued_at?->toIso8601String() ?? $certificate->created_at?->toIso8601String(),
            ],
            'facility' => config('clinic.hospital'),
        ]);
    }

    private function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        if (count($parts) <= 1) {
            return Str::mask($name, '*', 1);
        }

        $first = array_shift($parts);
        $maskedRest = array_map(
            fn (string $part): string => str_repeat('*', max(3, mb_strlen($part))),
            $parts,
        );

        return $first.' '.implode(' ', $maskedRest);
    }
}
