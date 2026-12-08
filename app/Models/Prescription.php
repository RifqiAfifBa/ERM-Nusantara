<?php

namespace App\Models;

use Database\Factories\PrescriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Resep elektronik dengan kode KFA dan jadwal minum obat.
 */
#[Fillable([
    'record_id',
    'medication_kfa_code',
    'medication_name',
    'dosage',
    'instruction_schedule',
])]
class Prescription extends Model
{
    /** @use HasFactory<PrescriptionFactory> */
    use HasFactory;

    protected $primaryKey = 'prescription_id';

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class, 'record_id', 'record_id');
    }

    protected function casts(): array
    {
        return [
            'medication_name' => 'encrypted',
            'dosage' => 'encrypted',
            'instruction_schedule' => 'encrypted',
        ];
    }
}
