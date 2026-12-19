<?php

namespace App\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Membaca katalog poliklinik dan dokter dari config agar tidak ada tabel master tambahan.
 */
class ClinicCatalog
{
    /**
     * @return array<string, string>
     */
    public function hospital(): array
    {
        return config('clinic.hospital', []);
    }

    /**
     * @return array<int, array{code: string, letter: string, name: string, description: string, doctors: array<int, string>}>
     */
    public function polyclinics(): array
    {
        return config('clinic.polyclinics', []);
    }

    /**
     * @return array<int, string>
     */
    public function polyclinicNames(): array
    {
        return array_column($this->polyclinics(), 'name');
    }

    /**
     * @return array{code: string, letter: string, name: string, description: string, doctors: array<int, string>}|null
     */
    public function findByName(string $name): ?array
    {
        foreach ($this->polyclinics() as $polyclinic) {
            if (strcasecmp($polyclinic['name'], $name) === 0) {
                return $polyclinic;
            }
        }

        return null;
    }

    public function letterFor(string $polyclinicName): string
    {
        $polyclinic = $this->findByName($polyclinicName);

        if ($polyclinic === null) {
            throw new InvalidArgumentException("Poliklinik [{$polyclinicName}] tidak dikenal.");
        }

        return $polyclinic['letter'];
    }

    /**
     * @return array<int, string>
     */
    public function doctorsFor(string $polyclinicName): array
    {
        return $this->findByName($polyclinicName)['doctors'] ?? [];
    }

    public function doctorBelongsTo(string $polyclinicName, string $doctorName): bool
    {
        return in_array($doctorName, $this->doctorsFor($polyclinicName), true);
    }

    /**
     * @return array{name: string, username: string, specialization: string, sip_number: string, str_number: string, polyclinic: string}
     */
    public function doctorProfile(string $doctorName): array
    {
        $profiles = config('clinic.doctor_profiles', []);
        $configured = is_array($profiles) && is_array($profiles[$doctorName] ?? null)
            ? $profiles[$doctorName]
            : [];
        $polyclinic = $this->polyclinicForDoctor($doctorName);

        return [
            'name' => $doctorName,
            'username' => (string) ($configured['username'] ?? $this->defaultDoctorUsername($doctorName)),
            'specialization' => (string) ($configured['specialization'] ?? ($polyclinic['name'] ?? 'Dokter Poliklinik')),
            'sip_number' => (string) ($configured['sip_number'] ?? 'SIP.3171/2026/'.str_pad((string) (crc32($doctorName) % 9999), 4, '0', STR_PAD_LEFT)),
            'str_number' => (string) ($configured['str_number'] ?? 'STR.3171.2026.'.str_pad((string) (crc32($doctorName) % 9999), 4, '0', STR_PAD_LEFT)),
            'polyclinic' => $polyclinic['name'] ?? '',
        ];
    }

    /**
     * @return array{code: string, letter: string, name: string, description: string, doctors: array<int, string>}|null
     */
    public function polyclinicForDoctor(string $doctorName): ?array
    {
        foreach ($this->polyclinics() as $polyclinic) {
            if (in_array($doctorName, $polyclinic['doctors'] ?? [], true)) {
                return $polyclinic;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function polyclinicNamesForDoctor(string $doctorName): array
    {
        $names = [];

        foreach ($this->polyclinics() as $polyclinic) {
            if (in_array($doctorName, $polyclinic['doctors'] ?? [], true)) {
                $names[] = $polyclinic['name'];
            }
        }

        return $names;
    }

    /**
     * @return array<int, array{name: string, description: string, doctors: array<int, string>}>
     */
    public function internalReferralOptions(): array
    {
        return array_map(fn (array $polyclinic): array => [
            'name' => $polyclinic['name'],
            'description' => $polyclinic['description'],
            'doctors' => $polyclinic['doctors'],
        ], $this->polyclinics());
    }

    /**
     * @return array{polyclinic_name: string, doctor_name: string}|null
     */
    public function resolveInternalReferral(string $target): ?array
    {
        $polyclinic = $this->findByName($target);

        if ($polyclinic !== null && ($polyclinic['doctors'][0] ?? null) !== null) {
            return [
                'polyclinic_name' => $polyclinic['name'],
                'doctor_name' => $polyclinic['doctors'][0],
            ];
        }

        $targetPolyclinic = $this->polyclinicForDoctor($target);

        if ($targetPolyclinic !== null) {
            return [
                'polyclinic_name' => $targetPolyclinic['name'],
                'doctor_name' => $target,
            ];
        }

        return null;
    }

    public function nameForDoctor(string $doctorName): ?string
    {
        foreach ($this->doctorsForActiveCatalog() as $doctor) {
            if ($doctor['name'] === $doctorName) {
                return $doctor['name'];
            }
        }

        return null;
    }

    /**
     * @return array<int, array{name: string, username: string, specialization: string, sip_number: string, str_number: string, polyclinic: string}>
     */
    public function doctors(): array
    {
        $doctors = [];

        foreach ($this->polyclinics() as $polyclinic) {
            foreach ($polyclinic['doctors'] ?? [] as $doctorName) {
                $profile = $this->doctorProfile($doctorName);
                $profile['polyclinic'] = $polyclinic['name'];
                $doctors[] = $profile;
            }
        }

        return $doctors;
    }

    /**
     * @return array<int, string>
     */
    public function riskyProcedureCodes(): array
    {
        return array_values(config('clinic.informed_consent.risky_icd9', []));
    }

    /**
     * @return array<int, string>
     */
    private function doctorsForActiveCatalog(): array
    {
        return array_map(fn (array $doctor): string => $doctor['name'], $this->doctors());
    }

    private function defaultDoctorUsername(string $doctorName): string
    {
        $slug = Str::of($doctorName)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '.')
            ->trim('.')
            ->toString();

        return $slug === '' ? 'dokter' : $slug;
    }

    /**
     * @return array<int, array{letter: string, name: string, description: string, doctors: array<int, string>}>
     */
    public function frontendOptions(): array
    {
        return array_map(fn (array $polyclinic): array => [
            'letter' => $polyclinic['letter'],
            'name' => $polyclinic['name'],
            'description' => $polyclinic['description'],
            'doctors' => $polyclinic['doctors'],
        ], $this->polyclinics());
    }
}
