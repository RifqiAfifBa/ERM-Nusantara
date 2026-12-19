<?php

namespace App\Services;

use App\Models\InformedConsent;
use App\Models\MedicalRecord;
use App\Support\ClinicCatalog;
use Illuminate\Support\Str;

/**
 * Memetakan satu kunjungan ke Bundle FHIR R4 berisi Patient, Practitioner,
 * Encounter, Condition, MedicationRequest, ServiceRequest rujukan, Consent,
 * dan Composition sesuai profil interoperabilitas SatuSehat.
 */
class SatuSehatFhirService
{
    public function __construct(private readonly ClinicCatalog $catalog) {}

    public function bundle(MedicalRecord $record): array
    {
        $record->loadMissing([
            'patient',
            'doctor',
            'encounter.appointment',
            'encounter.informedConsents',
            'prescriptions',
        ]);

        $patient = $record->patient;
        $appointment = $record->encounter->appointment;
        $doctorName = $record->doctor?->full_name ?? $appointment->doctor_name;
        $doctorProfile = $this->catalog->doctorProfile($doctorName);
        $patientRef = 'urn:uuid:'.Str::uuid();
        $practitionerRef = 'urn:uuid:'.Str::uuid();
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
            $this->entry($practitionerRef, [
                'resourceType' => 'Practitioner',
                'id' => Str::uuid()->toString(),
                'identifier' => [
                    [
                        'system' => 'urn:rme-nusantara:sip',
                        'value' => $record->doctor?->sip_number ?? $doctorProfile['sip_number'],
                    ],
                    [
                        'system' => 'urn:rme-nusantara:str',
                        'value' => $record->doctor?->str_number ?? $doctorProfile['str_number'],
                    ],
                ],
                'active' => true,
                'name' => [[
                    'use' => 'official',
                    'text' => $doctorName,
                ]],
                'qualification' => [[
                    'code' => [
                        'text' => $doctorProfile['specialization'],
                    ],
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
                    'code' => $appointment->is_emergency ? 'EMER' : 'AMB',
                    'display' => $appointment->is_emergency ? 'emergency' : 'ambulatory',
                ],
                'subject' => ['reference' => $patientRef],
                'participant' => [[
                    'individual' => [
                        'reference' => $practitionerRef,
                        'display' => $doctorName,
                    ],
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
                'requester' => [
                    'reference' => $practitionerRef,
                    'display' => $doctorName,
                ],
                'dosageInstruction' => [[
                    'text' => trim($prescription->dosage.'; '.$prescription->instruction_schedule),
                ]],
            ]);
        }

        $referralRef = null;

        if ($record->referral_type !== MedicalRecord::REFERRAL_NONE && filled($record->referral_target)) {
            $referralRef = 'urn:uuid:'.Str::uuid();
            $entries[] = $this->entry($referralRef, [
                'resourceType' => 'ServiceRequest',
                'id' => Str::uuid()->toString(),
                'status' => 'active',
                'intent' => 'order',
                'category' => [[
                    'coding' => [[
                        'system' => 'http://snomed.info/sct',
                        'code' => '3457005',
                        'display' => 'Patient referral',
                    ]],
                ]],
                'priority' => $appointment->is_emergency ? 'urgent' : 'routine',
                'code' => [
                    'coding' => [[
                        'system' => 'urn:rme-nusantara:referral-type',
                        'code' => $record->referral_type,
                        'display' => $record->referral_type === MedicalRecord::REFERRAL_INTERN
                            ? 'Rujukan internal'
                            : 'Rujukan eksternal',
                    ]],
                    'text' => $record->referral_target,
                ],
                'subject' => ['reference' => $patientRef],
                'encounter' => ['reference' => $encounterRef],
                'occurrenceDateTime' => $record->created_at?->toIso8601String(),
                'requester' => [
                    'reference' => $practitionerRef,
                    'display' => $doctorName,
                ],
                'reasonCode' => [[
                    'coding' => [[
                        'system' => 'http://hl7.org/fhir/sid/icd-10',
                        'code' => $record->icd10_code,
                        'display' => $record->icd10_description,
                    ]],
                ]],
                'note' => [['text' => $record->referral_target]],
            ]);
        }

        $consentRefs = [];

        foreach ($record->encounter->informedConsents as $consent) {
            $consentRef = 'urn:uuid:'.Str::uuid();
            $consentRefs[] = $consentRef;
            $entries[] = $this->entry($consentRef, $this->consentResource(
                $consent,
                $patientRef,
                $record,
            ));
        }

        $sections = [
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
                'entry' => array_map(fn (string $reference): array => [
                    'reference' => $reference,
                ], $consentRefs),
                'text' => $this->narrative(
                    "Penunjang: {$record->supporting_exam_notes}\nPersetujuan: ".($record->consent_given ? 'Diberikan' : 'Tidak diberikan').'. '.$record->consent_notes,
                ),
            ],
        ];

        if ($referralRef !== null) {
            $sections[] = [
                'title' => 'Rujukan',
                'code' => ['text' => 'ServiceRequest'],
                'entry' => [['reference' => $referralRef]],
                'text' => $this->narrative(
                    ($record->referral_type === MedicalRecord::REFERRAL_INTERN ? 'Internal' : 'Eksternal')
                    .' - '.$record->referral_target,
                ),
            ];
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
            'author' => [[
                'reference' => $practitionerRef,
                'display' => $doctorName,
            ]],
            'title' => 'Resume Medis - '.$patient->full_name,
            'custodian' => ['display' => $hospital],
            'section' => $sections,
        ]);

        return [
            'resourceType' => 'Bundle',
            'id' => Str::uuid()->toString(),
            'type' => 'document',
            'timestamp' => $generatedAt,
            'entry' => [$compositionEntry, ...$entries],
        ];
    }

    private function consentResource(InformedConsent $consent, string $patientRef, MedicalRecord $record): array
    {
        $resource = [
            'resourceType' => 'Consent',
            'id' => Str::uuid()->toString(),
            'status' => 'active',
            'scope' => [
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/consentscope',
                    'code' => 'patient-privacy',
                    'display' => 'Privacy Consent',
                ]],
            ],
            'category' => [[
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                    'code' => 'IDSCL',
                    'display' => 'information disclosure',
                ]],
            ]],
            'patient' => ['reference' => $patientRef],
            'dateTime' => $consent->created_at?->toIso8601String() ?? $record->created_at?->toIso8601String(),
            'performer' => [[
                'display' => $record->doctor?->full_name ?? $record->encounter?->appointment?->doctor_name,
            ]],
            'provision' => [
                'type' => $consent->is_agreed ? 'permit' : 'deny',
                'period' => [
                    'start' => $consent->created_at?->toIso8601String(),
                ],
                'code' => [[
                    'coding' => [[
                        'system' => 'http://hl7.org/fhir/sid/icd-9-cm',
                        'code' => $consent->procedure_icd9_code,
                        'display' => $consent->procedure_name,
                    ]],
                ]],
                'class' => [[
                    'text' => $consent->procedure_name,
                ]],
            ],
        ];

        if (filled($consent->patient_signature_data)) {
            $resource['sourceAttachment'] = [
                'contentType' => 'image/png',
                'title' => 'Tanda tangan elektronik persetujuan pasien',
                'creation' => $consent->created_at?->toIso8601String(),
            ];
        }

        return $resource;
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
