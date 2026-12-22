<?php

namespace App\Models;

use Database\Factories\MedicalCertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Surat keterangan medis dan surat sakit elektronik yang diterbitkan dokter
 * dari sebuah rekam medis dan dapat diunduh pasien dalam format PDF.
 */
#[Fillable([
    'record_id',
    'patient_id',
    'doctor_id',
    'certificate_number',
    'type',
    'start_date',
    'end_date',
    'rest_days',
    'purpose',
    'notes',
    'doctor_signature',
    'issued_at',
])]
class MedicalCertificate extends Model
{
    /** @use HasFactory<MedicalCertificateFactory> */
    use HasFactory;

    public const TYPE_SICK_LEAVE = 'SICK_LEAVE';

    public const TYPE_HEALTH = 'HEALTH';

    public const TYPE_MEDICAL = 'MEDICAL';

    protected $primaryKey = 'certificate_id';

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class, 'record_id', 'record_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id', 'user_id');
    }

    public function typeLabel(): string
    {
        return self::labelFor($this->type);
    }

    public static function labelFor(string $type): string
    {
        return match ($type) {
            self::TYPE_SICK_LEAVE => 'Surat Keterangan Sakit',
            self::TYPE_HEALTH => 'Surat Keterangan Sehat',
            default => 'Surat Keterangan Medis',
        };
    }

    public static function prefixFor(string $type): string
    {
        return match ($type) {
            self::TYPE_SICK_LEAVE => 'SKS',
            self::TYPE_HEALTH => 'SKSH',
            default => 'SKM',
        };
    }

    public static function generateNumber(string $type): string
    {
        $prefix = self::prefixFor($type);
        $period = now()->format('Y/m');
        $sequence = static::query()
            ->where('type', $type)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count() + 1;

        do {
            $candidate = sprintf('%s/%s/%04d', $prefix, $period, $sequence);
            $sequence++;
        } while (static::query()->where('certificate_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function typeOptions(): array
    {
        return [
            ['value' => self::TYPE_SICK_LEAVE, 'label' => 'Surat Keterangan Sakit'],
            ['value' => self::TYPE_HEALTH, 'label' => 'Surat Keterangan Sehat'],
            ['value' => self::TYPE_MEDICAL, 'label' => 'Surat Keterangan Medis'],
        ];
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'rest_days' => 'integer',
            'notes' => 'encrypted',
            'issued_at' => 'datetime',
        ];
    }
}
