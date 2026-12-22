<?php

namespace App\Models;

use Database\Factories\MedicalRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Rekam medis SOAP. Seluruh narasi klinis dan persetujuan dienkripsi at-rest.
 */
#[Fillable([
    'encounter_id',
    'patient_id',
    'doctor_id',
    'subjective_notes',
    'objective_notes',
    'icd10_code',
    'icd10_description',
    'icd9_code',
    'icd9_description',
    'supporting_exam_notes',
    'consent_given',
    'consent_notes',
    'referral_type',
    'referral_target',
    'plan_notes',
    'doctor_signature',
])]
class MedicalRecord extends Model
{
    /** @use HasFactory<MedicalRecordFactory> */
    use HasFactory;

    public const REFERRAL_NONE = 'NONE';

    public const REFERRAL_INTERN = 'INTERN';

    public const REFERRAL_EXTERNAL = 'EXTERNAL';

    protected $primaryKey = 'record_id';

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class, 'encounter_id', 'encounter_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id', 'user_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'record_id', 'record_id');
    }

    public function informedConsent(): HasOne
    {
        return $this->hasOne(InformedConsent::class, 'encounter_id', 'encounter_id')
            ->latestOfMany('consent_id');
    }

    public function medicalCertificates(): HasMany
    {
        return $this->hasMany(MedicalCertificate::class, 'record_id', 'record_id');
    }

    protected function casts(): array
    {
        return [
            'subjective_notes' => 'encrypted',
            'objective_notes' => 'encrypted',
            'plan_notes' => 'encrypted',
            'supporting_exam_notes' => 'encrypted',
            'consent_notes' => 'encrypted',
            'consent_given' => 'boolean',
        ];
    }
}
