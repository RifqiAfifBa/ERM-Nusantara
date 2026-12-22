<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Satu model pengguna melayani tiga peran: ADMIN, DOKTER, dan PASIEN.
 * Kolom password_hash dipakai oleh guard web melalui override getAuthPassword().
 */
#[Fillable([
    'nik',
    'username',
    'password_hash',
    'full_name',
    'role',
    'sip_number',
    'str_number',
    'is_password_set',
    'is_active',
])]
#[Hidden(['password_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $primaryKey = 'user_id';

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_DOKTER = 'DOKTER';

    public const ROLE_PASIEN = 'PASIEN';

    protected $rememberTokenName = '';

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class, 'nik', 'nik');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id', 'user_id');
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class, 'doctor_id', 'user_id');
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'doctor_id', 'user_id');
    }

    public function medicalCertificates(): HasMany
    {
        return $this->hasMany(MedicalCertificate::class, 'doctor_id', 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDokter(): bool
    {
        return $this->role === self::ROLE_DOKTER;
    }

    public function isPasien(): bool
    {
        return $this->role === self::ROLE_PASIEN;
    }

    public function homeRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_DOKTER => 'dokter.dashboard',
            default => 'pasien.dashboard',
        };
    }

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'is_password_set' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
