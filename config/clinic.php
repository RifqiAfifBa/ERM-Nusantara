<?php

/**
 * Identitas fasilitas, poliklinik, dokter, dan kredensial demo.
 * Semua nama fasilitas dan dokter bersifat fiktif untuk lingkungan demonstrasi.
 */
return [
    'hospital' => [
        'name' => 'Rumah Sakit Nusantara Sehat',
        'short_name' => 'RS Nusantara Sehat',
        'tagline' => 'Tenang dalam melayani, tepat dalam mencatat.',
        'address' => 'Jl. Cempaka Putih Raya No. 24, Jakarta Pusat 10510',
        'phone' => '(021) 555-0147',
        'email' => 'layanan@rme-nusantara.local',
        'facility_code' => '3171012',
        'city' => 'Jakarta',
    ],

    'polyclinics' => [
        [
            'code' => 'UMU',
            'letter' => 'A',
            'name' => 'Poli Umum',
            'description' => 'Pelayanan kesehatan dewasa dan keluhan umum.',
            'doctors' => [
                'dr. Fajar Ramadhan',
                'dr. Nadia Kusuma',
            ],
        ],
        [
            'code' => 'GIG',
            'letter' => 'B',
            'name' => 'Poli Gigi',
            'description' => 'Pemeriksaan, perawatan, dan edukasi kesehatan gigi.',
            'doctors' => [
                'drg. Bagas Prasetyo',
                'drg. Sekar Ayu',
            ],
        ],
        [
            'code' => 'ANK',
            'letter' => 'C',
            'name' => 'Poli Anak',
            'description' => 'Tumbuh kembang dan kesehatan anak.',
            'doctors' => [
                'dr. Citra Lestari, Sp.A',
                'dr. Bimo Aditya, Sp.A',
            ],
        ],
        [
            'code' => 'PDL',
            'letter' => 'D',
            'name' => 'Poli Penyakit Dalam',
            'description' => 'Penanganan penyakit kronis dan metabolik.',
            'doctors' => [
                'dr. Anindya Prameswari, Sp.PD',
                'dr. Rangga Wibisono, Sp.PD',
            ],
        ],
        [
            'code' => 'MTA',
            'letter' => 'E',
            'name' => 'Poli Mata',
            'description' => 'Pemeriksaan penglihatan dan kesehatan mata.',
            'doctors' => [
                'dr. Dimas Nugroho, Sp.M',
            ],
        ],
        [
            'code' => 'KAN',
            'letter' => 'F',
            'name' => 'Poli Kandungan',
            'description' => 'Kesehatan reproduksi dan kehamilan.',
            'doctors' => [
                'dr. Endah Wulandari, Sp.OG',
            ],
        ],
    ],

    'doctor_profiles' => [
        'dr. Fajar Ramadhan' => [
            'username' => 'dr.fajar',
            'specialization' => 'Dokter Umum',
            'sip_number' => 'SIP.3171/2026/0001',
            'str_number' => 'STR.3171.2026.0001',
        ],
        'dr. Nadia Kusuma' => [
            'username' => 'dr.nadia',
            'specialization' => 'Dokter Umum',
            'sip_number' => 'SIP.3171/2026/0002',
            'str_number' => 'STR.3171.2026.0002',
        ],
        'drg. Bagas Prasetyo' => [
            'username' => 'drg.bagas',
            'specialization' => 'Dokter Gigi',
            'sip_number' => 'SIP.3171/2026/0003',
            'str_number' => 'STR.3171.2026.0003',
        ],
        'drg. Sekar Ayu' => [
            'username' => 'drg.sekar',
            'specialization' => 'Dokter Gigi',
            'sip_number' => 'SIP.3171/2026/0004',
            'str_number' => 'STR.3171.2026.0004',
        ],
        'dr. Citra Lestari, Sp.A' => [
            'username' => 'dr.citra',
            'specialization' => 'Spesialis Anak',
            'sip_number' => 'SIP.3171/2026/0005',
            'str_number' => 'STR.3171.2026.0005',
        ],
        'dr. Bimo Aditya, Sp.A' => [
            'username' => 'dr.bimo',
            'specialization' => 'Spesialis Anak',
            'sip_number' => 'SIP.3171/2026/0006',
            'str_number' => 'STR.3171.2026.0006',
        ],
        'dr. Anindya Prameswari, Sp.PD' => [
            'username' => 'dr.anindya',
            'specialization' => 'Spesialis Penyakit Dalam',
            'sip_number' => 'SIP.3171/2026/0007',
            'str_number' => 'STR.3171.2026.0007',
        ],
        'dr. Rangga Wibisono, Sp.PD' => [
            'username' => 'dr.rangga',
            'specialization' => 'Spesialis Penyakit Dalam',
            'sip_number' => 'SIP.3171/2026/0008',
            'str_number' => 'STR.3171.2026.0008',
        ],
        'dr. Dimas Nugroho, Sp.M' => [
            'username' => 'dr.dimas',
            'specialization' => 'Spesialis Mata',
            'sip_number' => 'SIP.3171/2026/0009',
            'str_number' => 'STR.3171.2026.0009',
        ],
        'dr. Endah Wulandari, Sp.OG' => [
            'username' => 'dr.endah',
            'specialization' => 'Spesialis Obstetri & Ginekologi',
            'sip_number' => 'SIP.3171/2026/0010',
            'str_number' => 'STR.3171.2026.0010',
        ],
    ],

    'informed_consent' => [
        'risky_icd9' => ['99.18', '99.21', '99.23', '99.29', '93.94'],
    ],

    'verification' => [
        'ttl_days' => 90,
        'qr_size' => 360,
        'qr_margin' => 4,
    ],

    'demo' => [
        'admin' => [
            'username' => 'admin',
            'password' => 'admin',
        ],
        'doctor' => [
            'username' => 'dr.fajar',
            'password' => 'dokter123',
        ],
        'patient' => [
            'nik' => '3171015803660001',
            'password' => 'pasien123',
        ],
    ],
];
