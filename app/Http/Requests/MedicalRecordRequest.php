<?php

namespace App\Http\Requests;

use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Support\ClinicCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi lengkap 10 bidang data medis wajib Permenkes 24/2022, rujukan,
 * serta persetujuan tindakan digital untuk prosedur berisiko.
 */
class MedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDokter() === true;
    }

    protected function prepareForValidation(): void
    {
        $referralType = Str::upper(trim((string) ($this->input('referral_type') ?: MedicalRecord::REFERRAL_NONE)));
        $referralTarget = trim((string) $this->input('referral_target'));

        $this->merge([
            'icd10_code' => strtoupper(trim((string) $this->input('icd10_code'))),
            'icd9_code' => strtoupper(trim((string) $this->input('icd9_code'))),
            'referral_type' => $referralType,
            'referral_target' => $referralType === MedicalRecord::REFERRAL_NONE || $referralTarget === ''
                ? null
                : $referralTarget,
            'prescriptions' => collect($this->input('prescriptions', []))
                ->filter(fn ($item): bool => is_array($item)
                    && (filled($item['medication_kfa_code'] ?? null) || filled($item['dosage'] ?? null)))
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'systolic_bp' => ['required', 'integer', 'min:60', 'max:250'],
            'diastolic_bp' => ['required', 'integer', 'min:30', 'max:160', 'lt:systolic_bp'],
            'temperature' => ['required', 'numeric', 'between:30,45'],
            'pulse_rate' => ['required', 'integer', 'min:30', 'max:220'],
            'respiratory_rate' => ['required', 'integer', 'min:8', 'max:60'],

            'subjective_notes' => ['required', 'string', 'min:5', 'max:2000'],
            'objective_notes' => ['required', 'string', 'min:5', 'max:2000'],
            'icd10_code' => ['required', 'string', Rule::in(array_keys(config('icd10', [])))],
            'icd9_code' => ['required', 'string', Rule::in(array_keys(config('icd9', [])))],
            'supporting_exam_notes' => ['required', 'string', 'min:3', 'max:1200'],
            'consent_given' => ['accepted'],
            'consent_notes' => ['required', 'string', 'min:5', 'max:500'],
            'plan_notes' => ['required', 'string', 'min:5', 'max:2000'],

            'referral_type' => [
                'required',
                'string',
                Rule::in([MedicalRecord::REFERRAL_NONE, MedicalRecord::REFERRAL_INTERN, MedicalRecord::REFERRAL_EXTERNAL]),
            ],
            'referral_target' => ['nullable', 'string', 'max:100'],

            'informed_consent_signature' => ['nullable', 'string', 'max:2000000'],
            'informed_consent_agreed' => ['nullable', 'boolean'],

            'prescriptions' => ['nullable', 'array', 'max:10'],
            'prescriptions.*.medication_kfa_code' => [
                'required',
                'string',
                Rule::in(array_column(config('kfa.medications', []), 'code')),
            ],
            'prescriptions.*.dosage' => ['required', 'string', 'min:2', 'max:100'],
            'prescriptions.*.instruction_schedule' => ['required', 'string', 'min:3', 'max:150'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $referralType = (string) $this->input('referral_type');
            $referralTarget = (string) $this->input('referral_target', '');
            $catalog = app(ClinicCatalog::class);

            if ($referralType === MedicalRecord::REFERRAL_INTERN) {
                if ($referralTarget === '') {
                    $validator->errors()->add('referral_target', 'Pilih poli atau dokter tujuan untuk rujukan internal.');
                } elseif ($catalog->resolveInternalReferral($referralTarget) === null) {
                    $validator->errors()->add('referral_target', 'Tujuan rujukan internal tidak dikenali pada katalog poliklinik.');
                }
            }

            if ($referralType === MedicalRecord::REFERRAL_EXTERNAL && Str::length($referralTarget) < 3) {
                $validator->errors()->add(
                    'referral_target',
                    'Tuliskan nama fasilitas atau tujuan rujukan eksternal minimal 3 karakter.',
                );
            }

            $icd9 = (string) $this->input('icd9_code');

            if (! in_array($icd9, $catalog->riskyProcedureCodes(), true)) {
                return;
            }

            $encounter = $this->route('encounter');
            $hasExistingConsent = false;

            if ($encounter instanceof Encounter) {
                $hasExistingConsent = $encounter->informedConsents()
                    ->where('procedure_icd9_code', $icd9)
                    ->where('is_agreed', true)
                    ->exists();
            }

            $signature = trim((string) $this->input('informed_consent_signature', ''));

            if ($signature === '' && ! $hasExistingConsent) {
                $validator->errors()->add(
                    'informed_consent_signature',
                    'Tindakan berisiko memerlukan tanda tangan persetujuan pasien/keluarga.',
                );
            }

            if ($signature !== '' && ! Str::startsWith($signature, 'data:image/png;base64,')) {
                $validator->errors()->add(
                    'informed_consent_signature',
                    'Format tanda tangan persetujuan tidak valid.',
                );
            }

            if (($signature !== '' || ! $hasExistingConsent) && ! $this->boolean('informed_consent_agreed')) {
                $validator->errors()->add(
                    'informed_consent_agreed',
                    'Centang persetujuan tindakan medis setelah menjelaskan risiko dan manfaat.',
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'systolic_bp.required' => 'Tekanan darah sistolik wajib diisi.',
            'diastolic_bp.lt' => 'Tekanan darah diastolik harus lebih rendah dari sistolik.',
            'temperature.between' => 'Suhu tubuh harus berada di antara 30 dan 45 derajat Celsius.',
            'subjective_notes.required' => 'Anamnesis subjektif wajib diisi.',
            'objective_notes.required' => 'Pemeriksaan objektif wajib diisi.',
            'icd10_code.required' => 'Diagnosis ICD-10 wajib dipilih.',
            'icd10_code.in' => 'Kode ICD-10 tidak dikenali oleh katalog.',
            'icd9_code.required' => 'Tindakan ICD-9 wajib dipilih.',
            'icd9_code.in' => 'Kode ICD-9 tidak dikenali oleh katalog.',
            'supporting_exam_notes.required' => 'Catatan pemeriksaan penunjang wajib diisi.',
            'consent_given.accepted' => 'Persetujuan pasien wajib dikonfirmasi.',
            'consent_notes.required' => 'Catatan persetujuan wajib diisi.',
            'plan_notes.required' => 'Rencana terapi wajib diisi.',
            'referral_type.in' => 'Jenis rujukan tidak dikenali.',
            'prescriptions.*.medication_kfa_code.in' => 'Kode obat KFA tidak dikenali.',
            'prescriptions.*.dosage.required' => 'Dosis obat wajib diisi.',
            'prescriptions.*.instruction_schedule.required' => 'Jadwal minum obat wajib diisi.',
        ];
    }
}
