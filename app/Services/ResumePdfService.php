<?php

namespace App\Services;

use App\Models\MedicalRecord;
use App\Support\ClinicCatalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use RuntimeException;

/**
 * Menyusun resume medis satu halaman A4 beserta QR verifikasi bertanda tangan.
 * Ukuran font diturunkan otomatis bila konten berpotensi melewati satu halaman.
 */
class ResumePdfService
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
        private readonly ClinicCatalog $catalog,
    ) {}

    public function make(MedicalRecord $record): DomPdfDocument
    {
        $record->loadMissing(['patient', 'doctor', 'encounter.appointment', 'encounter.informedConsents', 'prescriptions']);

        $encounter = $record->encounter;
        $appointment = $encounter?->appointment;

        if ($record->patient === null || $encounter === null || $appointment === null) {
            throw new RuntimeException('Data kunjungan tidak lengkap untuk membuat resume medis.');
        }

        $doctorProfile = $this->catalog->doctorProfile($record->doctor?->full_name ?? $appointment->doctor_name);

        File::ensureDirectoryExists(storage_path('fonts'));

        $verificationUrl = $this->verificationUrl($record);
        $ttlDays = (int) config('clinic.verification.ttl_days', 90);
        $generatedAt = now();
        $data = [
            'record' => $record,
            'patient' => $record->patient,
            'encounter' => $encounter,
            'appointment' => $appointment,
            'doctorProfile' => $doctorProfile,
            'informedConsents' => $encounter->informedConsents,
            'prescriptions' => $record->prescriptions,
            'qrDataUri' => $this->qrCodeService->dataUri(
                $verificationUrl,
                (int) config('clinic.verification.qr_size', 360),
                (int) config('clinic.verification.qr_margin', 4),
            ),
            'verificationUrl' => $verificationUrl,
            'verificationCode' => $this->verificationCode($record),
            'generatedAt' => $generatedAt,
            'validUntil' => $generatedAt->copy()->addDays($ttlDays),
            'fontSize' => 8.8,
        ];

        $fontSize = 8.8;
        $pdf = null;

        do {
            $data['fontSize'] = $fontSize;
            $pdf = Pdf::loadView('pdf.resume', $data)
                ->setPaper('A4', 'portrait')
                ->setOptions([
                    'chroot' => base_path(),
                    'isRemoteEnabled' => false,
                    'defaultFont' => 'DejaVu Sans',
                ]);

            $pdf->render();

            if ($pdf->getDomPDF()->getCanvas()->get_page_count() <= 1) {
                break;
            }

            $fontSize -= 0.4;
        } while ($fontSize >= 6.4);

        return $pdf;
    }

    public function filename(MedicalRecord $record): string
    {
        return sprintf(
            'resume-medis-%s-%s.pdf',
            $record->patient_id,
            $record->created_at?->format('Ymd') ?? now()->format('Ymd'),
        );
    }

    public function verificationUrl(MedicalRecord $record): string
    {
        return URL::temporarySignedRoute(
            'verifikasi.resume',
            now()->addDays((int) config('clinic.verification.ttl_days', 90)),
            ['record' => $record->record_id],
        );
    }

    public function verificationCode(MedicalRecord $record): string
    {
        $payload = implode('|', [
            $record->record_id,
            $record->patient_id,
            $record->icd10_code,
            $record->created_at?->toIso8601String(),
            $record->updated_at?->toIso8601String(),
        ]);

        return strtoupper(substr(hash('sha256', $payload), 0, 16));
    }
}
