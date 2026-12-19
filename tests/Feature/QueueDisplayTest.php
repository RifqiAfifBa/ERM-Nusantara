<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QueueDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_queue_display_shows_today_calls_without_login(): void
    {
        Appointment::factory()->create([
            'queue_number' => 'A-02',
            'status' => Appointment::STATUS_IN_PROGRESS,
            'visit_date' => today()->toDateString(),
        ]);
        Appointment::factory()->create([
            'queue_number' => 'A-03',
            'status' => Appointment::STATUS_WAITING,
            'visit_date' => today()->toDateString(),
        ]);
        Appointment::factory()->create([
            'queue_number' => 'A-01',
            'status' => Appointment::STATUS_COMPLETED,
            'visit_date' => today()->toDateString(),
        ]);
        Appointment::factory()->create([
            'queue_number' => 'B-01',
            'status' => Appointment::STATUS_WAITING,
            'visit_date' => today()->subDay()->toDateString(),
        ]);

        $this->get(route('queue.display'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/QueueDisplay')
                ->where('currentQueue.queue_number', 'A-02')
                ->has('waitingQueues', 1)
                ->where('waitingQueues.0.queue_number', 'A-03')
                ->where('stats.waiting', 1)
                ->where('stats.completed', 1)
                ->where('today.iso', today()->toDateString()));
    }

    public function test_public_queue_display_exposes_call_count_and_time_so_recalls_are_announced(): void
    {
        $this->travelTo(today()->setTime(9, 0));

        $appointment = Appointment::factory()->create([
            'queue_number' => 'A-04',
            'status' => Appointment::STATUS_IN_PROGRESS,
            'visit_date' => today()->toDateString(),
            'call_count' => 1,
            'called_at' => now(),
        ]);

        $this->get(route('queue.display'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentQueue.call_count', 1)
                ->where('currentQueue.called_at', now()->toIso8601String()));

        $this->travel(2)->minutes();
        $appointment->forceFill(['call_count' => 2, 'called_at' => now()])->save();

        $this->get(route('queue.display'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentQueue.appointment_id', $appointment->appointment_id)
                ->where('currentQueue.call_count', 2)
                ->where('currentQueue.called_at', now()->toIso8601String()));
    }

    public function test_public_queue_display_shows_most_recent_call_across_doctors(): void
    {
        $this->travelTo(today()->setTime(9, 0));

        Appointment::factory()->create([
            'queue_number' => 'C-01',
            'status' => Appointment::STATUS_IN_PROGRESS,
            'visit_date' => today()->toDateString(),
            'call_count' => 1,
            'called_at' => now(),
        ]);
        $recalled = Appointment::factory()->create([
            'queue_number' => 'F-02',
            'status' => Appointment::STATUS_IN_PROGRESS,
            'visit_date' => today()->toDateString(),
            'call_count' => 2,
            'called_at' => now()->addMinutes(5),
        ]);

        $this->get(route('queue.display'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentQueue.appointment_id', $recalled->appointment_id)
                ->where('currentQueue.queue_number', 'F-02'));
    }

    public function test_public_queue_display_handles_no_active_call(): void
    {
        $this->get(route('queue.display'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/QueueDisplay')
                ->where('currentQueue', null)
                ->has('waitingQueues', 0)
                ->where('stats.waiting', 0)
                ->where('stats.completed', 0));
    }
}
