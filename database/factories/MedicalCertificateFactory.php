<?php

namespace Database\Factories;

use App\Models\MedicalCertificate;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalCertificate>
 */
class MedicalCertificateFactory extends Factory
{
    public function definition(): array
    {
        $start = today();
        $days = fake()->numberBetween(1, 5);
        $end = $start->copy()->addDays($days - 1);

        return [
            'record_id' => MedicalRecord::factory(),
            'patient_id' => Patient::factory(),
            'doctor_id' => User::factory()->doctor(),
            'certificate_number' => 'SKS/'.now()->format('Y/m').'/'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'type' => MedicalCertificate::TYPE_SICK_LEAVE,
            'start_date' => $start,
            'end_date' => $end,
            'rest_days' => $days,
            'purpose' => 'Keperluan izin tidak masuk kerja/sekolah.',
            'notes' => 'Pasien memerlukan istirahat cukup selama masa pemulihan.',
            'doctor_signature' => 'dr. Fajar Ramadhan',
            'issued_at' => now(),
        ];
    }

    public function health(): static
    {
        return $this->state(fn (): array => [
            'certificate_number' => 'SKSH/'.now()->format('Y/m').'/'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'type' => MedicalCertificate::TYPE_HEALTH,
            'start_date' => null,
            'end_date' => null,
            'rest_days' => null,
            'purpose' => 'Persyaratan administrasi melamar pekerjaan.',
            'notes' => 'Pada pemeriksaan fisik saat ini pasien dalam keadaan sehat.',
        ]);
    }

    public function medical(): static
    {
        return $this->state(fn (): array => [
            'certificate_number' => 'SKM/'.now()->format('Y/m').'/'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'type' => MedicalCertificate::TYPE_MEDICAL,
            'start_date' => null,
            'end_date' => null,
            'rest_days' => null,
            'purpose' => 'Keterangan telah menjalani pemeriksaan medis rawat jalan.',
            'notes' => 'Pasien telah diperiksa dan mendapatkan terapi sesuai indikasi klinis.',
        ]);
    }
}
