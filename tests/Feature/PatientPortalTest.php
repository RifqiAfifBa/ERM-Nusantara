<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PatientPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_patient_login(): void
    {
        $this->get(route('pasien.dashboard'))
            ->assertRedirect(route('pasien.login'));
    }

    public function test_active_patient_can_login_with_nik(): void
    {
        $patient = Patient::factory()->create(['nik' => '3171015803660001']);
        $user = User::factory()->patient()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);

        $this->post(route('pasien.login.store'), [
            'nik' => $patient->nik,
            'password' => 'password',
        ])->assertRedirect(route('pasien.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_patient_can_logout_and_is_redirected_to_patient_login(): void
    {
        $user = User::factory()->patient()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('pasien.login'))
            ->assertSessionHas('success');

        $this->assertGuest();

        $this->get(route('pasien.profile.edit'))
            ->assertRedirect(route('pasien.login'));
    }

    public function test_unactivated_patient_is_sent_to_activation_flow(): void
    {
        $patient = Patient::factory()->create(['nik' => '3171015803660001']);
        User::factory()->patient()->unactivated()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);

        $this->post(route('pasien.login.store'), [
            'nik' => $patient->nik,
            'password' => 'password',
        ])->assertRedirect(route('pasien.aktivasi', ['nik' => $patient->nik]));
    }

    public function test_patient_activates_account_with_nik_and_birth_date(): void
    {
        $patient = Patient::factory()->create([
            'nik' => '3171015803660001',
            'birth_date' => '1966-03-18',
        ]);
        $user = User::factory()->patient()->unactivated()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);

        $this->post(route('pasien.aktivasi.verify'), [
            'nik' => $patient->nik,
            'birth_date' => '1966-03-18',
        ])
            ->assertRedirect(route('pasien.aktivasi'))
            ->assertSessionHas('success');

        $this->post(route('pasien.aktivasi.store'), [
            'password' => 'sehat12345',
            'password_confirmation' => 'sehat12345',
        ])->assertRedirect(route('pasien.dashboard'));

        $user->refresh();

        $this->assertTrue($user->is_password_set);
        $this->assertTrue(Hash::check('sehat12345', $user->password_hash));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->user_id,
            'action_type' => AuditLog::ACTION_ACTIVATE_ACCOUNT,
            'target_resource' => 'user:'.$user->user_id,
        ]);
    }

    public function test_activation_rejects_wrong_birth_date(): void
    {
        $patient = Patient::factory()->create([
            'nik' => '3171015803660001',
            'birth_date' => '1966-03-18',
        ]);
        User::factory()->patient()->unactivated()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);

        $this->from(route('pasien.aktivasi'))
            ->post(route('pasien.aktivasi.verify'), [
                'nik' => $patient->nik,
                'birth_date' => '1966-03-19',
            ])
            ->assertRedirect(route('pasien.aktivasi'))
            ->assertSessionHasErrors('nik');

        $this->assertGuest();
    }

    public function test_dashboard_uses_newest_record_and_keeps_history_order(): void
    {
        $patient = Patient::factory()->create(['nik' => '3171015803660001']);
        $user = User::factory()->patient()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);

        $newerVisit = Carbon::today()->subMonth();
        $olderVisit = Carbon::today()->subMonths(2);
        $newer = $this->createRecord($patient, $newerVisit, $newerVisit->copy()->setTime(9, 0));
        $older = $this->createRecord($patient, $olderVisit, $olderVisit->copy()->setTime(9, 0));

        $this->assertGreaterThan($newer->record_id, $older->record_id);

        $this->actingAs($user)
            ->get(route('pasien.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Patient/Dashboard')
                ->where('latestRecord.record_id', $newer->record_id)
                ->where('history.0.record_id', $newer->record_id)
                ->where('history.1.record_id', $older->record_id)
                ->where('stats.totalVisits', 2)
                ->where('stats.lastVisitDate', $newerVisit->toDateString()));
    }

    public function test_patient_history_only_exposes_own_records(): void
    {
        $patient = Patient::factory()->create(['nik' => '3171015803660001']);
        $user = User::factory()->patient()->create([
            'nik' => $patient->nik,
            'full_name' => $patient->full_name,
        ]);
        $otherPatient = Patient::factory()->create();

        $own = $this->createRecord($patient, Carbon::today()->subMonth(), Carbon::today()->subMonth());
        $this->createRecord($otherPatient, Carbon::today(), Carbon::today());

        $this->actingAs($user)
            ->get(route('pasien.history'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Patient/History')
                ->has('records.data', 1)
                ->where('records.data.0.record_id', $own->record_id));
    }

    private function createRecord(Patient $patient, Carbon $visitDate, Carbon $createdAt): MedicalRecord
    {
        $appointment = Appointment::factory()->for($patient)->completed()->create([
            'visit_date' => $visitDate->toDateString(),
        ]);
        $encounter = Encounter::factory()->for($appointment)->create([
            'patient_id' => $patient->patient_id,
        ]);

        return MedicalRecord::factory()->for($encounter)->create([
            'patient_id' => $patient->patient_id,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
