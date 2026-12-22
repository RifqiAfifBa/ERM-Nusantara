<?php

namespace App\Services;

use App\Models\MedicalCertificate;
use App\Support\ClinicCatalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Menyusun PDF satu halaman A4 untuk Surat Keterangan Sakit, Sehat, atau Medis
 * lengkap dengan tanda tangan elektronik dokter (SIP/STR) dan QR verifikasi.
 */
class MedicalCertificatePdfService
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
        private readonly ClinicCatalog $catalog,
    ) {}

    public function make(MedicalCertificate $certificate): DomPdfDocument
    {
        $certificate->loadMissing(['patient', 'doctor', 'medicalRecord.encounter.appointment']);

        $patient = $certificate->patient;
        $record = $certificate->medicalRecord;
        $encounter = $record?->encounter;
        $appointment = $encounter?->appointment;

        if ($patient === null || $record === null) {
            throw new RuntimeException('Data surat keterangan medis tidak lengkap.');
        }

        $doctorName = $certificate->doctor?->full_name
            ?? $certificate->doctor_signature
            ?? $appointment?->doctor_name
            ?? '-';
        $doctorProfile = $this->catalog->doctorProfile($doctorName);

        File::ensureDirectoryExists(storage_path('fonts'));

        $verificationUrl = $this->verificationUrl($certificate);
        $ttlDays = (int) config('clinic.verification.ttl_days', 90);
        $issuedAt = $certificate->issued_at ?? $certificate->created_at ?? now();

        $pdf = Pdf::loadView('pdf.medical-certificate', [
            'certificate' => $certificate,
            'patient' => $patient,
            'record' => $record,
            'encounter' => $encounter,
            'appointment' => $appointment,
            'doctorName' => $doctorName,
            'doctorProfile' => $doctorProfile,
            'title' => strtoupper($certificate->typeLabel()),
            'qrDataUri' => $this->qrCodeService->dataUri(
                $verificationUrl,
                (int) config('clinic.verification.qr_size', 360),
                (int) config('clinic.verification.qr_margin', 4),
            ),
            'verificationUrl' => $verificationUrl,
            'verificationCode' => $this->verificationCode($certificate),
            'issuedAt' => $issuedAt,
            'validUntil' => $issuedAt->copy()->addDays($ttlDays),
        ])
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'chroot' => base_path(),
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ]);

        $pdf->render();

        return $pdf;
    }

    public function filename(MedicalCertificate $certificate): string
    {
        $slug = match ($certificate->type) {
            MedicalCertificate::TYPE_SICK_LEAVE => 'surat-sakit',
            MedicalCertificate::TYPE_HEALTH => 'surat-sehat',
            default => 'surat-keterangan-medis',
        };

        $number = Str::of($certificate->certificate_number)
            ->replace(['/', '\\', ' '], '-')
            ->lower()
            ->toString();

        return "{$slug}-{$number}.pdf";
    }

    public function verificationUrl(MedicalCertificate $certificate): string
    {
        return URL::temporarySignedRoute(
            'verifikasi.surat',
            now()->addDays((int) config('clinic.verification.ttl_days', 90)),
            ['certificate' => $certificate->certificate_id],
        );
    }

    public function verificationCode(MedicalCertificate $certificate): string
    {
        $payload = implode('|', [
            $certificate->certificate_id,
            $certificate->certificate_number,
            $certificate->patient_id,
            $certificate->type,
            $certificate->issued_at?->toIso8601String() ?? $certificate->created_at?->toIso8601String(),
        ]);

        return strtoupper(substr(hash('sha256', $payload), 0, 16));
    }
}
