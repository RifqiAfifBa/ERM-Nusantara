<?php

namespace App\Http\Requests;

use App\Models\MedicalCertificate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Validasi penerbitan Surat Keterangan Sakit, Surat Keterangan Sehat, dan Surat Keterangan Medis.
 */
class StoreMedicalCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDokter() === true;
    }

    protected function prepareForValidation(): void
    {
        $type = strtoupper(trim((string) $this->input('type')));

        $this->merge([
            'type' => $type,
            'start_date' => $type === MedicalCertificate::TYPE_SICK_LEAVE ? ($this->input('start_date') ?: null) : null,
            'end_date' => $type === MedicalCertificate::TYPE_SICK_LEAVE ? ($this->input('end_date') ?: null) : null,
            'purpose' => trim((string) $this->input('purpose')) ?: null,
            'notes' => trim((string) $this->input('notes')) ?: null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        return [
            'record_id' => $isUpdate
                ? ['sometimes', 'integer', 'exists:medical_records,record_id']
                : ['required', 'integer', 'exists:medical_records,record_id'],
            'type' => [
                'required',
                'string',
                Rule::in([
                    MedicalCertificate::TYPE_SICK_LEAVE,
                    MedicalCertificate::TYPE_HEALTH,
                    MedicalCertificate::TYPE_MEDICAL,
                ]),
            ],
            'start_date' => [
                Rule::requiredIf(fn (): bool => $this->input('type') === MedicalCertificate::TYPE_SICK_LEAVE),
                'nullable',
                'date',
            ],
            'end_date' => [
                Rule::requiredIf(fn (): bool => $this->input('type') === MedicalCertificate::TYPE_SICK_LEAVE),
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
            'purpose' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('type') !== MedicalCertificate::TYPE_SICK_LEAVE) {
                return;
            }

            $startDate = $this->input('start_date');
            $endDate = $this->input('end_date');

            if (! $startDate || ! $endDate) {
                return;
            }

            $days = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1;

            if ($days > 30) {
                $validator->errors()->add(
                    'end_date',
                    'Durasi istirahat surat sakit maksimal 30 hari per penerbitan.',
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'record_id.required' => 'Pilih rekam medis pasien terlebih dahulu.',
            'record_id.exists' => 'Rekam medis yang dipilih tidak ditemukan.',
            'type.required' => 'Pilih jenis surat keterangan medis.',
            'type.in' => 'Jenis surat keterangan tidak valid.',
            'start_date.required' => 'Tanggal mulai istirahat wajib diisi untuk surat sakit.',
            'end_date.required' => 'Tanggal selesai istirahat wajib diisi untuk surat sakit.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai istirahat.',
            'purpose.max' => 'Keperluan surat maksimal 200 karakter.',
            'notes.max' => 'Catatan keterangan medis maksimal 1000 karakter.',
        ];
    }
}
