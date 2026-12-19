<?php

namespace App\Models;

use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

/**
 * Antrean harian yang menghubungkan pasien dengan poliklinik dan dokter.
 */
#[Fillable([
    'patient_id',
    'queue_number',
    'polyclinic_name',
    'doctor_name',
    'status',
    'call_count',
    'is_emergency',
    'called_at',
    'visit_date',
])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    public const STATUS_WAITING = 'WAITING';

    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_SKIPPED = 'SKIPPED';

    public const STATUS_CANCELLED = 'CANCELLED';

    protected $primaryKey = 'appointment_id';

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }

    public function encounter(): HasOne
    {
        return $this->hasOne(Encounter::class, 'appointment_id', 'appointment_id');
    }

    public function medicalRecord(): HasOneThrough
    {
        return $this->hasOneThrough(
            MedicalRecord::class,
            Encounter::class,
            'appointment_id',
            'encounter_id',
            'appointment_id',
            'encounter_id',
        );
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('visit_date', today());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_WAITING, self::STATUS_IN_PROGRESS]);
    }

    public function scopeForDoctor(Builder $query, User|string $doctor): Builder
    {
        $doctorName = $doctor instanceof User ? $doctor->full_name : $doctor;

        return $query->where('doctor_name', $doctorName);
    }

    public function scopeOrderedForQueue(Builder $query): Builder
    {
        return $query->orderByRaw(
            "CASE status WHEN 'IN_PROGRESS' THEN 0 WHEN 'WAITING' THEN 1 WHEN 'COMPLETED' THEN 2 WHEN 'SKIPPED' THEN 3 ELSE 4 END",
        )->orderBy('queue_number');
    }

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'called_at' => 'datetime',
            'is_emergency' => 'boolean',
            'call_count' => 'integer',
        ];
    }
}
