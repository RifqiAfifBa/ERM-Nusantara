<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\InformedConsent;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Services\ResumePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PdfAndQrTest extends TestCase
{
    use RefreshDatabase;

    private User $doctorUser;

    private Encounter $encounter;

    private User $patientUser;

    private Patient $patient;

    private MedicalRecord $record;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctorUser = User::factory()->doctor('dr. Fajar Ramadhan')->create([
            'username' => 'dr.fajar.test',
        ]);
        $this->patient = Patient::factory()->create(['nik' => '3171015803660001']);
        $this->patientUser = User::factory()->patient()->create([
            'nik' => $this->patient->nik,
            'full_name' => $this->patient->full_name,
        ]);

        $appointment = Appointment::factory()->for($this->patient)->completed()->create([
            'doctor_name' => 'dr. Fajar Ramadhan',
            'polyclinic_name' => 'Poli Umum',
        ]);
        $this->encounter = Encounter::factory()->for($appointment)->create([
            'patient_id' => $this->patient->patient_id,
            'doctor_id' => $this->doctorUser->user_id,
        ]);
        $this->record = MedicalRecord::factory()->for($this->encounter)->create([
            'patient_id' => $this->patient->patient_id,
            'doctor_id' => $this->doctorUser->user_id,
            'doctor_signature' => 'dr. Fajar Ramadhan',
            'referral_type' => MedicalRecord::REFERRAL_INTERN,
            'referral_target' => 'Poli Penyakit Dalam',
        ]);
        InformedConsent::create([
            'encounter_id' => $this->encounter->encounter_id,
            'patient_id' => $this->patient->patient_id,
            'procedure_icd9_code' => '99.21',
            'procedure_name' => 'Injeksi antibiotik',
            'patient_signature_data' => 'data:image/png;base64,'.base64_encode('signature-test'),
            'is_agreed' => true,
        ]);
        Prescription::factory()->create([
            'record_id' => $this->record->record_id,
        ]);
    }

    public function test_pdf_resume_is_one_page_and_can_be_streamed_by_owner(): void
    {
        $pdf = app(ResumePdfService::class)->make($this->record);
        $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());

        $response = $this->actingAs($this->patientUser)
            ->get(route('pasien.pdf.stream', ['record' => $this->record->record_id]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->patientUser->user_id,
            'action_type' => AuditLog::ACTION_EXPORT_PDF,
            'target_resource' => 'record:'.$this->record->record_id,
        ]);
    }

    public function test_patient_cannot_access_another_patients_resume(): void
    {
        $otherPatient = Patient::factory()->create();
        $otherUser = User::factory()->patient()->create([
            'nik' => $otherPatient->nik,
            'full_name' => $otherPatient->full_name,
        ]);

        $this->actingAs($otherUser)
            ->get(route('pasien.pdf.stream', ['record' => $this->record->record_id]))
            ->assertNotFound();
    }

    public function test_signed_verification_url_is_accepted_and_expired_url_is_rejected(): void
    {
        $signedUrl = URL::temporarySignedRoute(
            'verifikasi.resume',
            now()->addDay(),
            ['record' => $this->record->record_id],
        );
        $path = parse_url($signedUrl, PHP_URL_PATH).'?'.parse_url($signedUrl, PHP_URL_QUERY);

        $this->get($path)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Verification')
                ->where('valid', true)
                ->where('record.record_id', $this->record->record_id)
                ->where('patient.masked_nik', Str::mask($this->patient->nik, '*', 4, 8))
                ->where('verification.code', app(ResumePdfService::class)->verificationCode($this->record)));

        $this->get(route('verifikasi.resume', $this->record))
            ->assertForbidden();

        $expiredUrl = URL::temporarySignedRoute(
            'verifikasi.resume',
            now()->subMinute(),
            ['record' => $this->record->record_id],
        );
        $expiredPath = parse_url($expiredUrl, PHP_URL_PATH).'?'.parse_url($expiredUrl, PHP_URL_QUERY);

        $this->get($expiredPath)->assertForbidden();
    }

    public function test_qr_passport_exposes_svg_qr_and_verification_code(): void
    {
        $this->actingAs($this->patientUser)
            ->get(route('pasien.qr-passport', ['record' => $this->record->record_id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Patient/QrPassport')
                ->where('record.record_id', $this->record->record_id)
                ->where('verificationCode', app(ResumePdfService::class)->verificationCode($this->record))
                ->where('qrDataUri', fn (string $value): bool => str_starts_with($value, 'data:image/svg+xml;base64,')));
    }

    public function test_doctor_can_export_fhir_with_doctor_referral_and_consent_resources(): void
    {
        $response = $this->actingAs($this->doctorUser)
            ->get(route('dokter.rme.fhir', $this->record));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/fhir+json; charset=UTF-8');

        $bundle = $response->json();
        $this->assertSame('Bundle', $bundle['resourceType']);
        $this->assertSame('document', $bundle['type']);
        $this->assertNotEmpty($bundle['entry']);

        $resources = collect($bundle['entry'])->pluck('resource');
        $types = $resources->pluck('resourceType')->all();
        $this->assertSame('Composition', $types[0]);
        $this->assertContains('Patient', $types);
        $this->assertContains('Practitioner', $types);
        $this->assertContains('Encounter', $types);
        $this->assertContains('Condition', $types);
        $this->assertContains('MedicationRequest', $types);
        $this->assertContains('ServiceRequest', $types);
        $this->assertContains('Consent', $types);

        $practitioner = $resources->firstWhere('resourceType', 'Practitioner');
        $this->assertSame('dr. Fajar Ramadhan', $practitioner['name'][0]['text']);
        $this->assertSame($this->doctorUser->sip_number, $practitioner['identifier'][0]['value']);

        $referral = $resources->firstWhere('resourceType', 'ServiceRequest');
        $this->assertSame('INTERN', $referral['code']['coding'][0]['code']);
        $this->assertSame('Poli Penyakit Dalam', $referral['code']['text']);

        $consent = $resources->firstWhere('resourceType', 'Consent');
        $this->assertSame('permit', $consent['provision']['type']);
        $this->assertSame('99.21', $consent['provision']['code'][0]['coding'][0]['code']);
        $this->assertArrayNotHasKey('data', $consent['sourceAttachment'] ?? []);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->doctorUser->user_id,
            'action_type' => AuditLog::ACTION_EXPORT_FHIR,
            'target_resource' => 'record:'.$this->record->record_id,
        ]);
    }

    public function test_doctor_cannot_export_fhir_or_pdf_of_another_doctors_record(): void
    {
        $otherDoctor = User::factory()->doctor('dr. Nadia Kusuma')->create();

        $this->actingAs($otherDoctor)
            ->get(route('dokter.rme.fhir', $this->record))
            ->assertForbidden();

        $this->actingAs($otherDoctor)
            ->get(route('dokter.rme.pdf', $this->record))
            ->assertForbidden();

        $this->assertDatabaseMissing('audit_logs', [
            'user_id' => $otherDoctor->user_id,
            'action_type' => AuditLog::ACTION_EXPORT_FHIR,
        ]);
    }
}
