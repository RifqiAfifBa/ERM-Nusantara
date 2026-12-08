<?php

namespace App\Support;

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
