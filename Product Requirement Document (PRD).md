# Product Requirement Document (PRD): SIMRS "RME-Nusantara" v1.2

Dokumen ini menyelaraskan PRD lama dengan implementasi aktual aplikasi. Spesifikasi lengkap v1.2 ada di `../Product Requirement Document (PRD) v.1.2.txt`. Versi sebelum v1.2 hanya memiliki dua peran (ADMIN, PASIEN) dan memberi akses RME kepada admin; hal itu sudah tidak berlaku.

## 1. Pendahuluan & Ringkasan Eksekutif

### 1.1 Latar Belakang & Visi Produk

RME-Nusantara adalah platform SIMRS web ber-aksesibilitas tinggi (cross-generational design) yang menyederhanakan alur menjadi tiga peran: Admin/Staf, Dokter, dan Pasien/Keluarga. Dokter berfokus pada keputusan klinis, pengisian RME/SOAP, E-Resep, informed consent, rujukan, dan tanda tangan elektronik. Staf mengelola pendaftaran, antrean fisik, reset akun, manajemen pengguna, dan audit read-only tanpa mengakses data diagnosis. Pasien memantau antrean, melihat riwayat, mengunduh resume PDF, dan menampilkan paspor QR.

Seluruh antarmuka 100% responsif untuk mobile, tablet, dan desktop, dengan ukuran font hingga 200% dan target sentuh minimal 48–60 px untuk lansia serta remaja pembantu keluarga.

### 1.2 Kepatuhan Regulasi

- **Permenkes 24/2022**: 10 bidang data medis wajib, kerahasiaan data medis, resume medis satu halaman, dan informed consent.
- **UU 27/2022 (UU PDP)**: RBAC tiga peran, least privilege, dan audit trail INSERT-only.
- **UU ITE**: Tanda Tangan Elektronik dokter berbasis SIP/STR yang ditampilkan pada RME, PDF, dan halaman verifikasi.
- **SatuSehat Kemenkes (HL7 FHIR R4)**: Bundle dokumen berisi Patient, Practitioner, Encounter, Condition, MedicationRequest, ServiceRequest, Consent, AllergyIntolerance, dan Composition.

## 2. Arsitektur Sistem & Stack Teknologi

| Komponen | Versi terverifikasi | Peran |
| --- | --- | --- |
| PHP | ^8.3 | Runtime aplikasi |
| Laravel | ^13.17 (terpasang 13.45) | Routing, auth session, middleware RBAC, Eloquent |
| Inertia Laravel / adapter React | 3.8 / 2.3 | Penghubung controller ke komponen React tanpa REST terpisah |
| React / Tailwind CSS / Framer Motion | 18.3 / 3.4 / 10.18 | UI responsif dan animasi |
| Vite | 8 | Bundler aset frontend (`npm run build`) |
| SQLite | 3 (`database/database.sqlite`) | Database berkas tunggal + trigger audit imutabel |
| Laravel Reverb / Echo / pusher-js | 1.15 / 2.6 / 8.6 | WebSocket real-time + fallback polling |
| barryvdh/laravel-dompdf | 3.1 | PDF resume medis satu halaman |
| bacon/bacon-qr-code | 3.1 | Paspor QR verifikasi resume |
| PHPUnit | 12.5 | Test feature/unit |

Konfigurasi lingkungan: `.env` memakai `BROADCAST_CONNECTION=reverb` dengan `REVERB_*`/`VITE_REVERB_*`; `phpunit.xml` mengganti broadcaster menjadi `null` agar test tidak membutuhkan server WebSocket. Siaran real-time aktif hanya jika `php artisan reverb:start` dijalankan.

## 3. Manajemen Peran & Hak Akses (RBAC 3-Role)

| Modul | Admin/Staf | Dokter | Pasien | Catatan |
| --- | --- | --- | --- | --- |
| Login | `/admin/login` | `/dokter/login` | `/pasien/login` | Sesi dan pintu masuk terpisah |
| Pendaftaran pasien | ✅ | ❌ | ❌ | `/admin/pendaftaran`, autocomplete NIK/no RM |
| Buat & batalkan antrean | ✅ | ❌ | Lihat tiket | Dokter yang memanggil ke ruang periksa |
| Panggil / panggil ulang / terlewat | ❌ | ✅ | Notifikasi real-time | Maksimal 3 panggilan sebelum `SKIPPED` |
| Input & edit RME | ❌ | ✅ | ❌ | Hanya dokter pemilik encounter/record |
| E-Resep KFA & alert alergi | ❌ | ✅ | Lihat etiket jadwal | `patients.allergy_notes` vs grup KFA |
| Informed consent & SIP/STR | ❌ | ✅ | TTD pasien | Tersimpan di `informed_consents` |
| Rujukan internal/eksternal | ❌ | ✅ | Lihat di riwayat | Internal membuat antrean poli tujuan |
| Reset password pasien | ✅ | ❌ | Aktivasi mandiri | Verifikasi e-KTP fisik di loket |
| Audit log | ✅ read-only | Terbatas pada RME sendiri | ❌ | Trigger menolak UPDATE/DELETE |
| PDF resume | ❌ | ✅ stream | ✅ preview/unduh | QR verifikasi publik |
| Break-glass & no-show | ❌ | ✅ | ❌ | Alasan wajib 10–500 karakter |
| Manajemen pengguna & profil | ✅ | Profil tampilan | ✅ profil own | `/admin/pengguna`, `/admin/pengaturan`, `/pasien/profil` |

