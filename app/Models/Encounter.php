<?php

namespace App\Models;

use Database\Factories\EncounterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tanda vital dan episode pemeriksaan untuk satu appointment.
 */
#[Fillable([
    'appointment_id',
    'patient_id',
    'systolic_bp',
    'diastolic_bp',
    'temperature',
    'pulse_rate',
    'respiratory_rate',
])]
class Encounter extends Model
{
    /** @use HasFactory<EncounterFactory> */
    use HasFactory;

    protected $primaryKey = 'encounter_id';

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'appointment_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class, 'encounter_id', 'encounter_id');
    }

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
        ];
    }
}
