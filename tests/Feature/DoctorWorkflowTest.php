<?php

namespace Tests\Feature;

use App\Events\QueueStatusUpdated;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\InformedConsent;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DoctorWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_accounts_are_seeded_from_catalog(): void
    {
        $this->assertDatabaseHas('users', [
            'username' => 'dr.fajar',
            'role' => User::ROLE_DOKTER,
            'full_name' => 'dr. Fajar Ramadhan',
            'sip_number' => 'SIP.3171/2026/0001',
            'is_active' => true,
            'is_password_set' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'dr.endah',
            'role' => User::ROLE_DOKTER,
            'full_name' => 'dr. Endah Wulandari, Sp.OG',
        ]);
    }

    public function test_guest_is_redirected_to_doctor_login_and_active_doctor_can_login(): void
    {
        $this->get(route('dokter.dashboard'))
            ->assertRedirect(route('dokter.login'));

        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create([
            'username' => 'dr.fajar.test',
            'password_hash' => 'rahasia123',
        ]);

        $this->post(route('dokter.login.store'), [
            'username' => 'dr.fajar.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dokter.dashboard'));

        $this->assertAuthenticatedAs($doctor);
    }

    public function test_inactive_doctor_cannot_login_or_access_doctor_area(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->inactive()->create([
            'username' => 'dr.nonaktif',
            'password_hash' => 'rahasia123',
        ]);

        $this->post(route('dokter.login.store'), [
            'username' => 'dr.nonaktif',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();

        $this->actingAs($doctor)
            ->get(route('dokter.dashboard'))
            ->assertRedirect(route('dokter.login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_doctor_dashboard_only_exposes_own_today_queue(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $otherDoctor = User::factory()->doctor('dr. Nadia Kusuma')->create();

        $own = Appointment::factory()->create([
            'queue_number' => 'A-01',
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'visit_date' => today()->toDateString(),
        ]);
        Appointment::factory()->create([
            'queue_number' => 'A-02',
            'doctor_name' => $otherDoctor->full_name,
            'visit_date' => today()->toDateString(),
        ]);
        Appointment::factory()->create([
            'queue_number' => 'A-03',
            'doctor_name' => $doctor->full_name,
            'visit_date' => today()->subDay()->toDateString(),
        ]);

        $this->actingAs($doctor)
            ->get(route('dokter.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dokter/Dashboard')
                ->has('queues', 1)
                ->where('queues.0.appointment_id', $own->appointment_id)
                ->where('stats.waiting', 1)
                ->where('doctor.full_name', 'dr. Fajar Ramadhan')
                ->where('doctor.sip_number', $doctor->sip_number));
    }

    public function test_call_next_recall_limit_skip_and_next_patient_workflow(): void
    {
        Event::fake([QueueStatusUpdated::class]);

        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $first = Appointment::factory()->create([
            'queue_number' => 'A-01',
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'visit_date' => today()->toDateString(),
        ]);
        $second = Appointment::factory()->create([
            'queue_number' => 'A-02',
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'visit_date' => today()->toDateString(),
        ]);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.call-next'))
            ->assertRedirect(route('dokter.dashboard'))
            ->assertSessionHas('success');

        $first->refresh();
        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $first->status);
        $this->assertSame(1, $first->call_count);
        $this->assertSame(Appointment::STATUS_WAITING, $second->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_CALL_QUEUE,
            'target_resource' => 'appointment:'.$first->appointment_id,
        ]);
        Event::assertDispatched(QueueStatusUpdated::class);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.call-next'))
            ->assertRedirect(route('dokter.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame(Appointment::STATUS_WAITING, $second->fresh()->status);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.recall', $first))
            ->assertSessionHas('success');
        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.recall', $first))
            ->assertSessionHas('success');

        $this->assertSame(3, $first->fresh()->call_count);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.recall', $first))
            ->assertSessionHas('error');

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.skip', $first))
            ->assertSessionHas('success');

        $this->assertSame(Appointment::STATUS_SKIPPED, $first->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_SKIP_QUEUE,
            'target_resource' => 'appointment:'.$first->appointment_id,
        ]);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.call-next'))
            ->assertSessionHas('success');

        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $second->fresh()->status);
    }

    public function test_call_next_succeeds_and_is_audited_when_broadcast_server_is_unreachable(): void
    {
        Event::listen(QueueStatusUpdated::class, function (): void {
            throw new BroadcastException('Pusher error: cURL error 7: Failed to connect to localhost:8080');
        });

        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $appointment = Appointment::factory()->create([
            'queue_number' => 'A-01',
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'visit_date' => today()->toDateString(),
        ]);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.call-next'))
            ->assertRedirect(route('dokter.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $appointment->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_CALL_QUEUE,
            'target_resource' => 'appointment:'.$appointment->appointment_id,
        ]);
    }

    public function test_skip_is_rejected_before_three_calls(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $appointment = Appointment::factory()->create([
            'queue_number' => 'A-05',
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'status' => Appointment::STATUS_IN_PROGRESS,
            'call_count' => 1,
            'visit_date' => today()->toDateString(),
        ]);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.skip', $appointment))
            ->assertSessionHas('error');

        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $appointment->fresh()->status);
    }

    public function test_doctor_can_open_rme_form_and_view_is_audited(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $patient = Patient::factory()->create(['allergy_notes' => 'Alergi penisilin']);
        $appointment = Appointment::factory()->for($patient)->create([
            'queue_number' => 'A-10',
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'visit_date' => today()->toDateString(),
        ]);

        $this->actingAs($doctor)
            ->post(route('dokter.queue.start-rme', $appointment))
            ->assertRedirect();

        $encounter = Encounter::query()->where('appointment_id', $appointment->appointment_id)->firstOrFail();
        $this->assertSame($doctor->user_id, $encounter->doctor_id);
        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $appointment->fresh()->status);

        $this->actingAs($doctor)
            ->get(route('dokter.rme.form', $encounter))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dokter/MedicalRecordForm')
                ->where('mode', 'create')
                ->where('patient.full_name', $patient->full_name)
                ->where('doctor.sip_number', $doctor->sip_number));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_VIEW_RME,
            'target_resource' => 'appointment:'.$appointment->appointment_id,
        ]);
    }

    public function test_doctor_stores_encrypted_rme_with_prescription_internal_referral_and_completion(): void
    {
        Event::fake([QueueStatusUpdated::class]);

        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $patient = Patient::factory()->create(['allergy_notes' => 'Alergi penisilin']);
        $appointment = Appointment::factory()->for($patient)->create([
            'queue_number' => 'A-11',
            'doctor_name' => $doctor->full_name,
            'polyclinic_name' => 'Poli Umum',
            'visit_date' => today()->toDateString(),
        ]);
        $encounter = Encounter::factory()->for($appointment)->create([
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);
        $payload = $this->rmePayload([
            'referral_type' => MedicalRecord::REFERRAL_INTERN,
            'referral_target' => 'Poli Penyakit Dalam',
            'prescriptions' => [[
                'medication_kfa_code' => '93001535',
                'dosage' => '3 x 1 tablet',
                'instruction_schedule' => 'Habiskan setelah makan',
            ]],
        ]);

        $this->actingAs($doctor)
            ->post(route('dokter.rme.store', $encounter), $payload)
            ->assertRedirect(route('dokter.dashboard'))
            ->assertSessionHas('success');

        $record = MedicalRecord::query()->firstOrFail();
        $this->assertSame($doctor->user_id, $record->doctor_id);
        $this->assertSame('dr. Fajar Ramadhan', $record->doctor_signature);
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->fresh()->status);
        $this->assertSame($payload['subjective_notes'], $record->subjective_notes);
        $this->assertDatabaseHas('prescriptions', [
            'record_id' => $record->record_id,
            'medication_kfa_code' => '93001535',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_CREATE_RME,
            'target_resource' => 'record:'.$record->record_id,
        ]);

        $stored = DB::table('medical_records')->where('record_id', $record->record_id)->first();
        $this->assertNotSame($payload['subjective_notes'], $stored->subjective_notes);
        $this->assertNotSame($payload['plan_notes'], $stored->plan_notes);

        $referralAppointment = Appointment::query()
            ->where('appointment_id', '!=', $appointment->appointment_id)
            ->where('patient_id', $patient->patient_id)
            ->first();

        $this->assertNotNull($referralAppointment);
        $this->assertSame('Poli Penyakit Dalam', $referralAppointment->polyclinic_name);
        $this->assertSame('dr. Anindya Prameswari, Sp.PD', $referralAppointment->doctor_name);
        $this->assertSame(Appointment::STATUS_WAITING, $referralAppointment->status);
        $this->assertSame('D-01', $referralAppointment->queue_number);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_CREATE_REFERRAL,
            'target_resource' => 'appointment:'.$referralAppointment->appointment_id,
        ]);
        Event::assertDispatched(QueueStatusUpdated::class);
    }

    public function test_risky_procedure_requires_consent_signature_and_stores_encrypted_consent(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $patient = Patient::factory()->create();
        $appointment = Appointment::factory()->for($patient)->create([
            'doctor_name' => $doctor->full_name,
            'status' => Appointment::STATUS_IN_PROGRESS,
            'call_count' => 1,
            'visit_date' => today()->toDateString(),
        ]);
        $encounter = Encounter::factory()->for($appointment)->create([
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);

        $this->actingAs($doctor)
            ->from(route('dokter.rme.form', $encounter))
            ->post(route('dokter.rme.store', $encounter), $this->rmePayload([
                'icd9_code' => '99.21',
            ]))
            ->assertRedirect(route('dokter.rme.form', $encounter))
            ->assertSessionHasErrors(['informed_consent_signature', 'informed_consent_agreed']);

        $this->assertDatabaseCount('medical_records', 0);

        $signature = 'data:image/png;base64,'.base64_encode('patient-signature-bytes');

        $this->actingAs($doctor)
            ->post(route('dokter.rme.store', $encounter), $this->rmePayload([
                'icd9_code' => '99.21',
                'informed_consent_signature' => $signature,
                'informed_consent_agreed' => true,
            ]))
            ->assertRedirect(route('dokter.dashboard'))
            ->assertSessionHas('success');

        $record = MedicalRecord::query()->firstOrFail();
        $consent = InformedConsent::query()->firstOrFail();

        $this->assertSame('99.21', $consent->procedure_icd9_code);
        $this->assertTrue($consent->is_agreed);
        $this->assertSame($signature, $consent->patient_signature_data);

        $stored = DB::table('informed_consents')->where('consent_id', $consent->consent_id)->first();
        $this->assertNotSame($signature, $stored->patient_signature_data);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_CREATE_RME,
            'target_resource' => 'record:'.$record->record_id,
        ]);
    }

    public function test_doctor_can_update_own_record_but_cannot_modify_other_doctors_record(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $otherDoctor = User::factory()->doctor('dr. Nadia Kusuma')->create();
        $patient = Patient::factory()->create();
        $appointment = Appointment::factory()->for($patient)->completed()->create([
            'doctor_name' => $doctor->full_name,
            'visit_date' => today()->toDateString(),
        ]);
        $encounter = Encounter::factory()->for($appointment)->create([
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);
        $record = MedicalRecord::factory()->for($encounter)->create([
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctor->user_id,
        ]);
        $originalNotes = $record->subjective_notes;

        $this->actingAs($otherDoctor)
            ->put(route('dokter.rme.update', $encounter), $this->rmePayload())
            ->assertForbidden();

        $this->actingAs($doctor)
            ->put(route('dokter.rme.update', $encounter), $this->rmePayload([
                'subjective_notes' => 'Catatan subjektif diperbarui setelah evaluasi ulang.',
                'plan_notes' => 'Rencana terapi diperbarui dan kontrol satu minggu.',
            ]))
            ->assertRedirect(route('dokter.rme.form', $encounter))
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertNotSame($originalNotes, $record->subjective_notes);
        $this->assertSame('Catatan subjektif diperbarui setelah evaluasi ulang.', $record->subjective_notes);
        $this->assertDatabaseCount('prescriptions', 1);
        $this->assertTrue(Prescription::query()->where('record_id', $record->record_id)->exists());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_UPDATE_RME,
            'target_resource' => 'record:'.$record->record_id,
        ]);
    }

    public function test_doctor_cannot_recall_or_skip_another_doctors_queue(): void
    {
        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $otherDoctor = User::factory()->doctor('dr. Nadia Kusuma')->create();
        $appointment = Appointment::factory()->create([
            'doctor_name' => $otherDoctor->full_name,
            'status' => Appointment::STATUS_IN_PROGRESS,
            'call_count' => 3,
            'visit_date' => today()->toDateString(),
        ]);

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.recall', $appointment))
            ->assertSessionHas('error');

        $this->actingAs($doctor)
            ->from(route('dokter.dashboard'))
            ->post(route('dokter.queue.skip', $appointment))
            ->assertSessionHas('error');

        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $appointment->fresh()->status);
    }

    public function test_break_glass_search_creates_emergency_visit_and_audits_reason(): void
    {
        Event::fake([QueueStatusUpdated::class]);

        $doctor = User::factory()->doctor('dr. Fajar Ramadhan')->create();
        $patient = Patient::factory()->create([
            'nik' => '3171015803660001',
            'full_name' => 'Siti Aminah',
        ]);

        $this->actingAs($doctor)
            ->getJson(route('dokter.break-glass.search', ['q' => '317101']))
            ->assertOk()
            ->assertJsonPath('patients.0.patient_id', $patient->patient_id)
            ->assertJsonPath('patients.0.no_rm', $patient->no_rm);

        $reason = 'Pasien tidak sadar di triase IGD dan rekam medis tidak dapat diverifikasi.';

        $response = $this->actingAs($doctor)
            ->post(route('dokter.break-glass.store'), [
                'patient_id' => $patient->patient_id,
                'reason' => $reason,
            ]);

        $appointment = Appointment::query()->where('is_emergency', true)->firstOrFail();
        $encounter = Encounter::query()->where('appointment_id', $appointment->appointment_id)->firstOrFail();

        $response
            ->assertRedirect(route('dokter.rme.form', $encounter))
            ->assertSessionHas('success');

        $this->assertSame('IGD', $appointment->polyclinic_name);
        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $appointment->status);
        $this->assertSame($doctor->full_name, $appointment->doctor_name);
        $this->assertSame('IGD-01', $appointment->queue_number);
        $this->assertSame($doctor->user_id, $encounter->doctor_id);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->user_id,
            'action_type' => AuditLog::ACTION_BREAK_GLASS,
            'target_resource' => 'patient:'.$patient->patient_id,
            'reason' => $reason,
        ]);
        Event::assertDispatched(QueueStatusUpdated::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function rmePayload(array $overrides = []): array
    {
        $riskyCodes = config('clinic.informed_consent.risky_icd9', []);
        $nonRiskyCode = collect(array_keys(config('icd9', [])))
            ->first(fn (string $code): bool => ! in_array($code, $riskyCodes, true));

        return array_merge([
            'systolic_bp' => 122,
            'diastolic_bp' => 78,
            'temperature' => 36.7,
            'pulse_rate' => 76,
            'respiratory_rate' => 18,
            'subjective_notes' => 'Nyeri kepala berdenyut sejak dua hari, memberat saat aktivitas.',
            'objective_notes' => 'Compos mentis, tekanan darah 122/78 mmHg, pupil isokor.',
            'icd10_code' => array_key_first(config('icd10')),
            'icd9_code' => $nonRiskyCode,
            'supporting_exam_notes' => 'Pemeriksaan darah rutin dalam batas normal.',
            'consent_given' => true,
            'consent_notes' => 'Pasien menyetujui rencana pemeriksaan dan terapi.',
            'plan_notes' => 'Analgesik, istirahat cukup, dan kontrol bila keluhan menetap.',
            'referral_type' => MedicalRecord::REFERRAL_NONE,
            'referral_target' => null,
            'prescriptions' => [[
                'medication_kfa_code' => '92001267',
                'dosage' => '3 x 1 tablet',
                'instruction_schedule' => 'Diminum sesudah makan',
            ]],
        ], $overrides);
    }
}