## 4. Spesifikasi Halaman & Alur Kerja

### 4.1 Admin/Staf

1. **`/admin/login`** — username/password, kredensial demo `admin` / `admin`.
2. **`/admin/dashboard`** — statistik (total pasien, kunjungan hari ini, menunggu, RME selesai), tabel antrean, formulir pendaftaran, reset password, dan aksi batal. Tidak ada tombol panggil maupun Buka RME.
3. **Modal pendaftaran** — NIK, nama, tanggal lahir, telepon, poli, dan dokter tujuan; pasien baru otomatis mendapat akun portal dengan `is_password_set = false`.
4. **Reset password** — mengosongkan `password_hash` dan menandai akun perlu aktivasi ulang; aksi tercatat di audit.
5. **`/admin/pengguna` dan `/admin/audit`** — tab staf/pasien, aktif/nonaktif staf (akun sendiri dan admin terakhir tidak bisa dinonaktifkan), serta tabel audit trail read-only.
6. **`/admin/pengaturan`** — profil dan kata sandi admin sendiri.

### 4.2 Dokter

1. **`/dokter/login`** — username/password; kredensial demo `dr.fajar` / `dokter123`. Sepuluh akun dokter dari `config/clinic.php` dibuat migrasi v1.2 dengan SIP/STR.
2. **`/dokter/dashboard`** — profil + SIP/STR, statistik harian, antrean poli sendiri, aksi panggil berikutnya, panggil ulang, terlewat, dan mulai periksa; fallback reload 20 detik.
3. **`/dokter/rme/{encounter}`** — SOAP, TTV, pemeriksaan penunjang, ICD-10/ICD-9, resep KFA, informed consent canvas untuk kode ICD-9 berisiko, rujukan, riwayat pasien, audit terbatas, dan TTE. Shortcut Ctrl+S.
4. **`/dokter/riwayat`** — daftar kunjungan selesai milik dokter, edit RME, tautan PDF dan FHIR JSON.
5. **`/dokter/break-glass`** — cari pasien terdaftar, isi alasan 10–500 karakter, buka/ reuse kunjungan IGD `IGD-xx`, audit `BREAK_GLASS`.

### 4.3 Pasien

1. **`/pasien/login`** — NIK 16 digit + password mandiri; akun belum aktif dialihkan ke aktivasi.
2. **`/pasien/aktivasi`** — verifikasi NIK + tanggal lahir, buat password baru, auto-login.
3. **`/pasien/dashboard`** — tiket antrean besar, penanda darurat, jumlah panggilan, timeline riwayat, unduh PDF, paspor QR; real-time via Echo + fallback 15 detik dan pesan khusus untuk `SKIPPED`.
4. **`/pasien/pdf-preview`** — pratinjau dan unduh PDF satu halaman.
5. **`/pasien/riwayat`** — riwayat kunjungan dengan diagnosis, tindakan, obat, dan rujukan.
6. **`/pasien/paspor-qr`** — QR dari URL bertanda tangan `/verifikasi/resume/{record}` yang berlaku 90 hari.
7. **`/pasien/profil`** — data diri dan kata sandi sendiri.

### 4.4 Publik

- **`/layar-antrean`** — layar TV ruang tunggu; Echo `public-queue-display`, fallback polling 5 detik, TTS bila browser mendukung.
- **`/verifikasi/resume/{record}`** — halaman verifikasi QR bertanda tangan: identitas tersamarkan, dokter + SIP/STR, diagnosis, rujukan, jumlah consent, dan waktu penandatanganan.

## 5. Mesin State Antrean

```
ADMIN daftar ──► WAITING ──► (dokter panggil) IN_PROGRESS ──► (simpan RME) COMPLETED
                    │              │
                    │              └─ 3x panggil, tidak hadir ──► SKIPPED
                    └─ (admin batal) ──► CANCELLED
```

`QueueWorkflowService` menjadi satu titik transisi: memastikan dokter aktif, antrean hari ini dan kepemilikan dokter, menambah `call_count`, mengisi `called_at`, lalu memancarkan `App\Events\QueueStatusUpdated` (`queue.updated`) ke `patient-queue.{nik}` dan `public-queue-display`. Panel pasien/layar memuat ulang props Inertia saat menerima event; polling dipakai sebagai fallback bila Echo tidak tersedia.

## 6. Modul Kepatuhan Medis

