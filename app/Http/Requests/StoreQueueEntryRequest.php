<?php

namespace App\Http\Requests;

use App\Support\ClinicCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pemasukan pasien terdaftar ke antrean hari ini tanpa mengubah identitasnya.
 */
class StoreQueueEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'patient_id')],
            'polyclinic_name' => ['required', 'string', Rule::in(app(ClinicCatalog::class)->polyclinicNames())],
            'doctor_name' => ['required', 'string', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $catalog = app(ClinicCatalog::class);
            $polyclinic = (string) $this->input('polyclinic_name');
            $doctor = (string) $this->input('doctor_name');

            if (! $catalog->doctorBelongsTo($polyclinic, $doctor)) {
                $validator->errors()->add(
                    'doctor_name',
                    'Dokter yang dipilih tidak bertugas di poliklinik tersebut.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => 'Pilih pasien terdaftar terlebih dahulu.',
            'patient_id.exists' => 'Data pasien tidak ditemukan.',
            'polyclinic_name.required' => 'Poliklinik wajib dipilih.',
            'polyclinic_name.in' => 'Poliklinik yang dipilih tidak tersedia.',
            'doctor_name.required' => 'Dokter tujuan wajib dipilih.',
        ];
    }
}
