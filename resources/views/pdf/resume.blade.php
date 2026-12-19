<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Resume Medis {{ $patient->full_name }}</title>
    <style>
        @page {
            margin: 10mm 11mm 10mm 11mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #0f172a;
            font-family: "DejaVu Sans", sans-serif;
            font-size: {{ $fontSize }}pt;
            line-height: 1.34;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-table td {
            vertical-align: middle;
        }

        .brand-mark {
            width: 13mm;
            height: 13mm;
            border: 1.4pt solid #005a9c;
            border-radius: 3mm;
            color: #005a9c;
            font-size: 15pt;
            font-weight: bold;
            text-align: center;
            line-height: 13mm;
        }

        .hospital-name {
            margin: 0;
            color: #005a9c;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.2pt;
        }

        .hospital-meta {
            margin: 1mm 0 0;
            color: #475569;
            font-size: 6.8pt;
        }

        .document-box {
            border: 0.6pt solid #cbd5e1;
            border-top: 2.4pt solid #005a9c;
            border-radius: 2mm;
            padding: 2.4mm 3mm;
            text-align: right;
        }

        .document-title {
            margin: 0;
            color: #0f172a;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.3pt;
            text-transform: uppercase;
        }

        .document-code {
            margin: 1mm 0 0;
            color: #475569;
            font-size: 6.8pt;
        }

        .rule {
            height: 0.6pt;
            margin: 2.8mm 0;
            background: #cbd5e1;
        }

        .section-title {
            margin: 0 0 1.4mm;
            color: #005a9c;
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 0.7pt;
            text-transform: uppercase;
        }

        .data-table th,
        .data-table td {
            border: 0.5pt solid #dbe3ec;
            padding: 1.1mm 1.5mm;
            text-align: left;
            vertical-align: top;
        }

        .data-table th {
            width: 21%;
            color: #334155;
            background: #f1f5f9;
            font-size: 6.8pt;
            font-weight: bold;
        }

        .data-table td {
            font-size: 7.3pt;
        }

        .vital-table th,
        .vital-table td {
            border: 0.5pt solid #dbe3ec;
            padding: 1.2mm;
            text-align: center;
        }

        .vital-table th {
            color: #334155;
            background: #f1f5f9;
            font-size: 6.6pt;
        }

        .vital-table td {
            font-size: 7.4pt;
            font-weight: bold;
        }

        .vital-table small {
            display: block;
            color: #64748b;
            font-size: 5.8pt;
            font-weight: normal;
        }

        .soap-block {
            border: 0.5pt solid #dbe3ec;
            border-radius: 1.4mm;
            padding: 1.6mm 2mm;
            margin-bottom: 1.8mm;
        }

        .soap-label {
            display: inline-block;
            min-width: 7mm;
            color: #008b8b;
            font-weight: bold;
        }

        .soap-text {
            font-size: 7.2pt;
            text-align: justify;
        }

        .two-column {
            width: 100%;
        }

        .two-column td {
            vertical-align: top;
        }

        .two-column td.left {
            width: 63%;
            padding-right: 3mm;
        }

        .two-column td.right {
            width: 37%;
        }

        .diagnosis-box {
            border-left: 2.2pt solid #008b8b;
            background: #f0fdfa;
            padding: 1.8mm 2mm;
            margin-bottom: 1.6mm;
        }

        .diagnosis-code {
            color: #005f5f;
            font-size: 8pt;
            font-weight: bold;
        }

        .diagnosis-label {
            color: #334155;
            font-size: 6.8pt;
        }

        .allergy-alert {
            border: 0.6pt solid #f3d18b;
            background: #fffbeb;
            padding: 1.4mm 2mm;
            color: #78350f;
            font-size: 6.8pt;
        }

        .medication-table th,
        .medication-table td {
            border-bottom: 0.5pt solid #e2e8f0;
            padding: 1.1mm 1.4mm;
            text-align: left;
            font-size: 6.9pt;
        }

        .medication-table th {
            color: #475569;
            background: #f8fafc;
            font-size: 6.2pt;
            text-transform: uppercase;
        }

        .signature-table {
            margin-top: 2mm;
        }

        .signature-table td {
            vertical-align: top;
        }

        .qr-box {
            width: 36mm;
            border: 0.6pt solid #cbd5e1;
            border-radius: 1.8mm;
            padding: 1.4mm;
            text-align: center;
        }

        .qr-box img {
            width: 31mm;
            height: 31mm;
        }

        .qr-caption {
            margin-top: 0.8mm;
            color: #475569;
            font-size: 5.6pt;
            line-height: 1.3;
        }

        .verification {
            padding-left: 3mm;
            font-size: 6.5pt;
            line-height: 1.4;
            color: #334155;
        }

        .verification strong {
            color: #0f172a;
        }

        .verification-url {
            color: #005a9c;
            font-size: 5.6pt;
            word-wrap: break-word;
        }

        .signature-name {
            margin-top: 8mm;
            border-top: 0.5pt solid #94a3b8;
            padding-top: 1.2mm;
            width: 55mm;
            color: #0f172a;
            font-weight: bold;
            font-size: 7.2pt;
        }

        .muted {
            color: #64748b;
        }

        .footer-note {
            margin-top: 2mm;
            border-top: 0.5pt solid #e2e8f0;
            padding-top: 1.2mm;
            color: #64748b;
            font-size: 5.8pt;
            line-height: 1.35;
        }
    </style>
</head>
<body>
    <table class="brand-table">
        <tr>
            <td style="width: 15mm;">
                <div class="brand-mark">RN</div>
            </td>
            <td>
                <p class="hospital-name">{{ config('clinic.hospital.name') }}</p>
                <p class="hospital-meta">
                    {{ config('clinic.hospital.address') }} &middot; {{ config('clinic.hospital.phone') }}
                    <br>
                    Kode Fasilitas {{ config('clinic.hospital.facility_code') }} &middot; {{ config('clinic.hospital.email') }}
                </p>
            </td>
            <td style="width: 55mm;">
                <div class="document-box">
                    <p class="document-title">Resume Medis</p>
                    <p class="document-code">No. RM {{ str_pad((string) $record->record_id, 6, '0', STR_PAD_LEFT) }} &middot; {{ $generatedAt->translatedFormat('j F Y') }}</p>
                </div>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table class="data-table" style="margin-bottom: 2mm;">
        <tr>
            <th>Nama pasien</th>
            <td style="width: 29%; font-weight: bold;">{{ $patient->full_name }}</td>
            <th>NIK</th>
            <td class="tabular-nums">{{ $patient->nik }}</td>
        </tr>
        <tr>
            <th>Tanggal lahir</th>
            <td>{{ $patient->birth_date?->translatedFormat('j F Y') }} ({{ $patient->birth_date?->age }} tahun)</td>
            <th>Nomor kontak</th>
            <td>{{ $patient->phone_number ?? '-' }}</td>
        </tr>
        <tr>
            <th>Tanggal kunjungan</th>
            <td>{{ $appointment->visit_date?->translatedFormat('l, j F Y') }}</td>
            <th>Nomor antrean</th>
            <td class="tabular-nums">{{ $appointment->queue_number }}</td>
        </tr>
        <tr>
            <th>Poliklinik</th>
            <td>{{ $appointment->polyclinic_name }}</td>
            <th>Dokter pemeriksa</th>
            <td>{{ $appointment->doctor_name }}</td>
        </tr>
    </table>

    @if (filled($patient->allergy_notes))
        <div class="allergy-alert" style="margin-bottom: 2mm;">
            <strong>Perhatian alergi:</strong> {{ $patient->allergy_notes }}
        </div>
    @endif

    <p class="section-title">Tanda Vital</p>
    <table class="vital-table" style="margin-bottom: 2.4mm;">
        <tr>
            <th>Tekanan darah<small>mmHg</small></th>
            <th>Suhu<small>&deg;C</small></th>
            <th>Nadi<small>kali/menit</small></th>
            <th>Pernapasan<small>kali/menit</small></th>
        </tr>
        <tr>
            <td>{{ $encounter->systolic_bp ?? '-' }}/{{ $encounter->diastolic_bp ?? '-' }}</td>
            <td>{{ $encounter->temperature === null ? '-' : number_format((float) $encounter->temperature, 1, ',', '.') }}</td>
            <td>{{ $encounter->pulse_rate ?? '-' }}</td>
            <td>{{ $encounter->respiratory_rate ?? '-' }}</td>
        </tr>
    </table>

    <table class="two-column">
        <tr>
            <td class="left">
                <p class="section-title">Catatan Klinis SOAP</p>

                <div class="soap-block">
                    <span class="soap-label">S</span>
                    <span class="soap-text">{{ $record->subjective_notes }}</span>
                </div>

                <div class="soap-block">
                    <span class="soap-label">O</span>
                    <span class="soap-text">{{ $record->objective_notes }}</span>
                </div>

                <div class="soap-block">
                    <span class="soap-label">A</span>
                    <span class="soap-text">
                        <strong>{{ $record->icd10_code }}</strong> &middot; {{ $record->icd10_description }}
                        @if ($record->icd9_code)
                            <br>
                            <span class="muted">Tindakan {{ $record->icd9_code }} &middot; {{ $record->icd9_description }}</span>
                        @endif
                    </span>
                </div>

                <div class="soap-block">
                    <span class="soap-label">P</span>
                    <span class="soap-text">{{ $record->plan_notes }}</span>
                </div>

                <div style="margin-top: 1.6mm;">
                    <p class="section-title">Pemeriksaan Penunjang</p>
                    <div class="soap-text">{{ $record->supporting_exam_notes ?: 'Tidak ada pemeriksaan penunjang pada kunjungan ini.' }}</div>
                </div>
            </td>
            <td class="right">
                <p class="section-title">Diagnosis &amp; Tindakan</p>
                <div class="diagnosis-box">
                    <div class="diagnosis-code">{{ $record->icd10_code }}</div>
                    <div>{{ $record->icd10_description }}</div>
                    <div class="diagnosis-label" style="margin-top: 1mm;">ICD-10</div>
                </div>
                @if ($record->icd9_code)
                    <div class="diagnosis-box" style="border-left-color: #005a9c; background: #eff6ff;">
                        <div class="diagnosis-code" style="color: #004a80;">{{ $record->icd9_code }}</div>
                        <div>{{ $record->icd9_description }}</div>
                        <div class="diagnosis-label" style="margin-top: 1mm;">ICD-9-CM</div>
                    </div>
                @endif

                <p class="section-title" style="margin-top: 2mm;">Resep Elektronik KFA</p>
                @if ($prescriptions->isEmpty())
                    <div class="soap-text muted">Tidak ada resep pada kunjungan ini.</div>
                @else
                    <table class="medication-table">
                        <thead>
                            <tr>
                                <th style="width: 44%;">Obat</th>
                                <th>Dosis &amp; jadwal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($prescriptions as $prescription)
                                <tr>
                                    <td>
                                        <strong>{{ $prescription->medication_name }}</strong><br>
                                        <span class="muted">KFA {{ $prescription->medication_kfa_code }}</span>
                                    </td>
                                    <td>
                                        {{ $prescription->dosage }}<br>
                                        <span class="muted">{{ $prescription->instruction_schedule }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($record->referral_type !== 'NONE')
                    <p class="section-title" style="margin-top: 2mm;">Rujukan</p>
                    <div class="soap-block">
                        <span class="soap-label">{{ $record->referral_type === 'INTERN' ? 'Internal' : 'Eksternal' }}</span>
                        <span class="soap-text">{{ $record->referral_target ?: '-' }}</span>
                    </div>
                @endif

                <p class="section-title" style="margin-top: 2mm;">Persetujuan Pasien</p>
                <div class="soap-text">
                    {{ $record->consent_given ? 'Persetujuan diberikan.' : 'Persetujuan tidak diberikan.' }}
                    {{ $record->consent_notes }}
                </div>
                @if ($informedConsents->isNotEmpty())
                    <table class="medication-table" style="margin-top: 1.2mm;">
                        @foreach ($informedConsents as $consent)
                            <tr>
                                <td>
                                    <strong>{{ $consent->procedure_name }}</strong> (ICD-9 {{ $consent->procedure_icd9_code }})
                                </td>
                                <td>{{ $consent->is_agreed ? 'Setuju' : 'Tidak setuju' }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </td>
        </tr>
    </table>

    <table class="signature-table">
        <tr>
            <td style="width: 40mm;">
                <div class="qr-box">
                    <img src="{{ $qrDataUri }}" alt="QR verifikasi resume medis">
                    <div class="qr-caption">Pindai untuk memverifikasi keaslian dokumen.</div>
                </div>
            </td>
            <td class="verification">
                <strong>Verifikasi dokumen</strong><br>
                Kode: <strong>{{ $verificationCode }}</strong><br>
                Diterbitkan {{ $generatedAt->translatedFormat('j F Y, H:i') }} WIB &middot;
                Berlaku hingga {{ $validUntil->translatedFormat('j F Y') }}.<br>
                Tautan: <span class="verification-url">{{ $verificationUrl }}</span>
            </td>
            <td style="width: 60mm; text-align: right;">
                <div style="font-size: 6.8pt; color: #475569;">
                    {{ config('clinic.hospital.city') }}, {{ $generatedAt->translatedFormat('j F Y') }}
                </div>
                <div class="signature-name" style="margin-left: auto;">
                    {{ $record->doctor_signature ?: $appointment->doctor_name }}
                    <div style="margin-top: 0.6mm; font-weight: normal; color: #64748b; font-size: 6pt;">
                        Dokter penanggung jawab &middot; SIP {{ $doctorProfile['sip_number'] ?? '-' }}
                        &middot; STR {{ $doctorProfile['str_number'] ?? '-' }}
                        <br>
                        Ditandatangani elektronik {{ $generatedAt->translatedFormat('j F Y, H:i') }} WIB
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan otomatis oleh RME-Nusantara dan merupakan bagian dari rekam medis elektronik.
        Data klinis disimpan terenkripsi; setiap akses dan ekspor tercatat pada audit trail.
        Verifikasi keaslian melalui tautan bertanda tangan di atas.
    </div>
</body>
</html>
