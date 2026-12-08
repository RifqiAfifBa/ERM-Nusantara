<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nik' => fake()->unique()->numerify('3273###########'),
            'full_name' => fake()->name(),
            'birth_date' => fake()->dateTimeBetween('-78 years', '-6 years')->format('Y-m-d'),
            'phone_number' => '08'.fake()->numerify('##########'),
            'allergy_notes' => fake()->randomElement([
                null,
                null,
                'Alergi penisilin, riwayat ruam obat.',
                'Alergi makanan laut (udang).',
                'Alergi NSAID, gunakan parasetamol.',
            ]),
        ];
    }
}
