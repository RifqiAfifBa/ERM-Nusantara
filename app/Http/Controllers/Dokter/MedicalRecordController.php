<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicalRecordRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\InformedConsent;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Services\AllergyAlertService;
use App\Services\AuditTrail;
use App\Services\QueueNumberService;
use App\Services\QueueWorkflowService;
use App\Services\ResumePdfService;
use App\Support\ClinicCatalog;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Formulir RME dokter: SOAP, TTV, E-Resep KFA, rujukan, dan informed consent.
 */
class MedicalRecordController extends Controller
{
    public function form(
        Request $request,
        Encounter $encounter,
        QueueWorkflowService $queueWorkflow,
        AuditTrail $auditTrail,
        ClinicCatalog $catalog,
        AllergyAlertService $allergyAlert,
    ): Response|RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $this->ensureEncounterAccess($doctor, $encounter);

        $encounter->loadMissing(['appointment.patient', 'medicalRecord.prescriptions']);
        $appointment = $encounter->appointment;

        if ($appointment === null) {
            abort(404, 'Data kunjungan untuk pemeriksaan ini tidak ditemukan.');
        }

        if ($appointment->status === Appointment::STATUS_WAITING) {
            try {
                $encounter = $queueWorkflow->startConsultation($doctor, $appointment);
                $auditTrail->record(
                    AuditLog::ACTION_CALL_QUEUE,
                    'appointment:'.$appointment->appointment_id,
                );
            } catch (DomainException $exception) {
                return redirect()->route('dokter.dashboard')->with('error', $exception->getMessage());
            }

            $appointment->refresh()->loadMissing('patient');
            $encounter->loadMissing(['appointment.patient', 'medicalRecord.prescriptions']);
        }

