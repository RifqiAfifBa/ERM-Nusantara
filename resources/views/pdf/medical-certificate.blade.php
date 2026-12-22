<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $certificate->typeLabel() }} - {{ $patient->full_name }}</title>
    <style>
        @page {
            margin: 14mm 16mm 14mm 16mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #0f172a;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.8pt;
            line-height: 1.55;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-table td {
            vertical-align: middle;
        }

        .brand-mark {
            width: 15mm;
            height: 15mm;
            border: 1.8pt solid #005a9c;
            border-radius: 3mm;
            color: #005a9c;
            font-size: 17pt;
            font-weight: bold;
            text-align: center;
            line-height: 15mm;
        }

        .hospital-name {
            margin: 0;
            color: #005a9c;
            font-size: 14.5pt;
            font-weight: bold;
            letter-spacing: 0.2pt;
        }

        .hospital-meta {
            margin: 1mm 0 0;
            color: #475569;
            font-size: 7.8pt;
            line-height: 1.35;
        }

        .letterhead-rule {
            height: 2pt;
            margin: 4mm 0 0.8mm;
            background: #005a9c;
        }

        .letterhead-subrule {
            height: 0.6pt;
            margin: 0 0 8mm;
            background: #008b8b;
        }

        .title-block {
            text-align: center;
            margin-bottom: 7mm;
        }

        .doc-title {
            margin: 0;
            color: #0f172a;
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.8pt;
            text-decoration: underline;
        }

        .doc-number {
            margin: 1.8mm 0 0;
            color: #334155;
            font-size: 9pt;
            font-weight: bold;
        }

        .body-paragraph {
            margin: 0 0 4.5mm;
            text-align: justify;
        }

        .identity-table {
            margin: 2mm 0 5.5mm 6mm;
            width: calc(100% - 6mm);
        }

        .identity-table th,
        .identity-table td {
            padding: 1.4mm 1mm;
            vertical-align: top;
            text-align: left;
            font-size: 9.6pt;
        }

        .identity-table th {
            width: 34%;
            font-weight: normal;
            color: #334155;
        }

        .identity-table td.colon {
            width: 3%;
            text-align: center;
        }

        .identity-table td.value {
            font-weight: bold;
            color: #0f172a;
        }

        .highlight-box {
            border: 0.9pt solid #008b8b;
            border-left: 3pt solid #005a9c;
            background: #f0fdfa;
            border-radius: 2mm;
            padding: 4mm 5mm;
            margin: 5mm 0;
        }

        .highlight-label {
            margin: 0 0 1mm;
            color: #005f5f;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6pt;
        }

        .highlight-value {
            margin: 0;
            color: #0f172a;
            font-size: 11pt;
            font-weight: bold;
        }

        .highlight-sub {
            margin: 1mm 0 0;
            color: #334155;
            font-size: 9pt;
        }

        .notes-box {
            border: 0.6pt solid #cbd5e1;
            background: #f8fafc;
            border-radius: 2mm;
            padding: 3.5mm 4.5mm;
            margin: 4mm 0 5mm;
            font-size: 9.2pt;
            color: #1e293b;
        }

        .signature-section {
            margin-top: 12mm;
        }

        .signature-section td {
            vertical-align: top;
        }

        .qr-box {
            width: 36mm;
            border: 0.6pt solid #cbd5e1;
            border-radius: 2mm;
            padding: 1.8mm;
            text-align: center;
        }

        .qr-box img {
            width: 31mm;
            height: 31mm;
        }

        .qr-caption {
            margin-top: 1mm;
            color: #475569;
            font-size: 6pt;
            line-height: 1.3;
        }

        .verification-meta {
            padding-left: 3.5mm;
            font-size: 7.4pt;
            color: #334155;
            line-height: 1.45;
        }

        .verification-url {
            color: #005a9c;
            font-size: 6.2pt;
            word-wrap: break-word;
        }

        .sign-cell {
            width: 68mm;
            text-align: center;
            font-size: 9pt;
        }

        .sign-space {
            height: 16mm;
            line-height: 16mm;
            color: #005a9c;
            font-size: 7.5pt;
            font-style: italic;
        }

        .sign-name {
            border-top: 0.6pt solid #0f172a;
            padding-top: 1.4mm;
            font-weight: bold;
            color: #0f172a;
            font-size: 9.2pt;
        }

        .sign-license {
            margin-top: 0.8mm;
            color: #475569;
            font-size: 7.4pt;
            line-height: 1.35;
        }

        .footer-note {
            margin-top: 14mm;
            border-top: 0.5pt solid #cbd5e1;
            padding-top: 2mm;
            color: #64748b;
            font-size: 6.8pt;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    <table class="brand-table">
        <tr>
            <td style="width: 19mm;">
                <div class="brand-mark">RN</div>
            </td>
            <td>
                <p class="hospital-name">{{ config('clinic.hospital.name') }}</p>
                <p class="hospital-meta">
                    {{ config('clinic.hospital.address') }}<br>
                    Telp. {{ config('clinic.hospital.phone') }} &middot; Email: {{ config('clinic.hospital.email') }}
                    &middot; Kode Fasilitas: {{ config('clinic.hospital.facility_code') }}
                </p>
            </td>
        </tr>
    </table>

    <div class="letterhead-rule"></div>
    <div class="letterhead-subrule"></div>

    <div class="title-block">
        <p class="doc-title">{{ $title }}</p>
        <p class="doc-number">Nomor: {{ $certificate->certificate_number }}</p>
    </div>

    <p class="body-paragraph">
        Yang bertanda tangan di bawah ini, dokter pada <strong>{{ config('clinic.hospital.name') }}</strong>,
        menerangkan bahwa:
    </p>

    <table class="identity-table">
        <tr>
            <th>Nama Lengkap</th>
            <td class="colon">:</td>
            <td class="value">{{ $patient->full_name }}</td>
        </tr>
        <tr>
            <th>Nomor Rekam Medis</th>
            <td class="colon">:</td>
            <td class="value">{{ $patient->no_rm ?? 'RM-'.str_pad((string) $patient->patient_id, 6, '0', STR_PAD_LEFT) }}</td>
        </tr>
        <tr>
            <th>NIK</th>
            <td class="colon">:</td>
            <td class="value">{{ $patient->nik }}</td>
        </tr>
        <tr>
            <th>Tanggal Lahir / Usia</th>
            <td class="colon">:</td>
            <td class="value">
                {{ $patient->birth_date?->translatedFormat('j F Y') ?? '-' }}
                @if ($patient->birth_date)
                    ({{ $patient->birth_date->age }} tahun)
                @endif
            </td>
        </tr>
        <tr>
            <th>Unit / Poliklinik</th>
            <td class="colon">:</td>
            <td class="value">{{ $appointment?->polyclinic_name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Tanggal Pemeriksaan</th>
            <td class="colon">:</td>
            <td class="value">{{ ($appointment?->visit_date ?? $record->created_at)?->translatedFormat('l, j F Y') ?? '-' }}</td>
        </tr>
    </table>

    @if ($certificate->type === \App\Models\MedicalCertificate::TYPE_SICK_LEAVE)
        <p class="body-paragraph">
            Berdasarkan hasil pemeriksaan medis yang telah dilakukan, pasien tersebut di atas dalam keadaan
            <strong>sakit</strong> sehingga memerlukan istirahat untuk pemulihan kesehatan.
        </p>

        <div class="highlight-box">
            <p class="highlight-label">Masa Istirahat</p>
            <p class="highlight-value">
                {{ $certificate->rest_days }} ({{ $certificate->rest_days === 1 ? 'satu' : $certificate->rest_days }}) hari kalender
            </p>
            <p class="highlight-sub">
                Terhitung mulai tanggal <strong>{{ $certificate->start_date?->translatedFormat('j F Y') }}</strong>
                sampai dengan <strong>{{ $certificate->end_date?->translatedFormat('j F Y') }}</strong>.
            </p>
        </div>
    @elseif ($certificate->type === \App\Models\MedicalCertificate::TYPE_HEALTH)
        <p class="body-paragraph">
            Berdasarkan hasil pemeriksaan fisik dan tanda vital pada kunjungan tersebut di atas, pasien yang
            bersangkutan saat surat ini diterbitkan dinyatakan dalam keadaan <strong>sehat jasmani</strong>.
        </p>

        @if ($encounter && ($encounter->systolic_bp || $encounter->temperature))
            <div class="highlight-box">
                <p class="highlight-label">Ringkasan Tanda Vital Saat Pemeriksaan</p>
                <p class="highlight-sub" style="margin-top: 1.2mm;">
                    Tekanan Darah: <strong>{{ $encounter->systolic_bp ?? '-' }}/{{ $encounter->diastolic_bp ?? '-' }} mmHg</strong>
                    &middot; Suhu: <strong>{{ $encounter->temperature === null ? '-' : number_format((float) $encounter->temperature, 1, ',', '.') }} &deg;C</strong>
                    &middot; Nadi: <strong>{{ $encounter->pulse_rate ?? '-' }} x/mnt</strong>
                    &middot; Napas: <strong>{{ $encounter->respiratory_rate ?? '-' }} x/mnt</strong>
                </p>
            </div>
        @endif
    @else
        <p class="body-paragraph">
            Berdasarkan hasil pemeriksaan medis yang telah dilakukan, pasien tersebut di atas benar telah
            menjalani pemeriksaan dan pelayanan kesehatan rawat jalan pada fasilitas kami.
        </p>

        <div class="highlight-box">
            <p class="highlight-label">Referensi Kunjungan</p>
            <p class="highlight-value">
                RM {{ str_pad((string) $record->record_id, 6, '0', STR_PAD_LEFT) }}
                @if ($appointment?->queue_number)
                    &middot; Antrean {{ $appointment->queue_number }}
                @endif
            </p>
            <p class="highlight-sub">
                Dilayani di {{ $appointment?->polyclinic_name ?? '-' }} oleh {{ $doctorName }}.
            </p>
        </div>
    @endif

    @if (filled($certificate->purpose))
        <p class="body-paragraph">
            Surat keterangan ini dibuat untuk keperluan: <strong>{{ $certificate->purpose }}</strong>.
        </p>
    @endif

    @if (filled($certificate->notes))
        <div class="notes-box">
            <strong>Keterangan tambahan:</strong><br>
            {{ $certificate->notes }}
        </div>
    @endif

    <p class="body-paragraph">
        Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.
    </p>

    <table class="signature-section">
        <tr>
            <td style="width: 39mm;">
                <div class="qr-box">
                    <img src="{{ $qrDataUri }}" alt="QR verifikasi surat keterangan medis">
                    <div class="qr-caption">Pindai untuk verifikasi keaslian surat.</div>
                </div>
            </td>
            <td class="verification-meta">
                <strong>Verifikasi Elektronik</strong><br>
                Kode: <strong>{{ $verificationCode }}</strong><br>
                Diterbitkan: {{ $issuedAt->translatedFormat('j F Y, H:i') }} WIB<br>
                Berlaku hingga: {{ $validUntil->translatedFormat('j F Y') }}<br>
                <span class="verification-url">{{ $verificationUrl }}</span>
            </td>
            <td class="sign-cell">
                <div>{{ config('clinic.hospital.city') }}, {{ $issuedAt->translatedFormat('j F Y') }}</div>
                <div style="margin-top: 0.6mm;">Dokter Pemeriksa,</div>
                <div class="sign-space">Ditandatangani secara elektronik</div>
                <div class="sign-name">{{ $doctorName }}</div>
                <div class="sign-license">
                    SIP: {{ $doctorProfile['sip_number'] ?? '-' }}<br>
                    STR: {{ $doctorProfile['str_number'] ?? '-' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini diterbitkan secara elektronik oleh sistem RME-Nusantara {{ config('clinic.hospital.name') }}
        dan sah tanpa tanda tangan basah. Keaslian dokumen dapat diverifikasi melalui QR code di atas atau tautan
        bertanda tangan resmi.
    </div>
</body>
</html>
