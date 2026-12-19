<?php

namespace Database\Factories;

use App\Models\Encounter;
use App\Models\MedicalRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalRecord>
 */
class MedicalRecordFactory extends Factory
{
    public function definition(): array
    {
        $icd10 = config('icd10', []);
        $icd9 = config('icd9', []);
        $diagnosisCode = fake()->randomElement(array_keys($icd10));
        $procedureCode = fake()->randomElement(array_keys($icd9));

        return [
            'encounter_id' => Encounter::factory(),
            'patient_id' => fn (array $attributes): int => Encounter::query()
                ->findOrFail($attributes['encounter_id'])
                ->patient_id,
            'doctor_id' => fn (array $attributes): int => (int) Encounter::query()
                ->findOrFail($attributes['encounter_id'])
                ->doctor_id,
            'subjective_notes' => fake()->randomElement([
                'Pasien mengeluh demam tiga hari, batuk berdahak, dan nyeri tenggorokan.',
                'Pasien kontrol rutin hipertensi, mengaku kadang lupa minum obat.',
                'Nyeri ulu hati sejak dua hari, memberat setelah makan makanan pedas.',
            ]),
            'objective_notes' => fake()->randomElement([
                'KU sedang, compos mentis. Faring hiperemis, tonsil T1-T1 tanpa eksudat.',
                'KU baik, TD 150/90 mmHg, tidak ada edema tungkai.',
                'Nyeri tekan epigastrium, bising usus normal.',
            ]),
            'icd10_code' => $diagnosisCode,
            'icd10_description' => $icd10[$diagnosisCode],
            'icd9_code' => $procedureCode,
            'icd9_description' => $icd9[$procedureCode],
            'supporting_exam_notes' => 'Pemeriksaan penunjang dasar dalam batas normal.',
            'consent_given' => true,
            'consent_notes' => 'Pasien menyetujui pemeriksaan dan tindakan setelah mendapat penjelasan.',
            'referral_type' => MedicalRecord::REFERRAL_NONE,
            'referral_target' => null,
            'plan_notes' => 'Terapi simtomatik, edukasi, dan kontrol sesuai perbaikan klinis.',
            'doctor_signature' => 'Dokter Pemeriksa',
        ];
    }
}
