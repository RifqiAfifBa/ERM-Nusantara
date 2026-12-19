<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Mencocokkan obat KFA dengan catatan alergi pasien menggunakan kelompok sinonim.
 */
class AllergyAlertService
{
    /**
     * @param  array<int, string>  $medicationCodes
     * @return array<int, array{medication_code: string, medication_name: string, matched_terms: array<int, string>, allergy_notes: string}>
     */
    public function warnings(?string $allergyNotes, array $medicationCodes): array
    {
        $notes = Str::lower(trim((string) $allergyNotes));

        if ($notes === '' || $medicationCodes === []) {
            return [];
        }

        $medications = collect(config('kfa.medications', []))->keyBy('code');
        $groups = config('kfa.allergy_groups', []);
        $warnings = [];

        foreach (array_unique($medicationCodes) as $code) {
            $medication = $medications->get($code);

            if (! is_array($medication)) {
                continue;
            }

            $medicationName = (string) $medication['name'];
            $nameLower = Str::lower($medicationName);
            $terms = [];

            foreach ($groups as $groupName => $synonyms) {
                if (Str::contains($nameLower, Str::lower((string) $groupName))) {
                    $terms = array_merge($terms, [$groupName], $synonyms);
                }
            }

            $terms = array_values(array_unique(array_map(
                fn ($term): string => Str::lower(trim((string) $term)),
                $terms,
            )));

            $matched = array_values(array_filter(
                $terms,
                fn (string $term): bool => $term !== '' && Str::contains($notes, $term),
            ));

            if ($matched !== []) {
                $warnings[] = [
                    'medication_code' => $code,
                    'medication_name' => $medicationName,
                    'matched_terms' => $matched,
                    'allergy_notes' => (string) $allergyNotes,
                ];
            }
        }

        return $warnings;
    }
}
