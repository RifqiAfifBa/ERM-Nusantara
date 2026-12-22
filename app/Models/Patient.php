<?php

namespace App\Models;

use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Identitas pasien. NIK menjadi penghubung ke akun PASIEN dan data kunjungan.
 */
#[Fillable(['nik', 'no_rm', 'full_name', 'birth_date', 'phone_number', 'allergy_notes'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    protected $primaryKey = 'patient_id';

    protected static function booted(): void
    {
        static::creating(function (Patient $patient): void {
            if (blank($patient->no_rm)) {
                $patient->no_rm = static::generateNoRm();
            }
        });
    }

    public static function generateNoRm(): string
    {
        $next = ((int) static::query()->max('patient_id')) + 1;

        do {
            $candidate = sprintf('RM-%s-%06d', now()->format('Y'), $next);
            $next++;
        } while (static::query()->where('no_rm', $candidate)->exists());

        return $candidate;
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_id', 'patient_id');
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class, 'patient_id', 'patient_id');
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'patient_id', 'patient_id');
    }

    public function informedConsents(): HasMany
    {
        return $this->hasMany(InformedConsent::class, 'patient_id', 'patient_id');
    }

    public function medicalCertificates(): HasMany
    {
        return $this->hasMany(MedicalCertificate::class, 'patient_id', 'patient_id');
    }

    public function latestMedicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class, 'patient_id', 'patient_id')
            ->latestOfMany('record_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'nik', 'nik');
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'allergy_notes' => 'encrypted',
        ];
    }
}
