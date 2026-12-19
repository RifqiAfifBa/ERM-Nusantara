<?php

namespace App\Services;

use App\Events\QueueStatusUpdated;
use App\Models\Appointment;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\User;
use DomainException;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\DB;

/**
 * Semua perpindahan status antrean dokter berjalan di satu tempat agar
 * aturan panggilan, batas panggil ulang, dan siaran real-time konsisten.
 */
class QueueWorkflowService
{
    public function callNext(User $doctor): Appointment
    {
        $this->ensureActiveDoctor($doctor);

        $currentlyCalled = Appointment::query()
            ->today()
            ->where('doctor_name', $doctor->full_name)
            ->where('status', Appointment::STATUS_IN_PROGRESS)
            ->with('patient')
            ->first();

        if ($currentlyCalled instanceof Appointment) {
            throw new DomainException(
                "Masih ada pasien dipanggil: {$currentlyCalled->queue_number} - "
                ."{$currentlyCalled->patient->full_name}. Selesaikan atau tandai terlewat terlebih dahulu.",
            );
        }

        $next = Appointment::query()
            ->today()
            ->where('doctor_name', $doctor->full_name)
            ->where('status', Appointment::STATUS_WAITING)
            ->orderBy('queue_number')
            ->first();

        if (! $next instanceof Appointment) {
            throw new DomainException('Tidak ada antrean menunggu untuk dokter ini hari ini.');
        }

        $next->status = Appointment::STATUS_IN_PROGRESS;
        $next->call_count = max(1, (int) $next->call_count + 1);
        $next->called_at = now();
        $next->save();

        $this->broadcast($next);

        return $next->load('patient');
    }

    public function recall(User $doctor, Appointment $appointment): Appointment
    {
        $this->assertOwnedTodayAppointment($doctor, $appointment);

        if ($appointment->status !== Appointment::STATUS_IN_PROGRESS) {
            throw new DomainException('Hanya pasien yang sedang dipanggil yang dapat dipanggil ulang.');
        }

        if ((int) $appointment->call_count >= 3) {
            throw new DomainException('Pasien sudah dipanggil 3 kali. Tandai terlewat bila tidak hadir.');
        }

        $appointment->call_count = (int) $appointment->call_count + 1;
        $appointment->called_at = now();
        $appointment->save();

        $this->broadcast($appointment);

        return $appointment->load('patient');
    }

    public function skip(User $doctor, Appointment $appointment): Appointment
    {
        $this->assertOwnedTodayAppointment($doctor, $appointment);

        if (! in_array($appointment->status, [Appointment::STATUS_WAITING, Appointment::STATUS_IN_PROGRESS], true)) {
            throw new DomainException('Antrean ini tidak dapat ditandai terlewat.');
        }

        if ((int) $appointment->call_count < 3) {
            throw new DomainException(
                'Pasien harus dipanggil minimal 3 kali sebelum ditandai terlewat. '
                ."Panggilan saat ini: {$appointment->call_count} kali.",
            );
        }

        $appointment->status = Appointment::STATUS_SKIPPED;
        $appointment->called_at = now();
        $appointment->save();

        $this->broadcast($appointment);

        return $appointment->load('patient');
    }

    public function startConsultation(User $doctor, Appointment $appointment): Encounter
    {
        $this->assertOwnedTodayAppointment($doctor, $appointment);

        if (in_array($appointment->status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_SKIPPED], true)) {
            throw new DomainException('Antrean yang dibatalkan atau terlewat tidak dapat diperiksa.');
        }

        if ($appointment->status === Appointment::STATUS_COMPLETED) {
            $existing = $appointment->encounter()->first();

            if ($existing instanceof Encounter && $existing->medicalRecord()->exists()) {
                return $existing;
            }

            throw new DomainException('Antrean selesai tanpa rekam medis. Hubungi pengelola data.');
        }

        $transitioned = false;

        if ($appointment->status === Appointment::STATUS_WAITING) {
            $anotherPatientIsCalled = Appointment::query()
                ->today()
                ->where('doctor_name', $doctor->full_name)
                ->where('status', Appointment::STATUS_IN_PROGRESS)
                ->whereKeyNot($appointment->appointment_id)
                ->exists();

            if ($anotherPatientIsCalled) {
                throw new DomainException(
                    'Masih ada pasien lain yang sedang dipanggil. Selesaikan rekam medisnya terlebih dahulu.',
                );
            }

            $appointment->status = Appointment::STATUS_IN_PROGRESS;
            $appointment->call_count = max(1, (int) $appointment->call_count + 1);
            $appointment->called_at = now();
            $appointment->save();
            $transitioned = true;
        }

