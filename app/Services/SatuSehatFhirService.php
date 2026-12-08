<?php

namespace App\Services;

use App\Models\MedicalRecord;
use Illuminate\Support\Str;

/**
 * Memetakan satu kunjungan ke Bundle FHIR berisi Patient, Encounter, Condition,
 * MedicationRequest, dan Composition sesuai profil interoperabilitas SatuSehat.
 */
class SatuSehatFhirService
{
    public function bundle(MedicalRecord $record): array
    {
        $record->loadMissing(['patient', 'encounter.appointment', 'prescriptions']);

        $patient = $record->patient;
        $appointment = $record->encounter->appointment;
        $patientRef = 'urn:uuid:'.Str::uuid();
        $encounterRef = 'urn:uuid:'.Str::uuid();
        $conditionRef = 'urn:uuid:'.Str::uuid();
        $compositionRef = 'urn:uuid:'.Str::uuid();
        $hospital = config('clinic.hospital.name');
        $generatedAt = now()->toIso8601String();

        $entries = [
            $this->entry($patientRef, [
                'resourceType' => 'Patient',
                'id' => Str::uuid()->toString(),
                'identifier' => [[
                    'system' => 'https://fhir.kemkes.go.id/id/nik',
                    'value' => $patient->nik,
                ]],
                'active' => true,
                'name' => [[
                    'use' => 'official',
                    'text' => $patient->full_name,
                ]],
                'birthDate' => $patient->birth_date?->toDateString(),
                'telecom' => $patient->phone_number === null ? [] : [[
                    'system' => 'phone',
                    'value' => $patient->phone_number,
                    'use' => 'mobile',
                ]],
            ]),
            $this->entry($encounterRef, [
                'resourceType' => 'Encounter',
                'id' => Str::uuid()->toString(),
                'identifier' => [[
                    'system' => 'urn:rme-nusantara:nomor-antrean',
                    'value' => $appointment->queue_number,
                ]],
                'status' => 'finished',
                'class' => [
                    'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                    'code' => 'AMB',
                    'display' => 'ambulatory',
                ],
                'subject' => ['reference' => $patientRef],
                'participant' => [[
                    'individual' => ['display' => $appointment->doctor_name],
                ]],
                'period' => ['start' => $appointment->visit_date?->toDateString()],
                'serviceProvider' => ['display' => $hospital],
            ]),
            $this->entry($conditionRef, [
                'resourceType' => 'Condition',
                'id' => Str::uuid()->toString(),
                'clinicalStatus' => [
                    'coding' => [[
                        'system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                        'code' => 'active',
                    ]],
                ],
                'verificationStatus' => [
                    'coding' => [[
                        'system' => 'http://terminology.hl7.org/CodeSystem/condition-ver-status',
                        'code' => 'confirmed',
                    ]],
                ],
                'category' => [[
                    'coding' => [[
                        'system' => 'http://terminology.hl7.org/CodeSystem/condition-category',
                        'code' => 'encounter-diagnosis',
                        'display' => 'Encounter Diagnosis',
                    ]],
                ]],
                'code' => [
                    'coding' => [[
                        'system' => 'http://hl7.org/fhir/sid/icd-10',
                        'code' => $record->icd10_code,
                        'display' => $record->icd10_description,
                    ]],
                    'text' => $record->icd10_description,
                ],
                'subject' => ['reference' => $patientRef],
                'encounter' => ['reference' => $encounterRef],
                'recordedDate' => $record->created_at?->toIso8601String(),
            ]),
        ];

        $medicationRefs = [];

        foreach ($record->prescriptions as $prescription) {
            $medicationRef = 'urn:uuid:'.Str::uuid();
            $medicationRefs[] = $medicationRef;

            $entries[] = $this->entry($medicationRef, [
                'resourceType' => 'MedicationRequest',
                'id' => Str::uuid()->toString(),
                'status' => 'active',
                'intent' => 'order',
                'medicationCodeableConcept' => [
                    'coding' => [[
                        'system' => 'http://sys-ids.kemkes.go.id/kfa',
                        'code' => $prescription->medication_kfa_code,
                        'display' => $prescription->medication_name,
                    ]],
                    'text' => $prescription->medication_name,
                ],
                'subject' => ['reference' => $patientRef],
                'encounter' => ['reference' => $encounterRef],
                'authoredOn' => $record->created_at?->toIso8601String(),
                'requester' => ['display' => $appointment->doctor_name],
                'dosageInstruction' => [[
                    'text' => trim($prescription->dosage.'; '.$prescription->instruction_schedule),
                ]],
            ]);
        }

        $compositionEntry = $this->entry($compositionRef, [
            'resourceType' => 'Composition',
            'id' => Str::uuid()->toString(),
            'status' => 'final',
            'type' => [
                'coding' => [[
                    'system' => 'http://loinc.org',
                    'code' => '34133-9',
                    'display' => 'Summarization of episode note',
                ]],
                'text' => 'Resume medis elektronik',
            ],
            'subject' => ['reference' => $patientRef],
            'date' => $generatedAt,
            'author' => [['display' => $appointment->doctor_name]],
            'title' => 'Resume Medis - '.$patient->full_name,
            'custodian' => ['display' => $hospital],
            'section' => [
                [
                    'title' => 'Diagnosis ICD-10',
                    'code' => ['text' => 'Diagnosis'],
                    'entry' => [['reference' => $conditionRef]],
                    'text' => $this->narrative(
                        "{$record->icd10_code} - {$record->icd10_description}",
                    ),
                ],
                [
                    'title' => 'Tindakan ICD-9',
                    'code' => ['text' => 'Tindakan'],
                    'text' => $this->narrative(
                        trim(($record->icd9_code ?? '-').' - '.($record->icd9_description ?? '-')),
                    ),
                ],
                [
                    'title' => 'Obat KFA',
                    'code' => ['text' => 'MedicationRequest'],
                    'entry' => array_map(fn (string $reference): array => [
                        'reference' => $reference,
                    ], $medicationRefs),
                    'text' => $this->narrative($record->prescriptions->map(
                        fn ($prescription): string => trim(
                            $prescription->medication_name.' '.$prescription->dosage.'; '.$prescription->instruction_schedule,
                        ),
                    )->implode("\n") ?: 'Tidak ada resep pada kunjungan ini.'),
                ],
                [
                    'title' => 'Catatan SOAP',
                    'code' => ['text' => 'Clinical note'],
                    'text' => $this->narrative(
                        "S: {$record->subjective_notes}\nO: {$record->objective_notes}\nA: {$record->icd10_description}\nP: {$record->plan_notes}",
                    ),
                ],
                [
                    'title' => 'Pemeriksaan Penunjang dan Persetujuan',
                    'code' => ['text' => 'Supporting information'],
                    'text' => $this->narrative(
                        "Penunjang: {$record->supporting_exam_notes}\nPersetujuan: ".($record->consent_given ? 'Diberikan' : 'Tidak diberikan').'. '.$record->consent_notes,
                    ),
                ],
            ],
        ]);

        return [
            'resourceType' => 'Bundle',
            'id' => Str::uuid()->toString(),
            'type' => 'document',
            'timestamp' => $generatedAt,
            'entry' => [$compositionEntry, ...$entries],
        ];
    }

    private function entry(string $fullUrl, array $resource): array
    {
        return [
            'fullUrl' => $fullUrl,
            'resource' => $resource,
        ];
    }

    private function narrative(string $text): array
    {
        $escaped = nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));

        return [
            'status' => 'generated',
            'div' => '<div xmlns="http://www.w3.org/1999/xhtml">'.$escaped.'</div>',
        ];
    }
}