        if (in_array($appointment->status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_SKIPPED], true)) {
            return redirect()
                ->route('dokter.dashboard')
                ->with('error', 'Antrean yang dibatalkan atau terlewat tidak dapat diisi rekam medisnya.');
        }

        $record = $encounter->medicalRecord;

        if ($appointment->status === Appointment::STATUS_COMPLETED && $record === null) {
            return redirect()
                ->route('dokter.dashboard')
                ->with('error', 'Antrean selesai tanpa rekam medis. Hubungi pengelola data.');
        }

        $auditTrail->record(
            AuditLog::ACTION_VIEW_RME,
            $record instanceof MedicalRecord
                ? 'record:'.$record->record_id
                : 'appointment:'.$appointment->appointment_id,
        );

        $patient = $appointment->patient;
        $auditLogs = $record instanceof MedicalRecord
            ? AuditLog::query()
                ->with('user')
                ->where('target_resource', 'record:'.$record->record_id)
                ->latest('log_id')
                ->limit(12)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'log_id' => $log->log_id,
                    'action_type' => $log->action_type,
                    'actor' => $log->user?->full_name ?? 'Sistem',
                    'reason' => $log->reason,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->all()
            : [];

        $existingConsents = $encounter->informedConsents()
            ->orderByDesc('consent_id')
            ->get()
            ->map(fn (InformedConsent $consent): array => [
                'consent_id' => $consent->consent_id,
                'procedure_icd9_code' => $consent->procedure_icd9_code,
                'procedure_name' => $consent->procedure_name,
                'is_agreed' => $consent->is_agreed,
                'signed_at' => $consent->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $profile = $catalog->doctorProfile($doctor->full_name);

        return Inertia::render('Dokter/MedicalRecordForm', [
            'mode' => $record instanceof MedicalRecord ? 'edit' : 'create',
            'appointment' => [
                'appointment_id' => $appointment->appointment_id,
                'queue_number' => $appointment->queue_number,
                'polyclinic_name' => $appointment->polyclinic_name,
                'doctor_name' => $appointment->doctor_name,
                'status' => $appointment->status,
                'visit_date' => $appointment->visit_date?->toDateString(),
                'is_emergency' => (bool) $appointment->is_emergency,
                'call_count' => (int) $appointment->call_count,
                'encounter_id' => $encounter->encounter_id,
            ],
            'encounter' => [
                'encounter_id' => $encounter->encounter_id,
                'systolic_bp' => $encounter->systolic_bp,
                'diastolic_bp' => $encounter->diastolic_bp,
                'temperature' => $encounter->temperature,
                'pulse_rate' => $encounter->pulse_rate,
                'respiratory_rate' => $encounter->respiratory_rate,
            ],
            'patient' => [
                'patient_id' => $patient->patient_id,
                'nik' => $patient->nik,
                'no_rm' => $patient->no_rm,
                'full_name' => $patient->full_name,
                'birth_date' => $patient->birth_date?->toDateString(),
                'age' => $patient->birth_date?->age,
                'phone_number' => $patient->phone_number,
                'allergy_notes' => $patient->allergy_notes,
            ],
            'record' => $record instanceof MedicalRecord
                ? $record->load('prescriptions')
                : null,
            'patientHistory' => $this->patientHistory($patient, $record?->record_id),
            'auditLogs' => $auditLogs,
            'existingConsents' => $existingConsents,
            'doctor' => [
                'user_id' => $doctor->user_id,
                'full_name' => $doctor->full_name,
                'username' => $doctor->username,
                'sip_number' => $doctor->sip_number ?? $profile['sip_number'],
                'str_number' => $doctor->str_number ?? $profile['str_number'],
                'specialization' => $profile['specialization'],
            ],
            'allergyWarnings' => $allergyAlert->warnings(
                $patient->allergy_notes,
                $record instanceof MedicalRecord
                    ? $record->prescriptions->pluck('medication_kfa_code')->all()
                    : [],
            ),
            'pdfUrl' => $record instanceof MedicalRecord
                ? route('dokter.rme.pdf', ['record' => $record->record_id])
                : null,
            ...$this->catalogOptions($catalog),
        ]);
    }

    public function store(
        Encounter $encounter,
        MedicalRecordRequest $request,
        QueueWorkflowService $queueWorkflow,
        QueueNumberService $queueNumbers,
        AuditTrail $auditTrail,
        ClinicCatalog $catalog,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $this->ensureEncounterAccess($doctor, $encounter);

        $encounter->loadMissing(['appointment.patient', 'medicalRecord']);
        $appointment = $encounter->appointment;

        if ($appointment === null) {
            abort(404, 'Data kunjungan untuk pemeriksaan ini tidak ditemukan.');
        }

        if ($encounter->medicalRecord instanceof MedicalRecord) {
            return redirect()
                ->route('dokter.rme.form', $encounter)
                ->with('error', 'Rekam medis kunjungan ini sudah ada. Gunakan halaman pembaruan.');
        }

        if (in_array($appointment->status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_SKIPPED], true)) {
            return back()->with('error', 'Antrean yang dibatalkan atau terlewat tidak dapat disimpan sebagai rekam medis.');
        }

        if ($appointment->status === Appointment::STATUS_WAITING) {
            try {
                $encounter = $queueWorkflow->startConsultation($doctor, $appointment);
                $auditTrail->record(
                    AuditLog::ACTION_CALL_QUEUE,
                    'appointment:'.$appointment->appointment_id,
                );
            } catch (DomainException $exception) {
                return back()->with('error', $exception->getMessage());
            }

            $appointment->refresh()->loadMissing('patient');
        }

        $appointment->loadMissing('patient');
        $patient = $appointment->patient;
        $data = $request->validated();

        $record = DB::transaction(function () use ($data, $encounter, $appointment, $patient, $doctor, $queueWorkflow, $queueNumbers, $auditTrail, $catalog): MedicalRecord {
            $encounter->fill([
                'doctor_id' => $doctor->user_id,
                'systolic_bp' => $data['systolic_bp'],
                'diastolic_bp' => $data['diastolic_bp'],
                'temperature' => $data['temperature'],
                'pulse_rate' => $data['pulse_rate'],
                'respiratory_rate' => $data['respiratory_rate'],
            ])->save();

            $record = MedicalRecord::create([
                'encounter_id' => $encounter->encounter_id,
                'patient_id' => $patient->patient_id,
                'doctor_id' => $doctor->user_id,
                'subjective_notes' => $data['subjective_notes'],
                'objective_notes' => $data['objective_notes'],
                'icd10_code' => $data['icd10_code'],
                'icd10_description' => config('icd10')[$data['icd10_code']],
                'icd9_code' => $data['icd9_code'],
                'icd9_description' => config('icd9')[$data['icd9_code']],
                'supporting_exam_notes' => $data['supporting_exam_notes'],
                'consent_given' => true,
                'consent_notes' => $data['consent_notes'],
                'referral_type' => $data['referral_type'],
                'referral_target' => $data['referral_target'] ?? null,
                'plan_notes' => $data['plan_notes'],
                'doctor_signature' => $doctor->full_name,
            ]);

            $this->syncPrescriptions($record, $data['prescriptions'] ?? []);
            $this->syncInformedConsent($encounter, $data, $catalog);
            $queueWorkflow->complete($appointment);
            $this->createInternalReferral($record, $patient, $doctor, $queueNumbers, $auditTrail, $catalog);

            $auditTrail->record(
                AuditLog::ACTION_CREATE_RME,
                'record:'.$record->record_id,
            );

            return $record->load('prescriptions');
        });

        $queueWorkflow->announce($appointment);

        return redirect()
            ->route('dokter.dashboard')
            ->with(
                'success',
                "Rekam medis {$patient->full_name} berhasil disimpan dan ditandatangani elektronik. "
                ."Antrean {$appointment->queue_number} selesai; PDF resume tersedia di portal pasien.",
            );
    }

    public function update(
        Encounter $encounter,
        MedicalRecordRequest $request,
        QueueNumberService $queueNumbers,
        QueueWorkflowService $queueWorkflow,
        AuditTrail $auditTrail,
        ClinicCatalog $catalog,
    ): RedirectResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $this->ensureEncounterAccess($doctor, $encounter);

        $encounter->loadMissing(['appointment.patient', 'medicalRecord']);
        $appointment = $encounter->appointment;
        $record = $encounter->medicalRecord;
        $patient = $appointment?->patient;

        if (! $record instanceof MedicalRecord || ! $appointment instanceof Appointment || ! $patient instanceof Patient) {
            return back()->with('error', 'Data rekam medis tidak lengkap untuk diperbarui.');
        }

        if (in_array($appointment->status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_SKIPPED], true)) {
            return back()->with('error', 'Antrean yang dibatalkan atau terlewat tidak dapat diperbarui.');
        }

        $data = $request->validated();
        $becameCompleted = $appointment->status !== Appointment::STATUS_COMPLETED;

        DB::transaction(function () use ($data, $encounter, $appointment, $patient, $doctor, $record, $queueNumbers, $queueWorkflow, $auditTrail, $catalog, $becameCompleted): void {
            $encounter->fill([
                'doctor_id' => $doctor->user_id,
                'systolic_bp' => $data['systolic_bp'],
                'diastolic_bp' => $data['diastolic_bp'],
                'temperature' => $data['temperature'],
                'pulse_rate' => $data['pulse_rate'],
                'respiratory_rate' => $data['respiratory_rate'],
            ])->save();

            $record->fill([
                'doctor_id' => $record->doctor_id ?? $doctor->user_id,
                'subjective_notes' => $data['subjective_notes'],
                'objective_notes' => $data['objective_notes'],
                'icd10_code' => $data['icd10_code'],
                'icd10_description' => config('icd10')[$data['icd10_code']],
                'icd9_code' => $data['icd9_code'],
                'icd9_description' => config('icd9')[$data['icd9_code']],
                'supporting_exam_notes' => $data['supporting_exam_notes'],
                'consent_given' => true,
                'consent_notes' => $data['consent_notes'],
                'referral_type' => $data['referral_type'],
                'referral_target' => $data['referral_target'] ?? null,
                'plan_notes' => $data['plan_notes'],
            ])->save();

            $record->prescriptions()->delete();
            $this->syncPrescriptions($record, $data['prescriptions'] ?? []);
            $this->syncInformedConsent($encounter, $data, $catalog);
            $this->createInternalReferral($record, $patient, $doctor, $queueNumbers, $auditTrail, $catalog);

            if ($becameCompleted) {
                $queueWorkflow->complete($appointment);
            }

            $auditTrail->record(
                AuditLog::ACTION_UPDATE_RME,
                'record:'.$record->record_id,
            );
        });

        if ($becameCompleted) {
            $queueWorkflow->announce($appointment);
        }

        return redirect()
            ->route('dokter.rme.form', $encounter)
            ->with('success', 'Perubahan rekam medis berhasil disimpan dan dicatat pada audit trail.');
    }

    public function streamPdf(
        Request $request,
        MedicalRecord $record,
        ResumePdfService $resumePdf,
        AuditTrail $auditTrail,
    ): HttpResponse {
        /** @var User $doctor */
        $doctor = $request->user();
        $this->ensureRecordAccess($doctor, $record);

        $auditTrail->record(AuditLog::ACTION_EXPORT_PDF, 'record:'.$record->record_id);

        return $resumePdf->make($record)->stream($resumePdf->filename($record));
    }

    private function ensureEncounterAccess(User $doctor, Encounter $encounter): void
    {
        $encounter->loadMissing('appointment');

        if ((int) $encounter->doctor_id === (int) $doctor->user_id) {
            return;
        }

        if ($encounter->doctor_id === null && $encounter->appointment?->doctor_name === $doctor->full_name) {
            $encounter->doctor_id = $doctor->user_id;
            $encounter->save();

            return;
        }

        abort(403, 'Rekam medis ini bukan milik dokter yang sedang bertugas.');
    }

    private function ensureRecordAccess(User $doctor, MedicalRecord $record): void
    {
        $record->loadMissing('encounter');

        if ((int) $record->doctor_id === (int) $doctor->user_id
            || (int) $record->encounter?->doctor_id === (int) $doctor->user_id) {
            return;
        }

        abort(403, 'Dokumen rekam medis ini bukan milik dokter yang sedang bertugas.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncInformedConsent(Encounter $encounter, array $data, ClinicCatalog $catalog): void
    {
        $code = (string) $data['icd9_code'];

        if (! in_array($code, $catalog->riskyProcedureCodes(), true)) {
            return;
        }

        $signature = trim((string) ($data['informed_consent_signature'] ?? ''));

        if ($signature === '') {
            return;
        }

        InformedConsent::query()->updateOrCreate(
            [
                'encounter_id' => $encounter->encounter_id,
                'procedure_icd9_code' => $code,
            ],
            [
                'patient_id' => $encounter->patient_id,
                'procedure_name' => config('icd9')[$code] ?? (string) $data['icd9_code'],
                'patient_signature_data' => $signature,
                'is_agreed' => (bool) ($data['informed_consent_agreed'] ?? false),
            ],
        );
    }

    private function createInternalReferral(
        MedicalRecord $record,
        Patient $patient,
        User $doctor,
        QueueNumberService $queueNumbers,
        AuditTrail $auditTrail,
        ClinicCatalog $catalog,
    ): void {
        if ($record->referral_type !== MedicalRecord::REFERRAL_INTERN || blank($record->referral_target)) {
            return;
        }

        $target = $catalog->resolveInternalReferral((string) $record->referral_target);

        if ($target === null) {
            return;
        }

        $alreadyQueued = Appointment::query()
            ->today()
            ->where('patient_id', $patient->patient_id)
            ->where('polyclinic_name', $target['polyclinic_name'])
            ->whereIn('status', [Appointment::STATUS_WAITING, Appointment::STATUS_IN_PROGRESS])
            ->exists();

        if ($alreadyQueued) {
            return;
        }

        $referralAppointment = Appointment::create([
            'patient_id' => $patient->patient_id,
            'queue_number' => $queueNumbers->next($target['polyclinic_name']),
            'polyclinic_name' => $target['polyclinic_name'],
            'doctor_name' => $target['doctor_name'],
            'status' => Appointment::STATUS_WAITING,
            'visit_date' => today(),
        ]);

        $auditTrail->record(
            AuditLog::ACTION_CREATE_REFERRAL,
            'appointment:'.$referralAppointment->appointment_id,
            $doctor,
            "Rujukan internal dari rekam medis #{$record->record_id} ke {$target['polyclinic_name']} "
            ."({$target['doctor_name']}); antrean {$referralAppointment->queue_number}.",
        );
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
                Log::warning('Kode obat KFA tidak ditemukan saat menyimpan resep.', [
                    'code' => $item['medication_kfa_code'],
                ]);

                continue;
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
                    'referral_type' => $record->referral_type,
                    'referral_target' => $record->referral_target,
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
     * @return array<string, mixed>
     */
    private function catalogOptions(ClinicCatalog $catalog): array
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
            'riskyIcd9Codes' => $catalog->riskyProcedureCodes(),
            'internalReferralOptions' => $catalog->internalReferralOptions(),
            'allergyGroups' => config('kfa.allergy_groups', []),
            'referralTypeOptions' => [
                ['value' => MedicalRecord::REFERRAL_NONE, 'label' => 'Tanpa Rujukan'],
                ['value' => MedicalRecord::REFERRAL_INTERN, 'label' => 'Rujukan Internal Poli'],
                ['value' => MedicalRecord::REFERRAL_EXTERNAL, 'label' => 'Rujukan Eksternal / BPJS'],
            ],
        ];
    }
}
