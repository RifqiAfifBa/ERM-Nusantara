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
