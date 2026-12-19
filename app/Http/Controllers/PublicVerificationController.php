<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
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
