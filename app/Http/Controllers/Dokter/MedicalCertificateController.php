<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicalCertificateRequest;
use App\Models\AuditLog;
use App\Models\MedicalCertificate;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\MedicalCertificatePdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Penerbitan, pembaruan, dan pratinjau PDF Surat Keterangan Sakit, Sehat,
 * serta Surat Keterangan Medis oleh dokter pemilik rekam medis.
 */
class MedicalCertificateController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $doctor */
        $doctor = $request->user();
        $selectedRecordId = $request->integer('record');

        $certificates = MedicalCertificate::query()
            ->where('doctor_id', $doctor->user_id)
            ->with(['patient', 'medicalRecord.encounter.appointment'])
            ->orderByDesc('issued_at')
            ->orderByDesc('certificate_id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (MedicalCertificate $certificate): array => $this->formatCertificate($certificate));

        $availableRecords = MedicalRecord::query()
            ->where(function ($query) use ($doctor): void {
                $query->where('doctor_id', $doctor->user_id)
                    ->orWhereHas('encounter', fn ($encounter) => $encounter->where('doctor_id', $doctor->user_id));
            })
            ->with(['patient', 'encounter.appointment'])
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->limit(100)
            ->get()
            ->map(fn (MedicalRecord $record): array => [
                'record_id' => $record->record_id,
                'patient_id' => $record->patient_id,
                'patient_name' => $record->patient?->full_name ?? '-',
                'patient_no_rm' => $record->patient?->no_rm ?? '-',
                'visit_date' => $record->encounter?->appointment?->visit_date?->toDateString()
                    ?? $record->created_at?->toDateString(),
                'polyclinic_name' => $record->encounter?->appointment?->polyclinic_name ?? '-',
                'icd10_code' => $record->icd10_code,
                'icd10_description' => $record->icd10_description,
            ])
            ->values()
            ->all();

        $baseQuery = MedicalCertificate::query()->where('doctor_id', $doctor->user_id);

        return Inertia::render('Dokter/MedicalCertificates', [
            'certificates' => $certificates,
            'availableRecords' => $availableRecords,
            'selectedRecordId' => $selectedRecordId > 0 ? $selectedRecordId : null,
            'typeOptions' => MedicalCertificate::typeOptions(),
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'sickLeave' => (clone $baseQuery)->where('type', MedicalCertificate::TYPE_SICK_LEAVE)->count(),
                'health' => (clone $baseQuery)->where('type', MedicalCertificate::TYPE_HEALTH)->count(),
                'medical' => (clone $baseQuery)->where('type', MedicalCertificate::TYPE_MEDICAL)->count(),
                'thisMonth' => (clone $baseQuery)
                    ->whereYear('issued_at', now()->year)
                    ->whereMonth('issued_at', now()->month)
                    ->count(),
            ],
            'doctor' => [
                'full_name' => $doctor->full_name,
                'sip_number' => $doctor->sip_number,
                'str_number' => $doctor->str_number,
            ],
        ]);
    }

    public function store(
        StoreMedicalCertificateRequest $request,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $data = $request->validated();

        $record = MedicalRecord::query()
            ->with(['patient', 'encounter'])
            ->findOrFail($data['record_id']);

        $this->ensureRecordOwnership($doctor, $record);

        [$startDate, $endDate, $restDays] = $this->resolveRestPeriod($data);

        $certificate = MedicalCertificate::create([
            'record_id' => $record->record_id,
            'patient_id' => $record->patient_id,
            'doctor_id' => $doctor->user_id,
            'certificate_number' => MedicalCertificate::generateNumber($data['type']),
            'type' => $data['type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'rest_days' => $restDays,
            'purpose' => $data['purpose'] ?? null,
            'notes' => $data['notes'] ?? null,
            'doctor_signature' => $doctor->full_name,
            'issued_at' => now(),
        ]);

        $auditTrail->record(
            AuditLog::ACTION_CREATE_CERTIFICATE,
            'certificate:'.$certificate->certificate_id,
            $doctor,
            $certificate->typeLabel().' nomor '.$certificate->certificate_number,
        );

        return redirect()
            ->route('dokter.certificates.index')
            ->with(
                'success',
                "{$certificate->typeLabel()} ({$certificate->certificate_number}) untuk {$record->patient?->full_name} berhasil diterbitkan.",
            );
    }

    public function update(
        StoreMedicalCertificateRequest $request,
        MedicalCertificate $certificate,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $this->ensureCertificateOwnership($doctor, $certificate);

        $data = $request->validated();
        [$startDate, $endDate, $restDays] = $this->resolveRestPeriod($data);

        $certificate->fill([
            'type' => $data['type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'rest_days' => $restDays,
            'purpose' => $data['purpose'] ?? null,
            'notes' => $data['notes'] ?? null,
        ])->save();

        $auditTrail->record(
            AuditLog::ACTION_UPDATE_CERTIFICATE,
            'certificate:'.$certificate->certificate_id,
            $doctor,
            'Pembaruan '.$certificate->typeLabel().' nomor '.$certificate->certificate_number,
        );

        return redirect()
            ->route('dokter.certificates.index')
            ->with('success', "{$certificate->typeLabel()} ({$certificate->certificate_number}) berhasil diperbarui.");
    }

    public function streamPdf(
        Request $request,
        MedicalCertificate $certificate,
        MedicalCertificatePdfService $pdfService,
        AuditTrail $auditTrail,
    ): HttpResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $this->ensureCertificateOwnership($doctor, $certificate);

        $auditTrail->record(
            AuditLog::ACTION_EXPORT_CERTIFICATE_PDF,
            'certificate:'.$certificate->certificate_id,
            $doctor,
        );

        return $pdfService->make($certificate)->stream($pdfService->filename($certificate));
    }

    private function ensureRecordOwnership(User $doctor, MedicalRecord $record): void
    {
        if ((int) $record->doctor_id === (int) $doctor->user_id
            || (int) $record->encounter?->doctor_id === (int) $doctor->user_id) {
            return;
        }

        abort(403, 'Anda hanya dapat menerbitkan surat dari rekam medis milik Anda.');
    }

    private function ensureCertificateOwnership(User $doctor, MedicalCertificate $certificate): void
    {
        if ((int) $certificate->doctor_id === (int) $doctor->user_id) {
            return;
        }

        abort(403, 'Surat keterangan medis ini bukan milik dokter yang sedang masuk.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: string|null, 2: int|null}
     */
    private function resolveRestPeriod(array $data): array
    {
        if ($data['type'] !== MedicalCertificate::TYPE_SICK_LEAVE) {
            return [null, null, null];
        }

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $days = (int) $start->diffInDays($end) + 1;

        return [$start->toDateString(), $end->toDateString(), $days];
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
            'doctor_signature' => $certificate->doctor_signature,
            'issued_at' => $certificate->issued_at?->toIso8601String() ?? $certificate->created_at?->toIso8601String(),
            'patient' => [
                'patient_id' => $certificate->patient?->patient_id,
                'full_name' => $certificate->patient?->full_name,
                'no_rm' => $certificate->patient?->no_rm,
                'nik' => $certificate->patient?->nik,
            ],
            'polyclinic_name' => $appointment?->polyclinic_name ?? '-',
            'visit_date' => $appointment?->visit_date?->toDateString(),
            'pdf_url' => route('dokter.certificates.pdf', $certificate),
        ];
    }
}