- **TTE**: `users.sip_number` dan `users.str_number` di-backfill dari konfigurasi; `medical_records.doctor_signature` berisi nama dokter; SIP/STR tampil di form, PDF, FHIR `Practitioner`, dan verifikasi publik.
- **Informed consent**: kode ICD-9 berisiko memunculkan canvas tanda tangan; data per prosedur tersimpan di `informed_consents` dan dipetakan ke FHIR `Consent`.
- **Allergy alert**: `AllergyAlertService` mencocokkan `patients.allergy_notes` dengan grup alergi KFA sehingga peringatan Amber muncul di form RME.
- **Rujukan**: `NONE`/`INTERN`/`EXTERNAL`; rujukan internal membuat antrean `WAITING` ke poli tujuan bila belum ada antrean aktif, dicatat sebagai `CREATE_REFERRAL`, dan dipetakan ke FHIR `ServiceRequest`.
- **Break-glass**: alasan wajib tercatat di `audit_logs.reason` bersama aksi `BREAK_GLASS`.
- **FHIR R4**: `/dokter/rme/{record}/fhir` menghasilkan Bundle `document` berisi Composition, Patient, Practitioner, Encounter, Condition, MedicationRequest, ServiceRequest, Consent, dan narasi SOAP; akses hanya untuk dokter pemilik rekam.

## 7. Desain Basis Data (SQLite)

Migrasi v1.2 bersifat aditif dan sudah diuji pada salinan database demo: tidak ada baris yang dihapus, `no_rm` dan kepemilikan dokter di-backfill, dan trigger audit dipertahankan.

```sql
users(
  user_id PK, nik UNIQUE, username UNIQUE, password_hash,
  full_name, role CHECK(role IN ('ADMIN','DOKTER','PASIEN')) DEFAULT 'PASIEN',
  sip_number, str_number, is_password_set, is_active, created_at, updated_at
)

patients(
  patient_id PK, nik UNIQUE, no_rm UNIQUE, -- RM-{tahun}-{id 6 digit}
  full_name, birth_date, phone_number, allergy_notes, created_at, updated_at
)

appointments(
  appointment_id PK, patient_id FK, queue_number, polyclinic_name, doctor_name,
  status CHECK(status IN ('WAITING','IN_PROGRESS','COMPLETED','SKIPPED','CANCELLED')) DEFAULT 'WAITING',
  call_count DEFAULT 0, is_emergency DEFAULT 0, called_at, visit_date,
  created_at, updated_at,
  INDEX (doctor_name, visit_date, status)
)

encounters(
  encounter_id PK, appointment_id FK, patient_id FK,
  doctor_id FK users NULL ON DELETE SET NULL,
  systolic_bp, diastolic_bp, temperature, pulse_rate, respiratory_rate,
  created_at, updated_at
)

medical_records(
  record_id PK, encounter_id FK, patient_id FK,
  doctor_id FK users NULL ON DELETE SET NULL,
  subjective_notes, objective_notes, icd10_code, icd10_description,
  icd9_code, icd9_description, supporting_exam_notes,
  consent_given, consent_notes, plan_notes,
  referral_type DEFAULT 'NONE', referral_target, doctor_signature,
  created_at, updated_at
)

prescriptions(
  prescription_id PK, record_id FK, medication_kfa_code,
  medication_name, dosage, instruction_schedule, created_at
)

informed_consents(
  consent_id PK, encounter_id FK ON DELETE CASCADE, patient_id FK ON DELETE CASCADE,
  procedure_icd9_code, procedure_name, patient_signature_data, is_agreed,
  created_at, updated_at, INDEX (patient_id, created_at)
)

audit_logs(
  log_id PK, user_id FK, action_type, target_resource, reason,
  ip_address, created_at
)
```

Trigger `audit_logs_prevent_update` dan `audit_logs_prevent_delete` menolak perubahan atau penghapusan baris audit langsung dari SQL, melengkapi perlindungan pada level Eloquent.

## 8. Desain UI/UX & Aksesibilitas

- Palet: Off-White Slate `#F8FAFC` (40%), Deep Clinical Blue `#005A9C` (30%), Hygiene Teal `#008B8B` (20%), Slate Dark `#0F172A` (10%); aksen Amber `#D97706` untuk peringatan dan Forest Green `#15803D` untuk status selesai.
- Mobile (360–640 px): satu kolom, navigasi bawah melayang, kartu pengganti tabel, target sentuh besar.
- Tablet (641–1024 px): split view antrean/form atau ringkasan.
- Desktop (≥1025 px): dashboard multi-kolom dengan tabel padat, pencarian, dan shortcut keyboard (Ctrl+S di form RME).

## 9. Data Demo & Verifikasi Implementasi

Kredensial demo dari `config/clinic.php`:

| Peran | Lokasi masuk | Kredensial |
| --- | --- | --- |
| Admin | `/admin/login` | `admin` / `admin` |
| Dokter | `/dokter/login` | `dr.fajar` / `dokter123` |
| Pasien | `/pasien/login` | NIK `3171015803660001` / `pasien123` |

Verifikasi terakhir: `php artisan test --compact` → 43 test, 361 assertion lulus; `npm run build` berhasil; `vendor/bin/pint --dirty --format agent` bersih; migrasi v1.2 dijalankan sukses pada salinan `database/database.sqlite` dengan seluruh data lama, 10 akun dokter, `no_rm`, kepemilikan encounter/record, dan trigger audit tetap utuh.