        $encounter = Encounter::query()->firstOrCreate(
            ['appointment_id' => $appointment->appointment_id],
            [
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $doctor->user_id,
            ],
        );

        if ($encounter->doctor_id === null) {
            $encounter->doctor_id = $doctor->user_id;
            $encounter->save();
        }

        if ($transitioned) {
            $this->broadcast($appointment);
        }

        return $encounter;
    }

    public function complete(Appointment $appointment): Appointment
    {
        $appointment->status = Appointment::STATUS_COMPLETED;
        $appointment->save();

        return $appointment;
    }

    public function announce(Appointment $appointment): void
    {
        $this->broadcast($appointment->loadMissing('patient'));
    }

    /**
     * @return array{appointment: Appointment, encounter: Encounter}
     */
    public function startEmergencyConsultation(User $doctor, Patient $patient): array
    {
        $this->ensureActiveDoctor($doctor);

        $result = DB::transaction(function () use ($doctor, $patient): array {
            $existing = Appointment::query()
                ->today()
                ->where('patient_id', $patient->patient_id)
                ->where('doctor_name', $doctor->full_name)
                ->where('is_emergency', true)
                ->whereIn('status', [Appointment::STATUS_WAITING, Appointment::STATUS_IN_PROGRESS])
                ->first();

            if ($existing instanceof Appointment) {
                $encounter = $existing->encounter;

                if ($encounter === null) {
                    $encounter = Encounter::create([
                        'appointment_id' => $existing->appointment_id,
                        'patient_id' => $patient->patient_id,
                        'doctor_id' => $doctor->user_id,
                    ]);
                }

                return [
                    'appointment' => $existing,
                    'encounter' => $encounter,
                    'created' => false,
                ];
            }

            $appointment = Appointment::create([
                'patient_id' => $patient->patient_id,
                'queue_number' => $this->nextEmergencyNumber(),
                'polyclinic_name' => 'IGD',
                'doctor_name' => $doctor->full_name,
                'status' => Appointment::STATUS_IN_PROGRESS,
                'call_count' => 1,
                'is_emergency' => true,
                'called_at' => now(),
                'visit_date' => today(),
            ]);

            $encounter = Encounter::create([
                'appointment_id' => $appointment->appointment_id,
                'patient_id' => $patient->patient_id,
                'doctor_id' => $doctor->user_id,
            ]);

            return [
                'appointment' => $appointment,
                'encounter' => $encounter,
                'created' => true,
            ];
        });

        if ($result['created']) {
            $this->broadcast($result['appointment']);
        }

        return [
            'appointment' => $result['appointment'],
            'encounter' => $result['encounter'],
        ];
    }

    public function assertOwnedTodayAppointment(User $doctor, Appointment $appointment): void
    {
        $this->ensureActiveDoctor($doctor);

        if ($appointment->doctor_name !== $doctor->full_name) {
            throw new DomainException('Antrean ini bukan milik dokter yang sedang masuk.');
        }

        if (! $appointment->visit_date?->isToday()) {
            throw new DomainException('Hanya antrean hari ini yang dapat diproses.');
        }
    }

    private function ensureActiveDoctor(User $doctor): void
    {
        if (! $doctor->isDokter() || ! $doctor->is_active) {
            throw new DomainException('Akun dokter tidak aktif.');
        }
    }

    private function nextEmergencyNumber(): string
    {
        $sequence = Appointment::query()->today()->where('is_emergency', true)->count() + 1;

        do {
            $candidate = 'IGD-'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Appointment::query()
            ->today()
            ->where('queue_number', $candidate)
            ->exists());

        return $candidate;
    }

    /**
     * Siarkan perubahan antrean secara realtime. Kegagalan server WebSocket
     * hanya dilaporkan ke log agar alur antrean yang sudah tersimpan tidak gagal.
     */
    private function broadcast(Appointment $appointment): void
    {
        try {
            QueueStatusUpdated::dispatch($appointment->loadMissing('patient'));
        } catch (BroadcastException $exception) {
            report($exception);
        }
    }
}
