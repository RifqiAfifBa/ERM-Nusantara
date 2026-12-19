<?php

/**
 * Katalog obat dengan kode KFA Kemenkes.
 * Kode produk (POV/POA) digunakan untuk interoperabilitas SatuSehat.
 */
return [
    'medications' => [
        [
            'code' => '92001267',
            'name' => 'Paracetamol 500 mg Tablet',
            'form' => 'Tablet',
            'strength' => '500 mg',
            'default_dosage' => '3 x 1 tablet',
            'default_instruction' => 'Diminum pagi, siang, dan malam sesudah makan',
            'category' => 'Analgesik dan antipiretik',
        ],
        [
            'code' => '93019576',
            'name' => 'Paracetamol 500 mg Tablet (POA)',
            'form' => 'Tablet',
            'strength' => '500 mg',
            'default_dosage' => '3 x 1 tablet',
            'default_instruction' => 'Diminum pagi, siang, dan malam sesudah makan',
            'category' => 'Analgesik dan antipiretik',
        ],
        [
            'code' => '92000511',
            'name' => 'Paracetamol 120 mg/5 mL Sirup',
            'form' => 'Sirup',
            'strength' => '120 mg/5 mL',
            'default_dosage' => '3 x 1 sendok takar (5 mL)',
            'default_instruction' => 'Diminum pagi, siang, dan malam sesudah makan',
            'category' => 'Analgesik dan antipiretik anak',
        ],
        [
            'code' => '93001535',
            'name' => 'Amoxicillin Trihydrate 500 mg Tablet',
            'form' => 'Tablet',
            'strength' => '500 mg',
            'default_dosage' => '3 x 1 tablet',
            'default_instruction' => 'Diminum pagi, siang, dan malam sesudah makan, habiskan',
            'category' => 'Antibiotik',
        ],
        [
            'code' => '93001199',
            'name' => 'Metformin HCl 500 mg Tablet',
            'form' => 'Tablet',
            'strength' => '500 mg',
            'default_dosage' => '2 x 1 tablet',
            'default_instruction' => 'Diminum pagi dan malam sesudah makan',
            'category' => 'Antidiabetik',
        ],
        [
            'code' => '93008205',
            'name' => 'Amlodipine Besilate 5 mg Tablet',
            'form' => 'Tablet',
            'strength' => '5 mg',
            'default_dosage' => '1 x 1 tablet',
            'default_instruction' => 'Diminum pagi sesudah makan',
            'category' => 'Antihipertensi',
        ],
        [
            'code' => '93010622',
            'name' => 'Cetirizine HCl 10 mg Tablet',
            'form' => 'Tablet',
            'strength' => '10 mg',
            'default_dosage' => '1 x 1 tablet',
            'default_instruction' => 'Diminum malam sebelum tidur',
            'category' => 'Antihistamin',
        ],
        [
            'code' => '93006842',
            'name' => 'Ibuprofen 400 mg Tablet',
            'form' => 'Tablet',
            'strength' => '400 mg',
            'default_dosage' => '3 x 1 tablet',
            'default_instruction' => 'Diminum pagi, siang, dan malam sesudah makan',
            'category' => 'Antiinflamasi nonsteroid',
        ],
        [
            'code' => '93001483',
            'name' => 'Salbutamol Sulfate 2 mg Tablet',
            'form' => 'Tablet',
            'strength' => '2 mg',
            'default_dosage' => '3 x 1 tablet',
            'default_instruction' => 'Diminum pagi, siang, dan malam bila sesak',
            'category' => 'Bronkodilator',
        ],
        [
            'code' => '93005969',
            'name' => 'Dexamethasone 0.5 mg Tablet',
            'form' => 'Tablet',
            'strength' => '0,5 mg',
            'default_dosage' => '3 x 1 tablet',
            'default_instruction' => 'Diminum pagi, siang, dan malam sesudah makan',
            'category' => 'Kortikosteroid',
        ],
        [
            'code' => '92000535',
            'name' => 'Diclofenac Sodium 50 mg Tablet Salut Enterik',
            'form' => 'Tablet salut enterik',
            'strength' => '50 mg',
            'default_dosage' => '2 x 1 tablet',
            'default_instruction' => 'Diminum pagi dan malam sesudah makan',
            'category' => 'Antiinflamasi nonsteroid',
        ],
    ],

    /*
     * Sinonim alergi untuk peringatan dini resep. Kunci dicocokkan dengan nama
     * obat KFA dan nilai daftar kata dicocokkan dengan catatan alergi pasien.
     */
    'allergy_groups' => [
        'Amoxicillin' => ['penisilin', 'penicillin', 'amoksisilin', 'amoxicillin', 'ampisilin', 'ampicillin'],
        'Ibuprofen' => ['nsaid', 'ibuprofen', 'diklofenak', 'diclofenac', 'asam mefenamat', 'naproksen'],
        'Diclofenac' => ['nsaid', 'ibuprofen', 'diklofenak', 'diclofenac', 'asam mefenamat', 'naproksen'],
        'Paracetamol' => ['parasetamol', 'paracetamol', 'acetaminophen'],
        'Cetirizine' => ['cetirizine', 'setirizin', 'antihistamin'],
        'Salbutamol' => ['salbutamol', 'albuterol'],
        'Dexamethasone' => ['deksametason', 'dexamethasone', 'kortikosteroid', 'steroid'],
        'Metformin' => ['metformin'],
        'Amlodipine' => ['amlodipine', 'amlodipin'],
    ],
];
