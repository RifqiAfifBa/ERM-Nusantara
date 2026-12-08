<?php

namespace Database\Factories;

use App\Models\MedicalRecord;
use App\Models\Prescription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prescription>
 */
class PrescriptionFactory extends Factory
{
    public function definition(): array
    {
        $medications = config('kfa.medications', []);
        $medication = fake()->randomElement($medications);

        return [
            'record_id' => MedicalRecord::factory(),
            'medication_kfa_code' => $medication['code'],
            'medication_name' => $medication['name'],
            'dosage' => $medication['default_dosage'],
            'instruction_schedule' => $medication['default_instruction'],
        ];
    }
}
