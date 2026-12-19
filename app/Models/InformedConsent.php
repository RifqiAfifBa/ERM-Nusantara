<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persetujuan tindakan medis digital dengan tanda tangan pasien terenkripsi.
 */
#[Fillable([
    'encounter_id',
    'patient_id',
    'procedure_icd9_code',
    'procedure_name',
    'patient_signature_data',
    'is_agreed',
])]
class InformedConsent extends Model
{
    protected $primaryKey = 'consent_id';

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class, 'encounter_id', 'encounter_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }

    protected function casts(): array
    {
        return [
            'patient_signature_data' => 'encrypted',
            'is_agreed' => 'boolean',
        ];
    }
}
