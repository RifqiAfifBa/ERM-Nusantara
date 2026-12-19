<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Support\ClinicCatalog;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data demonstrasi lintas usia dengan riwayat klinis, antrean hari ini,
 * resep KFA, dan jejak audit yang konsisten.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::create([
                'nik' => null,
                'username' => 'admin',
                'password_hash' => 'admin',
                'full_name' => 'Rina Puspitasari',
                'role' => User::ROLE_ADMIN,
                'is_password_set' => true,
            ]);

            $this->seedDoctorAccounts();

            $patients = $this->seedPatients();
            $now = today();

            $this->createCompletedVisit(
                patient: $patients['ratna'],
                admin: $admin,
                visitDate: $now->copy()->setTime(9, 10),
                polyclinic: 'Poli Penyakit Dalam',
                doctor: 'dr. Anindya Prameswari, Sp.PD',
                queueNumber: 'D-02',
                diagnosisCode: 'E11.9',
                procedureCode: '90.59',
                vitals: [142, 86, 36.7, 88, 18],
                subjective: 'Kontrol rutin diabetes melitus tipe 2. Pasien mengaku kadar gula darah pagi 168 mg/dL. Tidak ada keluhan hipoglikemia.',
                objective: 'Keadaan umum baik, compos mentis. Tidak ada edema tungkai. Kadar glukosa darah kapiler 172 mg/dL.',
                supporting: 'HbA1c 7,4%; ureum 28 mg/dL; kreatinin 0,9 mg/dL.',
                plan: 'Lanjutkan metformin, edukasi diet rendah gula, aktivitas fisik 30 menit lima kali seminggu, kontrol 4 minggu.',
                medicationCodes: ['93001199'],
                consentNotes: 'Pasien menyetujui pemeriksaan dan melanjutkan terapi metformin setelah penjelasan manfaat serta efek samping.',
            );

            $this->createTodayAppointment(
                patient: $patients['siti'],
                admin: $admin,
                polyclinic: 'Poli Umum',
                doctor: 'dr. Fajar Ramadhan',
                queueNumber: 'A-01',
                status: Appointment::STATUS_WAITING,
                createdAt: $now->copy()->setTime(7, 45),
            );

            $this->createTodayAppointment(
                patient: $patients['budi'],
                admin: $admin,
                polyclinic: 'Poli Gigi',
                doctor: 'drg. Bagas Prasetyo',
                queueNumber: 'B-01',
                status: Appointment::STATUS_WAITING,
                createdAt: $now->copy()->setTime(8, 5),
            );

            $this->createTodayAppointment(
                patient: $patients['larasati'],
                admin: $admin,
                polyclinic: 'Poli Anak',
                doctor: 'dr. Citra Lestari, Sp.A',
                queueNumber: 'C-01',
                status: Appointment::STATUS_WAITING,
                createdAt: $now->copy()->setTime(8, 20),
            );

            $this->createTodayAppointment(
                patient: $patients['dewi'],
                admin: $admin,
                polyclinic: 'Poli Mata',
                doctor: 'dr. Dimas Nugroho, Sp.M',
                queueNumber: 'E-01',
                status: Appointment::STATUS_WAITING,
                createdAt: $now->copy()->setTime(8, 40),
            );

            $this->createTodayAppointment(
                patient: $patients['maria'],
                admin: $admin,
                polyclinic: 'Poli Kandungan',
                doctor: 'dr. Endah Wulandari, Sp.OG',
                queueNumber: 'F-01',
                status: Appointment::STATUS_CANCELLED,
                createdAt: $now->copy()->setTime(8, 55),
            );

            $this->createCompletedVisit(
                patient: $patients['siti'],
                admin: $admin,
                visitDate: $now->copy()->subDays(30)->setTime(10, 15),
                polyclinic: 'Poli Penyakit Dalam',
                doctor: 'dr. Anindya Prameswari, Sp.PD',
                queueNumber: 'D-01',
                diagnosisCode: 'E11.9',
                procedureCode: '90.59',
                vitals: [146, 88, 36.6, 82, 18],
                subjective: 'Pasien kontrol diabetes dan hipertensi. Mengeluh lemas dua hari, nafsu makan menurun, tidak ada nyeri dada.',
                objective: 'Keadaan umum sedang, compos mentis. TD 146/88 mmHg, tidak ada edema pretibial. Glukosa kapiler 184 mg/dL.',
                supporting: 'Glukosa darah puasa 176 mg/dL; HbA1c 7,8%; elektrolit dalam batas normal.',
                plan: 'Metformin dilanjutkan, amlodipine dilanjutkan, edukasi pola makan rendah garam dan gula, jadwal kontrol empat minggu.',
                medicationCodes: ['93001199', '93008205'],
                consentNotes: 'Pasien memahami rencana terapi dan menyetujui pemeriksaan laboratorium lanjutan.',
            );

            $this->createCompletedVisit(
                patient: $patients['siti'],
                admin: $admin,
                visitDate: $now->copy()->subDays(120)->setTime(9, 40),
                polyclinic: 'Poli Umum',
                doctor: 'dr. Nadia Kusuma',
                queueNumber: 'A-03',
                diagnosisCode: 'I10',
                procedureCode: '89.07',
                vitals: [158, 94, 36.5, 86, 18],
                subjective: 'Pasien mengeluh tengkuk terasa kaku dan pusing sejak tiga hari. Riwayat hipertensi tidak rutin minum obat.',
                objective: 'Keadaan umum baik, compos mentis. TD 158/94 mmHg, bunyi jantung normal, paru vesikuler.',
                supporting: 'Foto toraks tidak dilakukan. EKG irama sinus, frekuensi 84 kali per menit.',
                plan: 'Amlodipine dimulai, edukasi kepatuhan minum obat dan diet rendah garam, kontrol satu minggu.',
                medicationCodes: ['93008205'],
                consentNotes: 'Pasien menyetujui pemeriksaan dan terapi antihipertensi setelah mendapat penjelasan.',
            );

            $this->createCompletedVisit(
                patient: $patients['budi'],
                admin: $admin,
                visitDate: $now->copy()->subDays(75)->setTime(11, 0),
                polyclinic: 'Poli Gigi',
                doctor: 'drg. Bagas Prasetyo',
                queueNumber: 'B-04',
                diagnosisCode: 'K02.9',
                procedureCode: '89.07',
                vitals: [124, 78, 36.8, 76, 16],
                subjective: 'Nyeri gigi belakang kanan bawah saat mengunyah sejak satu minggu, ngilu bila minum dingin.',
                objective: 'Karies oklusal pada gigi 46, perkusi nyeri ringan, gingiva sekitar tidak bengkak.',
                supporting: 'Foto periapikal menunjukkan karies mencapai dentin tanpa keterlibatan pulpa.',
                plan: 'Pembersihan karies, restorasi komposit, edukasi menyikat gigi dua kali sehari, kontrol satu minggu.',
                medicationCodes: ['92001267'],
                consentNotes: 'Pasien menyetujui tindakan restorasi gigi dan memahami kemungkinan ngilu pasca tindakan.',
            );

            $this->createCompletedVisit(
                patient: $patients['ayu'],
                admin: $admin,
                visitDate: $now->copy()->subDays(45)->setTime(8, 50),
                polyclinic: 'Poli Umum',
                doctor: 'dr. Fajar Ramadhan',
                queueNumber: 'A-02',
                diagnosisCode: 'J06.9',
                procedureCode: '89.07',
                vitals: [118, 76, 37.8, 92, 20],
                subjective: 'Demam, batuk kering, dan nyeri tenggorokan sejak tiga hari. Tidak ada sesak napas.',
                objective: 'Faring hiperemis, tonsil T1-T1 tanpa eksudat, paru vesikuler tanpa ronki, SpO2 98%.',
                supporting: 'Pemeriksaan darah lengkap: leukosit 8.400/µL, trombosit 238.000/µL.',
                plan: 'Terapi simtomatik, hidrasi adekuat, istirahat cukup, kontrol bila demam lebih dari tiga hari.',
                medicationCodes: ['92001267', '93010622'],
                consentNotes: 'Pasien menyetujui rencana terapi simtomatik dan edukasi tanda bahaya.',
            );

            $this->createCompletedVisit(
                patient: $patients['rizky'],
                admin: $admin,
                visitDate: $now->copy()->subDays(15)->setTime(10, 30),
                polyclinic: 'Poli Umum',
                doctor: 'dr. Nadia Kusuma',
                queueNumber: 'A-06',
                diagnosisCode: 'M54.5',
                procedureCode: '93.39',
                vitals: [126, 80, 36.4, 78, 16],
                subjective: 'Nyeri punggung bawah sejak dua minggu setelah mengangkat beban, menjalar ke bokong kanan.',
                objective: 'Nyeri tekan paravertebral lumbal L4-L5, provokasi nyeri saat fleksi, kekuatan motorik normal.',
                supporting: 'Pemeriksaan neurologis dalam batas normal; tidak ada indikasi red flag.',
                plan: 'Analgesik, kompres hangat, latihan peregangan, edukasi postur, fisioterapi bila belum membaik.',
                medicationCodes: ['92000535'],
                consentNotes: 'Pasien menyetujui terapi analgesik dan latihan fisik ringan.',
            );

            $this->createCompletedVisit(
                patient: $patients['dewi'],
                admin: $admin,
                visitDate: $now->copy()->subDays(20)->setTime(13, 20),
                polyclinic: 'Poli Penyakit Dalam',
                doctor: 'dr. Rangga Wibisono, Sp.PD',
                queueNumber: 'D-05',
                diagnosisCode: 'I10',
                procedureCode: '89.52',
                vitals: [152, 90, 36.6, 80, 18],
                subjective: 'Pasien kontrol hipertensi, mengaku sering pusing bila terlambat makan. Obat diminum tidak teratur.',
                objective: 'Keadaan umum baik, TD 152/90 mmHg, tidak ada murmur, paru bersih, edema tungkai negatif.',
                supporting: 'EKG irama sinus, tanpa depresi ST. Kreatinin 1,0 mg/dL.',
                plan: 'Amlodipine dilanjutkan, pemantauan tekanan darah rumah, edukasi diet rendah garam.',
                medicationCodes: ['93008205'],
                consentNotes: 'Pasien menyetujui rencana pemantauan dan terapi hipertensi.',
            );

            $this->createCompletedVisit(
                patient: $patients['ahmad'],
                admin: $admin,
                visitDate: $now->copy()->subDays(10)->setTime(9, 0),
                polyclinic: 'Poli Umum',
                doctor: 'dr. Fajar Ramadhan',
                queueNumber: 'A-09',
                diagnosisCode: 'J00',
                procedureCode: '89.07',
                vitals: [120, 76, 37.4, 88, 18],
                subjective: 'Pilek, bersin, dan hidung tersumbat sejak dua hari. Tidak ada demam tinggi atau sesak.',
                objective: 'Konjungtiva tidak anemis, mukosa hidung hiperemis, faring tidak hiperemis, paru vesikuler.',
                supporting: 'Tidak diperlukan pemeriksaan penunjang. Hidrasi dan istirahat dianjurkan.',
                plan: 'Terapi simtomatik, istirahat, isolasi mandiri ringan, kembali bila keluhan memberat.',
                medicationCodes: ['92001267', '93010622'],
                consentNotes: 'Pasien menyetujui eduksi dan terapi simtomatik.',
            );

            $this->createCompletedVisit(
                patient: $patients['maria'],
                admin: $admin,
                visitDate: $now->copy()->subDays(60)->setTime(11, 40),
                polyclinic: 'Poli Kandungan',
                doctor: 'dr. Endah Wulandari, Sp.OG',
                queueNumber: 'F-02',
                diagnosisCode: 'N94.6',
                procedureCode: '89.07',
                vitals: [116, 74, 36.5, 84, 18],
                subjective: 'Nyeri perut bagian bawah saat menstruasi, nyeri menjalar ke pinggang, membaik dengan kompres hangat.',
                objective: 'Abdomen lunak, nyeri tekan suprapubik ringan, tidak ada massa teraba.',
                supporting: 'USG transabdominal: uterus dan adneksa dalam batas normal, tidak ada kista.',
                plan: 'Analgesik saat nyeri, kompres hangat, edukasi siklus menstruasi, kontrol bila nyeri memberat.',
                medicationCodes: ['93006842'],
                consentNotes: 'Pasien menyetujui pemeriksaan USG dan terapi analgesik.',
            );

            $this->createCompletedVisit(
                patient: $patients['hendra'],
                admin: $admin,
                visitDate: $now->copy()->subDays(150)->setTime(14, 10),
                polyclinic: 'Poli Penyakit Dalam',
                doctor: 'dr. Anindya Prameswari, Sp.PD',
                queueNumber: 'D-07',
                diagnosisCode: 'I25.9',
                procedureCode: '89.52',
                vitals: [138, 84, 36.4, 74, 18],
                subjective: 'Pasien kontrol penyakit jantung iskemik kronis. Nyeri dada tidak ada, sesak saat aktivitas berat saja.',
                objective: 'Keadaan umum baik, TD 138/84 mmHg, bunyi jantung reguler, tidak ada ronki.',
                supporting: 'EKG irama sinus, gelombang Q patologis inferior. LDL 118 mg/dL.',
                plan: 'Status quo terapi, diet rendah lemak, aktivitas sesuai toleransi, kontrol enam bulan.',
                medicationCodes: ['93008205'],
                consentNotes: 'Pasien memahami rencana kontrol dan kepatuhan obat.',
            );

            $this->createCompletedVisit(
                patient: $patients['nia'],
                admin: $admin,
                visitDate: $now->copy()->subDays(35)->setTime(10, 45),
                polyclinic: 'Poli Kandungan',
                doctor: 'dr. Endah Wulandari, Sp.OG',
                queueNumber: 'F-03',
                diagnosisCode: 'N30.0',
                procedureCode: '90.59',
                vitals: [120, 78, 37.9, 94, 20],
                subjective: 'Nyeri saat berkemih dan anyang-anyangan sejak tiga hari, tidak ada demam.',
                objective: 'Nyeri tekan suprapubik ringan, tidak ada nyeri ketok kostovertebra.',
                supporting: 'Urinalisis: leukosit 25-30/LPB, nitrit positif, eritrosit 3-5/LPB.',
                plan: 'Antibiotik sesuai kultur, hidrasi, edukasi higiene genital, kontrol bila keluhan menetap.',
                medicationCodes: ['93001535'],
                consentNotes: 'Pasien menyetujui pemeriksaan urin dan terapi antibiotik.',
            );

            $this->createCompletedVisit(
                patient: $patients['bagus'],
                admin: $admin,
                visitDate: $now->copy()->subDays(25)->setTime(9, 25),
                polyclinic: 'Poli Anak',
                doctor: 'dr. Bimo Aditya, Sp.A',
                queueNumber: 'C-06',
                diagnosisCode: 'J45.9',
                procedureCode: '93.94',
                vitals: [104, 66, 37.2, 108, 24],
                subjective: 'Anak batuk berulang dan mengi sejak tiga hari, memberat malam hari. Riwayat asma pada ayah.',
                objective: 'Keadaan umum baik, retraksi ringan, wheezing ekspirasi, SpO2 97%.',
                supporting: 'Foto toraks: hiperinflasi ringan tanpa infiltrat. Saturasi membaik setelah nebulisasi.',
                plan: 'Nebulisasi salbutamol, edukasi menghindari pemicu, kontrol poliklinik anak satu minggu.',
                medicationCodes: ['93001483'],
                consentNotes: 'Orang tua menyetujui tindakan nebulisasi dan terapi lanjutan.',
            );

            $this->createCompletedVisit(
                patient: $patients['larasati'],
                admin: $admin,
                visitDate: $now->copy()->subDays(5)->setTime(8, 35),
                polyclinic: 'Poli Anak',
                doctor: 'dr. Citra Lestari, Sp.A',
                queueNumber: 'C-02',
                diagnosisCode: 'R50.9',
                procedureCode: '89.07',
                vitals: [98, 62, 38.5, 116, 24],
                subjective: 'Demam sejak dua hari, rewel, nafsu makan menurun, tidak ada kejang.',
                objective: 'Keadaan umum tampak sakit sedang, faring hiperemis, tidak ada ruam, turgor kulit baik.',
                supporting: 'Darah lengkap: leukosit 9.100/µL, trombosit 210.000/µL, hematokrit 34%.',
                plan: 'Antipiretik sesuai berat badan, hidrasi, kompres hangat, edukasi tanda bahaya, kontrol dua hari.',
                medicationCodes: ['92000511'],
                consentNotes: 'Orang tua menyetujui pemeriksaan dan terapi antipiretik.',
            );
        });
    }

    private function seedDoctorAccounts(): void
    {
        $password = (string) config('clinic.demo.doctor.password', 'dokter123');

        foreach (app(ClinicCatalog::class)->doctors() as $doctor) {
            User::create([
                'nik' => null,
                'username' => $doctor['username'],
                'password_hash' => $password,
                'full_name' => $doctor['name'],
                'role' => User::ROLE_DOKTER,
                'sip_number' => $doctor['sip_number'],
                'str_number' => $doctor['str_number'],
                'is_password_set' => true,
            ]);
        }
    }

    /**
     * @return array<string, Patient>
     */
    private function seedPatients(): array
    {
        $records = [
            ['siti', '3171015803660001', 'Siti Rahmawati', '1966-03-18', '081234567801', 'Alergi penisilin, riwayat ruam setelah amoksisilin.', true],
            ['budi', '3171011207750002', 'Budi Santoso', '1975-07-12', '081234567802', null, true],
            ['ayu', '3171014511920003', 'Ayu Lestari', '1992-11-05', '081234567803', 'Alergi makanan laut (udang).', true],
            ['rizky', '3171012302880004', 'Rizky Pratama', '1988-02-23', '081234567804', 'Alergi NSAID, gunakan parasetamol.', true],
            ['dewi', '3171015409580005', 'Dewi Anggraini', '1958-09-14', '081234567805', null, true],
            ['ahmad', '3171013006010006', 'Ahmad Fauzi', '2001-06-30', '081234567806', null, true],
            ['ratna', '3171015704830007', 'Ratna Sari', '1983-04-17', '081234567807', 'Alergi sulfonamida.', true],
            ['maria', '3171014812790008', 'Maria Fransiska', '1979-12-08', '081234567808', 'Alergi lateks ringan.', false],
            ['hendra', '3171012501690009', 'Hendra Wijaya', '1969-01-25', '081234567809', null, false],
            ['nia', '3171015908950010', 'Nia Kurniawati', '1995-08-19', '081234567810', null, false],
            ['bagus', '3171011003150011', 'Bagus Setiawan', '2015-03-10', '081234567811', 'Riwayat alergi debu rumah.', false],
            ['larasati', '3171014210210012', 'Larasati Putri', '2021-10-02', '081234567812', null, false],
        ];

        $patients = [];

        foreach ($records as [$key, $nik, $name, $birthDate, $phone, $allergy, $isActive]) {
            $patient = Patient::create([
                'nik' => $nik,
                'full_name' => $name,
                'birth_date' => $birthDate,
                'phone_number' => $phone,
                'allergy_notes' => $allergy,
            ]);

            User::create([
                'nik' => $nik,
                'username' => null,
                'password_hash' => $isActive ? 'pasien123' : null,
                'full_name' => $name,
                'role' => User::ROLE_PASIEN,
                'is_password_set' => $isActive,
            ]);

            $patients[$key] = $patient;
        }

        return $patients;
    }

    private function createTodayAppointment(
        Patient $patient,
        User $admin,
        string $polyclinic,
        string $doctor,
        string $queueNumber,
        string $status,
        CarbonInterface $createdAt,
    ): Appointment {
        $appointment = Appointment::create([
            'patient_id' => $patient->patient_id,
            'queue_number' => $queueNumber,
            'polyclinic_name' => $polyclinic,
            'doctor_name' => $doctor,
            'status' => $status,
            'visit_date' => today(),
        ]);

        $appointment->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->saveQuietly();

        $this->recordAudit(
            $admin,
            AuditLog::ACTION_CREATE_APPOINTMENT,
            'appointment:'.$appointment->appointment_id,
            $createdAt,
        );

        if ($status === Appointment::STATUS_CANCELLED) {
            $this->recordAudit(
                $admin,
                AuditLog::ACTION_CANCEL_QUEUE,
                'appointment:'.$appointment->appointment_id,
                $createdAt->copy()->addMinutes(20),
            );
        }

        return $appointment;
    }

    /**
     * @param  array{0: int, 1: int, 2: float, 3: int, 4: int}  $vitals
     * @param  array<int, string>  $medicationCodes
     */
    private function createCompletedVisit(
        Patient $patient,
        User $admin,
        CarbonInterface $visitDate,
        string $polyclinic,
        string $doctor,
        string $queueNumber,
        string $diagnosisCode,
        string $procedureCode,
        array $vitals,
        string $subjective,
        string $objective,
        string $supporting,
        string $plan,
        array $medicationCodes,
        string $consentNotes,
    ): Appointment {
        $diagnoses = config('icd10', []);
        $procedures = config('icd9', []);
        $doctorUser = User::query()
            ->where('full_name', $doctor)
            ->where('role', User::ROLE_DOKTER)
            ->firstOrFail();

        $appointment = Appointment::create([
            'patient_id' => $patient->patient_id,
            'queue_number' => $queueNumber,
            'polyclinic_name' => $polyclinic,
            'doctor_name' => $doctor,
            'status' => Appointment::STATUS_COMPLETED,
            'visit_date' => $visitDate->toDateString(),
        ]);

        $appointment->forceFill([
            'created_at' => $visitDate,
            'updated_at' => $visitDate,
        ])->saveQuietly();

        $encounter = Encounter::create([
            'appointment_id' => $appointment->appointment_id,
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctorUser->user_id,
            'systolic_bp' => $vitals[0],
            'diastolic_bp' => $vitals[1],
            'temperature' => $vitals[2],
            'pulse_rate' => $vitals[3],
            'respiratory_rate' => $vitals[4],
        ]);

        $record = MedicalRecord::create([
            'encounter_id' => $encounter->encounter_id,
            'patient_id' => $patient->patient_id,
            'doctor_id' => $doctorUser->user_id,
            'subjective_notes' => $subjective,
            'objective_notes' => $objective,
            'icd10_code' => $diagnosisCode,
            'icd10_description' => $diagnoses[$diagnosisCode],
            'icd9_code' => $procedureCode,
            'icd9_description' => $procedures[$procedureCode],
            'supporting_exam_notes' => $supporting,
            'consent_given' => true,
            'consent_notes' => $consentNotes,
            'plan_notes' => $plan,
            'doctor_signature' => $doctor,
        ]);

        $record->forceFill([
            'created_at' => $visitDate->copy()->addHour(),
            'updated_at' => $visitDate->copy()->addHour(),
        ])->saveQuietly();

        $medications = collect(config('kfa.medications', []))->keyBy('code');

        foreach ($medicationCodes as $code) {
            $medication = $medications->get($code);

            if (! is_array($medication)) {
                continue;
            }

            $prescription = Prescription::create([
                'record_id' => $record->record_id,
                'medication_kfa_code' => $medication['code'],
                'medication_name' => $medication['name'],
                'dosage' => $medication['default_dosage'],
                'instruction_schedule' => $medication['default_instruction'],
            ]);

            $prescription->forceFill([
                'created_at' => $visitDate->copy()->addHour(),
                'updated_at' => $visitDate->copy()->addHour(),
            ])->saveQuietly();
        }

        $this->recordAudit(
            $admin,
            AuditLog::ACTION_CREATE_APPOINTMENT,
            'appointment:'.$appointment->appointment_id,
            $visitDate,
        );

        $this->recordAudit(
            $doctorUser,
            AuditLog::ACTION_CREATE_RME,
            'record:'.$record->record_id,
            $visitDate->copy()->addHour(),
        );

        return $appointment;
    }

    private function recordAudit(
        User $admin,
        string $actionType,
        string $targetResource,
        CarbonInterface $createdAt,
    ): void {
        AuditLog::create([
            'user_id' => $admin->user_id,
            'action_type' => $actionType,
            'target_resource' => $targetResource,
            'ip_address' => '127.0.0.1',
            'created_at' => $createdAt,
        ]);
    }
}
