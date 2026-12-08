<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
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

    private User $admin;

    private User $patientUser;

    private Patient $patient;

    private MedicalRecord $record;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->patient = Patient::factory()->create(['nik' => '3171015803660001']);
        $this->patientUser = User::factory()->patient()->create([
            'nik' => $this->patient->nik,
            'full_name' => $this->patient->full_name,
        ]);

        $appointment = Appointment::factory()->for($this->patient)->completed()->create();
        $encounter = Encounter::factory()->for($appointment)->create([
            'patient_id' => $this->patient->patient_id,
        ]);
        $this->record = MedicalRecord::factory()->for($encounter)->create([
            'patient_id' => $this->patient->patient_id,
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

    public function test_fhir_export_returns_bundle_and_is_audited(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.rme.fhir', $this->record));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/fhir+json; charset=UTF-8');

        $bundle = $response->json();
        $this->assertSame('Bundle', $bundle['resourceType']);
        $this->assertSame('document', $bundle['type']);
        $this->assertNotEmpty($bundle['entry']);

        $resources = collect($bundle['entry'])->pluck('resource.resourceType')->all();
        $this->assertSame('Composition', $resources[0]);
        $this->assertContains('Patient', $resources);
        $this->assertContains('Encounter', $resources);
        $this->assertContains('Condition', $resources);
        $this->assertContains('MedicationRequest', $resources);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->admin->user_id,
            'action_type' => AuditLog::ACTION_EXPORT_FHIR,
            'target_resource' => 'record:'.$this->record->record_id,
        ]);
    }
}
