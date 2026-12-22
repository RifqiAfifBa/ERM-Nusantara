<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\MedicalCertificate;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Services\MedicalCertificatePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicalCertificateTest extends TestCase
{
    use RefreshDatabase;

    private function createEncounterRecord(User $doctor, Patient $patient): MedicalRecord
    {
        $appointment = Appointment::factory()->create([
            'patient_id' => $patient->patient_id,
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'status' => Appointment::STATUS_COMPLETED,
            'visit_date' => today(),
        ]);

        $encounter = Encounter::factory()->create([
            'appointment_id' => $appointment->appointment_id,
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);

        return MedicalRecord::factory()->create([
            'encounter_id' => $encounter->encounter_id,
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
            'doctor_signature' => $doctor->full_name,
        ]);
    }

    public function test_doctor_can_issue_sick_leave_certificate_and_log_audit(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $patient = Patient::factory()->create();
        $record = $this->createEncounterRecord($doctor, $patient);

        $response = $this->actingAs($doctor)->post(route('dokter.certificates.store'), [
            'record_id' => $record->record_id,
            'type' => MedicalCertificate::TYPE_SICK_LEAVE,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
            'purpose' => 'Izin tidak masuk kerja',
            'notes' => 'Pasien disarankan istirahat cukup di rumah.',
        ]);

        $response->assertRedirect(route('dokter.certificates.index'));
        $response->assertSessionHas('success');

        $certificate = MedicalCertificate::query()->firstOrFail();

        $this->assertSame(MedicalCertificate::TYPE_SICK_LEAVE, $certificate->type);
        $this->assertSame(3, $certificate->rest_days);
        $this->assertSame($patient->patient_id, $certificate->patient_id);
        $this->assertSame($doctor->user_id, $certificate->doctor_id);
        $this->assertStringStartsWith('SKS/', $certificate->certificate_number);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_CREATE_CERTIFICATE,
            'target_resource' => 'certificate:'.$certificate->certificate_id,
        ]);
    }

    public function test_sick_leave_requires_valid_date_range_max_30_days(): void
    {
        $doctor = User::factory()->doctor()->create();
        $patient = Patient::factory()->create();
        $record = $this->createEncounterRecord($doctor, $patient);

        $this->actingAs($doctor)
            ->post(route('dokter.certificates.store'), [
                'record_id' => $record->record_id,
                'type' => MedicalCertificate::TYPE_SICK_LEAVE,
                'start_date' => null,
                'end_date' => null,
            ])
            ->assertSessionHasErrors(['start_date', 'end_date']);

        $this->actingAs($doctor)
            ->post(route('dokter.certificates.store'), [
                'record_id' => $record->record_id,
                'type' => MedicalCertificate::TYPE_SICK_LEAVE,
                'start_date' => today()->toDateString(),
                'end_date' => today()->addDays(35)->toDateString(),
            ])
            ->assertSessionHasErrors(['end_date']);
    }

    public function test_doctor_can_issue_health_and_medical_certificates(): void
    {
        $doctor = User::factory()->doctor()->create();
        $patient = Patient::factory()->create();
        $record = $this->createEncounterRecord($doctor, $patient);

        $this->actingAs($doctor)->post(route('dokter.certificates.store'), [
            'record_id' => $record->record_id,
            'type' => MedicalCertificate::TYPE_HEALTH,
            'purpose' => 'Persyaratan melamar kerja',
            'notes' => 'Pasien sehat jasmani.',
        ])->assertRedirect(route('dokter.certificates.index'));

        $this->actingAs($doctor)->post(route('dokter.certificates.store'), [
            'record_id' => $record->record_id,
            'type' => MedicalCertificate::TYPE_MEDICAL,
            'purpose' => 'Keterangan berobat rawat jalan',
        ])->assertRedirect(route('dokter.certificates.index'));

        $this->assertDatabaseHas('medical_certificates', ['type' => MedicalCertificate::TYPE_HEALTH, 'rest_days' => null]);
        $this->assertDatabaseHas('medical_certificates', ['type' => MedicalCertificate::TYPE_MEDICAL, 'rest_days' => null]);
    }

    public function test_other_doctor_cannot_access_or_update_certificate(): void
    {
        $ownerDoctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $otherDoctor = User::factory()->doctor('dr. Nadia Kusuma')->create();
        $patient = Patient::factory()->create();
        $record = $this->createEncounterRecord($ownerDoctor, $patient);

        $certificate = MedicalCertificate::factory()->create([
            'record_id' => $record->record_id,
            'patient_id' => $patient->patient_id,
            'doctor_id' => $ownerDoctor->user_id,
        ]);

        $this->actingAs($otherDoctor)
            ->post(route('dokter.certificates.store'), [
                'record_id' => $record->record_id,
                'type' => MedicalCertificate::TYPE_MEDICAL,
            ])
            ->assertForbidden();

        $this->actingAs($otherDoctor)
            ->put(route('dokter.certificates.update', $certificate), [
                'type' => MedicalCertificate::TYPE_HEALTH,
            ])
            ->assertForbidden();

        $this->actingAs($otherDoctor)
            ->get(route('dokter.certificates.pdf', $certificate))
            ->assertForbidden();
    }

    public function test_patient_can_view_and_download_own_sick_leave_pdf(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $patient = Patient::factory()->create();
        $patientUser = User::factory()->patient()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);
        $record = $this->createEncounterRecord($doctor, $patient);

        $certificate = MedicalCertificate::factory()->create([
            'record_id' => $record->record_id,
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);

        $this->actingAs($patientUser)
            ->get(route('pasien.certificates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Patient/MedicalCertificates')
                ->has('certificates.data', 1));

        $download = $this->actingAs($patientUser)
            ->get(route('pasien.certificates.download', $certificate));

        $download->assertOk();
        $download->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $download->getContent());

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $patientUser->user_id,
            'action_type' => AuditLog::ACTION_EXPORT_CERTIFICATE_PDF,
            'target_resource' => 'certificate:'.$certificate->certificate_id,
        ]);
    }

    public function test_patient_cannot_download_another_patients_certificate(): void
    {
        $doctor = User::factory()->doctor()->create();
        $patientA = Patient::factory()->create();
        $patientB = Patient::factory()->create();
        $patientBUser = User::factory()->patient()->create([
            'nik' => $patientB->nik,
            'full_name' => $patientB->full_name,
        ]);
        $recordA = $this->createEncounterRecord($doctor, $patientA);

        $certificateA = MedicalCertificate::factory()->create([
            'record_id' => $recordA->record_id,
            'patient_id' => $patientA->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);

        $this->actingAs($patientBUser)
            ->get(route('pasien.certificates.download', $certificateA))
            ->assertForbidden();

        $this->actingAs($patientBUser)
            ->get(route('pasien.certificates.stream', $certificateA))
            ->assertForbidden();
    }

    public function test_signed_public_verification_url_validates_certificate(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $patient = Patient::factory()->create();
        $record = $this->createEncounterRecord($doctor, $patient);
        $certificate = MedicalCertificate::factory()->create([
            'record_id' => $record->record_id,
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);

        $this->get(route('verifikasi.surat', $certificate))->assertForbidden();

        $signedUrl = app(MedicalCertificatePdfService::class)->verificationUrl($certificate);

        $this->get($signedUrl)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Verification')
                ->where('documentType', 'certificate')
                ->where('valid', true)
                ->where('certificate.certificate_number', $certificate->certificate_number));
    }
}
