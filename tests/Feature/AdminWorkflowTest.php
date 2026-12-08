<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_login_with_username_and_password(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin',
            'password_hash' => 'admin',
        ]);

        $this->post(route('admin.login.store'), [
            'username' => 'admin',
            'password' => 'admin',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_registers_patient_and_issues_queue_number(): void
    {
        $admin = User::factory()->create();
        $polyclinic = config('clinic.polyclinics')[0];

        $response = $this->actingAs($admin)->post(route('admin.appointments.store'), [
            'nik' => '3171015803660001',
            'full_name' => 'Raka Pratama',
            'birth_date' => '1990-01-02',
            'phone_number' => '081234567890',
            'polyclinic_name' => $polyclinic['name'],
            'doctor_name' => $polyclinic['doctors'][0],
        ]);

        $response
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $patient = Patient::query()->where('nik', '3171015803660001')->firstOrFail();
        $this->assertSame('Raka Pratama', $patient->full_name);

        $this->assertDatabaseHas('users', [
            'nik' => $patient->nik,
            'role' => User::ROLE_PASIEN,
            'is_password_set' => false,
            'password_hash' => null,
        ]);

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->patient_id,
            'queue_number' => 'A-01',
            'status' => Appointment::STATUS_WAITING,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->user_id,
            'action_type' => AuditLog::ACTION_CREATE_APPOINTMENT,
        ]);
    }

    public function test_queue_calling_only_allows_one_patient_in_progress(): void
    {
        $admin = User::factory()->create();
        $firstPatient = Patient::factory()->create();
        $secondPatient = Patient::factory()->create();
        $first = Appointment::factory()->for($firstPatient)->create([
            'queue_number' => 'A-01',
            'polyclinic_name' => 'Poli Umum',
        ]);
        $second = Appointment::factory()->for($secondPatient)->create([
            'queue_number' => 'A-02',
            'polyclinic_name' => 'Poli Umum',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.queue.call-next'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $first->fresh()->status);
        $this->assertSame(Appointment::STATUS_WAITING, $second->fresh()->status);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.queue.call-next'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame(Appointment::STATUS_WAITING, $second->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_admin_stores_encrypted_medical_record_and_completes_visit(): void
    {
        $admin = User::factory()->create();
        $appointment = Appointment::factory()->create();

        $payload = [
            'systolic_bp' => 122,
            'diastolic_bp' => 78,
            'temperature' => 36.7,
            'pulse_rate' => 76,
            'respiratory_rate' => 18,
            'subjective_notes' => 'Nyeri kepala berdenyut sejak dua hari, memberat saat aktivitas.',
            'objective_notes' => 'Compos mentis, tekanan darah 122/78 mmHg, pupil isokor.',
            'icd10_code' => array_key_first(config('icd10')),
            'icd9_code' => array_key_first(config('icd9')),
            'supporting_exam_notes' => 'Pemeriksaan darah rutin dalam batas normal.',
            'consent_given' => true,
            'consent_notes' => 'Pasien menyetujui rencana pemeriksaan dan terapi.',
            'plan_notes' => 'Analgesik, istirahat cukup, dan kontrol bila keluhan menetap.',
            'prescriptions' => [[
                'medication_kfa_code' => config('kfa.medications')[0]['code'],
                'dosage' => '1 tablet',
                'instruction_schedule' => 'Diminum pagi setelah makan',
            ]],
        ];

        $this->actingAs($admin)
            ->post(route('admin.rme.store', $appointment), $payload)
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $record = MedicalRecord::query()->firstOrFail();

        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->fresh()->status);
        $this->assertSame($payload['icd10_code'], $record->icd10_code);
        $this->assertDatabaseHas('encounters', [
            'appointment_id' => $appointment->appointment_id,
            'systolic_bp' => 122,
            'diastolic_bp' => 78,
        ]);
        $this->assertDatabaseHas('prescriptions', [
            'record_id' => $record->record_id,
            'medication_kfa_code' => $payload['prescriptions'][0]['medication_kfa_code'],
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->user_id,
            'action_type' => AuditLog::ACTION_CREATE_RME,
            'target_resource' => 'record:'.$record->record_id,
        ]);

        $stored = DB::table('medical_records')->where('record_id', $record->record_id)->first();
        $this->assertNotSame($payload['subjective_notes'], $stored->subjective_notes);
        $this->assertNotSame($payload['consent_notes'], $stored->consent_notes);
        $this->assertSame($payload['subjective_notes'], $record->subjective_notes);
    }

    public function test_opening_medical_record_form_is_recorded_in_audit_trail(): void
    {
        $admin = User::factory()->create();
        $appointment = Appointment::factory()->create([
            'status' => Appointment::STATUS_IN_PROGRESS,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rme.create', $appointment))
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->user_id,
            'action_type' => AuditLog::ACTION_VIEW_RME,
            'target_resource' => 'appointment:'.$appointment->appointment_id,
        ]);
    }

    public function test_admin_reset_password_deactivates_patient_portal_account(): void
    {
        $admin = User::factory()->create();
        $patient = Patient::factory()->create();
        $patientUser = User::factory()->patient()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.patients.reset-password', $patient))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $patientUser->refresh();

        $this->assertNull($patientUser->password_hash);
        $this->assertFalse($patientUser->is_password_set);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->user_id,
            'action_type' => AuditLog::ACTION_RESET_PASSWORD,
            'target_resource' => 'user:'.$patientUser->user_id,
        ]);
    }
}
