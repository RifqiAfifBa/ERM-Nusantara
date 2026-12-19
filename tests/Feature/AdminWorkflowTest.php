<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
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

    public function test_inactive_staff_cannot_login_to_admin_area(): void
    {
        User::factory()->inactive()->create([
            'username' => 'admin',
            'password_hash' => 'admin',
        ]);

        $this->post(route('admin.login.store'), [
            'username' => 'admin',
            'password' => 'admin',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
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
        $this->assertNotEmpty($patient->no_rm);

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

    public function test_admin_can_cancel_waiting_queue_but_not_in_progress_or_finished(): void
    {
        $admin = User::factory()->create();
        $waiting = Appointment::factory()->create([
            'queue_number' => 'A-20',
            'status' => Appointment::STATUS_WAITING,
            'visit_date' => today()->toDateString(),
        ]);
        $inProgress = Appointment::factory()->create([
            'queue_number' => 'A-21',
            'status' => Appointment::STATUS_IN_PROGRESS,
            'visit_date' => today()->toDateString(),
        ]);
        $completed = Appointment::factory()->completed()->create([
            'queue_number' => 'A-22',
            'visit_date' => today()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.queue.cancel', $waiting))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(Appointment::STATUS_CANCELLED, $waiting->fresh()->status);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.queue.cancel', $inProgress))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame(Appointment::STATUS_IN_PROGRESS, $inProgress->fresh()->status);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.queue.cancel', $completed))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame(Appointment::STATUS_COMPLETED, $completed->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->user_id,
            'action_type' => AuditLog::ACTION_CANCEL_QUEUE,
            'target_resource' => 'appointment:'.$waiting->appointment_id,
        ]);
    }

    public function test_admin_has_no_clinical_rme_queue_calling_or_fhir_routes(): void
    {
        $admin = User::factory()->create();
        $appointment = Appointment::factory()->create();

        $this->actingAs($admin)
            ->get(route('dokter.dashboard'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertFalse(Route::has('admin.queue.call-next'));
        $this->assertFalse(Route::has('admin.rme.create'));
        $this->assertFalse(Route::has('admin.rme.store'));
        $this->assertFalse(Route::has('admin.rme.edit'));
        $this->assertFalse(Route::has('admin.rme.fhir'));
        $this->assertFalse(Route::has('admin.rme.pdf.stream'));

        $this->actingAs($admin)
            ->get('/admin/rme/'.$appointment->appointment_id)
            ->assertNotFound();
    }

    public function test_admin_can_toggle_staff_status_and_cannot_deactivate_self(): void
    {
        $admin = User::factory()->create();
        $doctor = User::factory()->doctor('dr. Nadia Kusuma')->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.toggle-status', $doctor))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertFalse($doctor->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->user_id,
            'action_type' => AuditLog::ACTION_DEACTIVATE_ACCOUNT,
            'target_resource' => 'user:'.$doctor->user_id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.toggle-status', $doctor))
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue($doctor->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->user_id,
            'action_type' => AuditLog::ACTION_ACTIVATE_STAFF,
            'target_resource' => 'user:'.$doctor->user_id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.toggle-status', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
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
