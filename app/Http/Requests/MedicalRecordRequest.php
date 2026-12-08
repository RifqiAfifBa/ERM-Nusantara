<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi lengkap 10 bidang data medis wajib Permenkes 24/2022.
 * Deskripsi ICD dan nama obat tidak diterima dari klien; server mengambil dari katalog.
 */
class MedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'icd10_code' => strtoupper(trim((string) $this->input('icd10_code'))),
            'icd9_code' => strtoupper(trim((string) $this->input('icd9_code'))),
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
            'prescriptions.*.medication_kfa_code.in' => 'Kode obat KFA tidak dikenali.',
            'prescriptions.*.dosage.required' => 'Dosis obat wajib diisi.',
            'prescriptions.*.instruction_schedule.required' => 'Jadwal minum obat wajib diisi.',
        ];
    }
}
