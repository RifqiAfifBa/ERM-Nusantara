<?php

namespace App\Http\Requests;

use App\Support\ClinicCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pendaftaran pasien baru beserta pemilihan poliklinik dan dokter.
 */
class StoreAppointmentRequest extends FormRequest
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
            'nik' => ['required', 'digits:16'],
            'full_name' => ['required', 'string', 'min:3', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'phone_number' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[1-9][0-9]{7,10}$/'],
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

    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
            'phone_number.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'polyclinic_name.in' => 'Poliklinik yang dipilih tidak tersedia.',
            'doctor_name.required' => 'Dokter tujuan wajib dipilih.',
        ];
    }
}
