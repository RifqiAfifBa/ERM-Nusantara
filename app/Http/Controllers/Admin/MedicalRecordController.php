<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicalRecordRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Services\AuditTrail;
use App\Services\ResumePdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Pengisian rekam medis SOAP 10 bidang, pembaruan, dan ekspor resume.
 */
class MedicalRecordController extends Controller
{
    public function create(
        Appointment $appointment,
        Request $request,
        AuditTrail $auditTrail,
    ): Response|RedirectResponse {
        $appointment->load('patient');

        $existingRecord = MedicalRecord::query()
            ->whereHas('encounter', fn ($query) => $query->where('appointment_id', $appointment->appointment_id))
            ->first();

        if ($existingRecord instanceof MedicalRecord) {
            return redirect()
                ->route('admin.rme.edit', $existingRecord)
                ->with('success', 'Kunjungan ini sudah memiliki rekam medis. Silakan perbarui data yang diperlukan.');
        }

        if ($appointment->status === Appointment::STATUS_CANCELLED) {
            return back()->with('error', 'Antrean yang dibatalkan tidak dapat diisi rekam medisnya.');
        }

        if ($appointment->status === Appointment::STATUS_COMPLETED) {
            return back()->with('error', 'Antrean selesai tanpa rekam medis. Hubungi pengelola data.');
        }

        if ($appointment->status === Appointment::STATUS_WAITING) {
            $anotherPatientIsCalled = Appointment::query()
                ->today()
                ->where('status', Appointment::STATUS_IN_PROGRESS)
                ->whereKeyNot($appointment->appointment_id)
                ->exists();

            if ($anotherPatientIsCalled) {
                return back()->with(
                    'error',
                    'Masih ada pasien lain yang sedang dipanggil. Selesaikan rekam medisnya terlebih dahulu.',
                );
            }

            $appointment->status = Appointment::STATUS_IN_PROGRESS;
            $appointment->save();

            $auditTrail->record(
                AuditLog::ACTION_CALL_QUEUE,
                'appointment:'.$appointment->appointment_id,
            );
        }

        $auditTrail->record(
            AuditLog::ACTION_VIEW_RME,
            'appointment:'.$appointment->appointment_id,
        );

        return Inertia::render('Admin/MedicalRecordForm', [
            'mode' => 'create',
            'appointment' => $appointment,
            'record' => null,
            'patientHistory' => $this->patientHistory($appointment->patient),
            'auditLogs' => [],
            ...$this->catalogOptions(),
        ]);
    }

    public function store(
        MedicalRecordRequest $request,
        Appointment $appointment,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        $data = $request->validated();
        $appointment->load('patient');

        $existingRecord = MedicalRecord::query()
            ->whereHas('encounter', fn ($query) => $query->where('appointment_id', $appointment->appointment_id))
            ->first();

        if ($existingRecord instanceof MedicalRecord) {
            return redirect()
                ->route('admin.rme.edit', $existingRecord)
                ->with('error', 'Rekam medis kunjungan ini sudah ada. Gunakan halaman pembaruan.');
        }

        if ($appointment->status === Appointment::STATUS_CANCELLED) {
            return back()->with('error', 'Antrean yang dibatalkan tidak dapat disimpan sebagai rekam medis.');
        }

        $record = DB::transaction(function () use ($data, $appointment, $auditTrail): MedicalRecord {
            $encounter = Encounter::updateOrCreate(
                ['appointment_id' => $appointment->appointment_id],
                [
                    'patient_id' => $appointment->patient_id,
                    'systolic_bp' => $data['systolic_bp'],
                    'diastolic_bp' => $data['diastolic_bp'],
                    'temperature' => $data['temperature'],
                    'pulse_rate' => $data['pulse_rate'],
                    'respiratory_rate' => $data['respiratory_rate'],
                ],
            );

            $record = MedicalRecord::create([
                'encounter_id' => $encounter->encounter_id,
                'patient_id' => $appointment->patient_id,
                'subjective_notes' => $data['subjective_notes'],
                'objective_notes' => $data['objective_notes'],
                'icd10_code' => $data['icd10_code'],
                'icd10_description' => config('icd10')[$data['icd10_code']],
                'icd9_code' => $data['icd9_code'],
                'icd9_description' => config('icd9')[$data['icd9_code']],
                'supporting_exam_notes' => $data['supporting_exam_notes'],
                'consent_given' => true,
                'consent_notes' => $data['consent_notes'],
                'plan_notes' => $data['plan_notes'],
                'doctor_signature' => $appointment->doctor_name,
            ]);

            $this->syncPrescriptions($record, $data['prescriptions'] ?? []);

            $appointment->status = Appointment::STATUS_COMPLETED;
            $appointment->save();

            $auditTrail->record(
                AuditLog::ACTION_CREATE_RME,
                'record:'.$record->record_id,
            );

            return $record;
        });

        return redirect()
            ->route('admin.dashboard')
            ->with(
                'success',
                "Rekam medis {$appointment->patient->full_name} berhasil disimpan. "
                ."Antrean {$appointment->queue_number} selesai.",
            );
    }

