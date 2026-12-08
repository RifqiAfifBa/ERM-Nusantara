<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        $polyclinics = config('clinic.polyclinics', []);
        $polyclinic = fake()->randomElement($polyclinics);
        $letter = $polyclinic['letter'] ?? 'A';

        return [
            'patient_id' => Patient::factory(),
            'queue_number' => $letter.'-'.str_pad(
                (string) fake()->unique()->numberBetween(1, 99),
                2,
                '0',
                STR_PAD_LEFT,
            ),
            'polyclinic_name' => $polyclinic['name'] ?? 'Poli Umum',
            'doctor_name' => fake()->randomElement($polyclinic['doctors'] ?? ['dr. Fajar Ramadhan']),
            'status' => Appointment::STATUS_WAITING,
            'visit_date' => today()->toDateString(),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => Appointment::STATUS_COMPLETED,
        ]);
    }
}
