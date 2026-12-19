<?php

namespace App\Events;

use App\Models\Appointment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Perubahan status antrean dipancarkan ke pasien terkait dan layar publik.
 */
class QueueStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Appointment $appointment;

    public string $patientNik;

    public string $statusLabel;

    public function __construct(Appointment $appointment)
    {
        $appointment->loadMissing('patient');

        $this->appointment = $appointment;
        $this->patientNik = (string) $appointment->patient->nik;
        $this->statusLabel = $this->labelFor($appointment->status);
    }

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('patient-queue.'.$this->patientNik),
            new Channel('public-queue-display'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'queue.updated';
    }

    public function broadcastWith(): array
    {
        $visitDate = $this->appointment->visit_date;

        return [
            'appointment' => [
                'appointment_id' => $this->appointment->appointment_id,
                'queue_number' => $this->appointment->queue_number,
                'polyclinic_name' => $this->appointment->polyclinic_name,
                'doctor_name' => $this->appointment->doctor_name,
                'status' => $this->appointment->status,
                'visit_date' => $visitDate?->toDateString(),
                'call_count' => $this->appointment->call_count,
                'is_emergency' => $this->appointment->is_emergency,
                'updated_at' => $this->appointment->updated_at?->toIso8601String(),
            ],
            'patient_name' => $this->appointment->patient->full_name,
            'statusLabel' => $this->statusLabel,
            'status_label' => $this->statusLabel,
        ];
    }

    private function labelFor(string $status): string
    {
        return match ($status) {
            Appointment::STATUS_WAITING => 'MENUNGGU',
            Appointment::STATUS_IN_PROGRESS => 'MASUK RUANGAN',
            Appointment::STATUS_COMPLETED => 'SELESAI',
            Appointment::STATUS_SKIPPED => 'TERLEWAT',
            default => 'BATAL',
        };
    }
}