    public function edit(MedicalRecord $record, AuditTrail $auditTrail): Response
    {
        $record->load(['patient', 'encounter.appointment', 'prescriptions']);

        if ($record->encounter === null || $record->encounter->appointment === null) {
            abort(404, 'Data kunjungan untuk rekam medis ini tidak ditemukan.');
        }

        $auditTrail->record(
            AuditLog::ACTION_VIEW_RME,
            'record:'.$record->record_id,
        );

        $auditLogs = AuditLog::query()
            ->with('user')
            ->where('target_resource', 'record:'.$record->record_id)
            ->latest('log_id')
            ->limit(12)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'log_id' => $log->log_id,
                'action_type' => $log->action_type,
                'actor' => $log->user?->full_name ?? 'Sistem',
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Admin/MedicalRecordForm', [
            'mode' => 'edit',
            'appointment' => $record->encounter->appointment->load('patient'),
            'record' => $record,
            'patientHistory' => $this->patientHistory($record->patient, $record->record_id),
            'auditLogs' => $auditLogs,
            ...$this->catalogOptions(),
        ]);
    }

    public function update(
        MedicalRecordRequest $request,
        MedicalRecord $record,
        AuditTrail $auditTrail,
    ): RedirectResponse {
        $data = $request->validated();
        $record->loadMissing(['encounter', 'patient']);

        if ($record->encounter === null) {
            return back()->with('error', 'Data tanda vital tidak ditemukan. Perubahan tidak dapat disimpan.');
        }

        DB::transaction(function () use ($data, $record, $auditTrail): void {
            $record->encounter->fill([
                'systolic_bp' => $data['systolic_bp'],
                'diastolic_bp' => $data['diastolic_bp'],
                'temperature' => $data['temperature'],
                'pulse_rate' => $data['pulse_rate'],
                'respiratory_rate' => $data['respiratory_rate'],
            ])->save();

            $record->fill([
                'subjective_notes' => $data['subjective_notes'],
                'objective_notes' => $data['objective_notes'],
                'icd10_code' => $data['icd10_code'],
                'icd10_description' => config('icd10')[$data['icd10_code']],
                'icd9_code' => $data['icd9_code'],
                'icd9_description' => config('icd9')[$data['icd9_code']],
                'supporting_exam_notes' => $data['supporting_exam_notes'],
                'consent_given' => true,
                'consent_notes' => $data['consent_notes'],
                'plan_notes' => $data['plan_notes'],
            ])->save();

            $record->prescriptions()->delete();
            $this->syncPrescriptions($record, $data['prescriptions'] ?? []);

            $auditTrail->record(
                AuditLog::ACTION_UPDATE_RME,
                'record:'.$record->record_id,
            );
        });

        return redirect()
            ->route('admin.rme.edit', $record)
            ->with('success', 'Perubahan rekam medis berhasil disimpan dan dicatat pada audit trail.');
    }

    public function streamPdf(
        MedicalRecord $record,
        ResumePdfService $resumePdf,
        AuditTrail $auditTrail,
    ): HttpResponse {
        $auditTrail->record(AuditLog::ACTION_EXPORT_PDF, 'record:'.$record->record_id);

        return $resumePdf->make($record)->stream($resumePdf->filename($record));
    }

    public function downloadPdf(
        MedicalRecord $record,
        ResumePdfService $resumePdf,
        AuditTrail $auditTrail,
    ): HttpResponse {
        $auditTrail->record(AuditLog::ACTION_EXPORT_PDF, 'record:'.$record->record_id);

        return $resumePdf->make($record)->download($resumePdf->filename($record));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function patientHistory(Patient $patient, ?int $excludedRecordId = null): array
    {
        return $patient->medicalRecords()
            ->with(['encounter.appointment', 'prescriptions'])
            ->when($excludedRecordId !== null, fn ($query) => $query->whereKeyNot($excludedRecordId))
            ->orderByDesc('created_at')
            ->orderByDesc('record_id')
            ->limit(5)
            ->get()
            ->map(function (MedicalRecord $record): array {
                $appointment = $record->encounter?->appointment;

                return [
                    'record_id' => $record->record_id,
                    'visit_date' => $appointment?->visit_date?->toDateString(),
                    'polyclinic_name' => $appointment?->polyclinic_name,
                    'doctor_name' => $appointment?->doctor_name,
                    'icd10_code' => $record->icd10_code,
                    'icd10_description' => $record->icd10_description,
                    'medications' => $record->prescriptions
                        ->map(fn (Prescription $prescription): array => [
                            'name' => $prescription->medication_name,
                            'dosage' => $prescription->dosage,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, array{medication_kfa_code: string, dosage: string, instruction_schedule: string}>  $prescriptions
     */
    private function syncPrescriptions(MedicalRecord $record, array $prescriptions): void
    {
        $medications = collect(config('kfa.medications', []))->keyBy('code');

        foreach ($prescriptions as $item) {
            $medication = $medications->get($item['medication_kfa_code']);

            if (! is_array($medication)) {
                throw ValidationException::withMessages([
                    'prescriptions' => 'Salah satu kode obat tidak ditemukan pada katalog KFA.',
                ]);
            }

            Prescription::create([
                'record_id' => $record->record_id,
                'medication_kfa_code' => $medication['code'],
                'medication_name' => $medication['name'],
                'dosage' => $item['dosage'],
                'instruction_schedule' => $item['instruction_schedule'],
            ]);
        }
    }

    /**
     * @return array{
     *     icd10Options: array<int, array{code: string, description: string}>,
     *     icd9Options: array<int, array{code: string, description: string}>,
     *     kfaOptions: array<int, array<string, string>>
     * }
     */
    private function catalogOptions(): array
    {
        return [
            'icd10Options' => collect(config('icd10', []))
                ->map(fn (string $description, string $code): array => [
                    'code' => $code,
                    'description' => $description,
                ])
                ->values()
                ->all(),
            'icd9Options' => collect(config('icd9', []))
                ->map(fn (string $description, string $code): array => [
                    'code' => $code,
                    'description' => $description,
                ])
                ->values()
                ->all(),
            'kfaOptions' => config('kfa.medications', []),
        ];
    }
}
