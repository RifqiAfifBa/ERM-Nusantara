<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Encounter>
 */
class EncounterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => fn (array $attributes): int => Appointment::query()
                ->findOrFail($attributes['appointment_id'])
                ->patient_id,
            'doctor_id' => User::factory()->doctor(),
            'systolic_bp' => fake()->numberBetween(100, 170),
            'diastolic_bp' => fake()->numberBetween(60, 100),
            'temperature' => fake()->randomFloat(1, 36.0, 38.4),
            'pulse_rate' => fake()->numberBetween(60, 110),
            'respiratory_rate' => fake()->numberBetween(14, 24),
        ];
    }
}
