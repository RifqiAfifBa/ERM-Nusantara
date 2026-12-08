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
        'patient' => [
            'nik' => '3171015803660001',
            'password' => 'pasien123',
        ],
    ],
];
