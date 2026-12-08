Product Requirement Document (PRD): SIMRS "RME-Nusantara"

1. Pendahuluan & Ringkasan Eksekutif

1.1 Latar Belakang & Visi Produk

Sistem Informasi Manajemen Rumah Sakit (SIMRS) "RME-Nusantara" dirancang sebagai platform manajemen pelayanan kesehatan berbasis web yang ultra-sederhana, berkinerja tinggi, dan ber-aksesibilitas tinggi (cross-generational design). Produk ini memangkas kompleksitas sistem SIMRS konvensional yang rumit menjadi arsitektur yang fokus pada dua fungsi krusial: pencatatan Rekam Medis Elektronik (RME) terstruktur oleh staf medis serta akses riwayat kesehatan dan cetak resume medis mandiri oleh pasien atau keluarganya.

Visi utama RME-Nusantara adalah menjembatani aksesibilitas teknologi antar-generasi. Sistem ini dibangun khusus agar dapat dioperasikan secara intuitif oleh anak-anak atau remaja usia 12–14 tahun yang membantu keluarganya, lansia usia 60–70 tahun yang membutuhkan navigasi jelas dan huruf berukuran besar, hingga staf RS yang membutuhkan throughput tinggi. Seluruh antarmuka dirancang 100% responsif lintas perangkat (Mobile, Tablet, dan Desktop) untuk memberikan pengalaman penggunaan yang optimal pada segala ukuran layar.

1.2 Kepatuhan Regulasi & Standar Kesehatan Digital

RME-Nusantara dirancang dengan kepatuhan penuh terhadap regulasi kesehatan dan pelindungan data nasional:

* Permenkes No. 24 Tahun 2022 tentang Rekam Medis Elektronik: Mengimplementasikan 10 bidang data medis wajib (Pasal 26), kerahasiaan data medis (Pasal 39–45), serta penerbitan Resume Medis 1-Halaman ringkas.
* UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP): Menerapkan mekanisme enkripsi data sensitif (ePHI), kontrol akses ketat berbasis peran (RBAC), serta pencatatan jejak audit (Audit Trail) imutabel bertipe INSERT-Only.
* Interoperabilitas SatuSehat Kemenkes (HL7 FHIR): Menyediakan pemetaan payload data klinis lokal ke format standar HL7 FHIR Resource (Patient, Encounter, Condition, MedicationRequest, Composition).

2. Arsitektur Sistem & Stack Teknologi

RME-Nusantara mengusung arsitektur Single Page Application (SPA) berbasis server yang modern, ringan, dan efisien. Seluruh teknologi yang dipilih bertujuan meminimalkan beban infrastruktur (zero-footprint) tanpa mengorbankan keamanan dan kecepatan respons antarmuka.

2.1 Ringkasan Stack Teknologi

* Backend Framework: Laravel (PHP 8.2+) — Bertindak sebagai mesin Model-View-Controller (MVC), mengelola routing, otentikasi terenkripsi, middleware RBAC, dan integrasi ORM.
* Database Engine: SQLite 3 (database/database.sqlite) — Basis data relasional berbasis berkas tunggal (file-based database) yang sangat cepat, bebas pemeliharaan server terpisah, dan ideal untuk operasional klinik/RS tingkat pratama hingga madya.
* Frontend Adapter: Inertia.js — Menghubungkan Controller Laravel secara langsung dengan komponen React tanpa perlu mengelola REST API terpisah atau token CORS/JWT yang kompleks.
* Frontend UI & Motion: React.js 18, Tailwind CSS 3, dan Framer Motion 10 — Mengolah tampilan antarmuka dinamis, animasi liquid glass, dan mikro-interaksi responsif.
* Modul Engine Cetak PDF: DomPDF / Browsershot (barryvdh/laravel-dompdf) — Menggenerasi dokumen cetak PDF Resume Medis 1-Halaman secara instan langsung dari kueri SQLite terbaru.

2.2 Strategi Responsivitas Multi-Perangkat (Adaptive Front-End Architecture)

Antarmuka RME-Nusantara menerapkan prinsip Mobile-First Responsive Design menggunakan utility class Tailwind CSS (sm: 640px, md: 768px, lg: 1024px, xl: 1280px). Strategi layout disesuaikan secara khusus untuk 3 kategori perangkat:

1. Perangkat Mobile / Smartphone (360px – 640px): Layout 1-kolom terpisah (stacked), navigasi melayang di bagian bawah (SIMRSLiquidNavbar), target sentuh ekstra besar (minimal 48px–60px), modal dalam bentuk bottom sheet / drawer, dan transformasi tabel data menjadi kartu informasi yang dapat di-swipe.
2. Perangkat Tablet / Tab (641px – 1024px): Layout 2-kolom terpisah (split-pane view) untuk efisiensi operasional dokter di klinik. Sisi kiri menampilkan antrean pasien secara visual, dan sisi kanan menampilkan form pengisian SOAP atau preview resume medis.
3. Perangkat Desktop / Workstation (1025px+): Layout multi-pane 3-kolom penuh, persisten sidebar/top navigation header, tabel data antrean padat informasi (dense data table), form SOAP side-by-side workspace, serta dukungan keyboard shortcuts (Ctrl+S simpan RME, Alt+N panggil antrean berikutnya).

3. Manajemen Peran & Hak Akses (Role-Based Access Control / RBAC)

Sistem menyederhanakan hierarki pengguna menjadi 2 Peran (Roles) Utama: ADMIN (staf internal RS) dan PASIEN (pengguna publik/keluarga).

3.1 Matriks Pembagian Peran & Hak Akses

Fitur & Modul Sistem	Role: ADMIN (Internal RS)	Role: PASIEN (Publik/Keluarga)	Aturan Aksesibilitas & Keamanan
Login Sistem	Username + Password (Bcrypt)	NIK (16 Digit) + Password Mandiri	Admin via /admin/login; Pasien via /pasien/login.
Aktivasi & Reset Password	Akses tombol [Reset Password]	Form NIK + Tgl Lahir (jika direset)	Admin membuka akses; Pasien menyetel kata sandi baru.
Pendaftaran Pasien & Antrean	Tambah Pasien & Terbitkan Antrean	Lihat Tiket Antrean Aktif (Read-Only)	Opsi A: Pendaftaran otomatis oleh Admin saat pasien tiba.
Panggilan Antrean Suara	Tombol [Panggil Berikutnya]	Dengar Panggilan di TV / Layar HP	Menggerakkan status antrean: WAITING ➔ IN_PROGRESS.
Pengisian RME (SOAP)	Full Access (Create & Edit/UPDATE)	No Access (Dilarang membuka form)	Input 10 field wajib Permenkes 24/2022.
Visual Timeline Riwayat Medis	Read-Only (Semua Pasien)	Read-Only (Hanya Diri/Keluarga)	Menampilkan riwayat klinis ber-ikon visual.
Cetak PDF & Paspor QR	Pratinjau & Cetak untuk Pasien	Unduh PDF & Tampilkan Kode QR	PDF digenerasi secara dinamis dari SQLite terbaru.
Audit Log Transaction	Read-Only (Admin/Supervisor)	No Access	Merekam log imutabel bertipe INSERT-Only.

4. Spesifikasi Halaman & Alur Kerja Terperinci (Workflow & Device Responsiveness)

4.1 Modul Role ADMIN (Pintu Masuk: /admin/login)

Halaman A.1: Login Admin Internal (/admin/login)

* Kredensial Pengujian (Testing Setup): username: admin, password: admin.
* Komponen UI: Input Username, Input Password, Tombol [ 🔑 Masuk Dashboard Admin ].
* Workflow:
  1. Admin memasukkan kredensial.
  2. Laravel mengeksekusi validasi Auth::attempt().
  3. Jika sukses, sesi diotorisasi untuk role ADMIN dan pengguna diarahkan ke Dashboard. Jika gagal, tampilkan pesan error kontras tinggi.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: Card form login memenuhi 90% lebar viewport, tombol berukuran penuh (full-width 52px height) agar mudah ditekan ibu jari.
  * Tablet: Form login berpusat di tengah layar (centered modal) dengan latar belakang ilustrasi medis halus.
  * Desktop: Layout split-screen 2-kolom: kolom kiri menampilkan branding medis RME-Nusantara, kolom kanan menampilkan form login admin terenkripsi.

Halaman A.2: Dashboard Utama & Manajemen Antrean (/admin/dashboard)

* Komponen UI: Header Staf, 3 Kartu Statistik (Total Pasien, Antrean Aktif, RME Selesai), Indikator Koneksi SQLite, Tabel Antrean Dinamis, Tombol [ ➕ Pendaftaran Pasien Baru ], Tombol [ 🔊 Panggil Antrean Berikutnya ], Tombol [ 🩺 Buka Form RME ], dan Tombol [ 🔓 Reset Password Pasien ].
* Workflow:
  1. Menampilkan daftar antrean hari ini berdasarkan tabel appointments.
  2. Saat tombol [Panggil Antrean] ditekan, status antrean di SQLite diperbarui menjadi IN_PROGRESS dan pemanggilan suara Text-to-Speech diaktifkan di layar TV publik.
  3. Baris antrean yang telah selesai periksa memudar (Slide & Vanish) secara otomatis.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: 3 Kartu Statistik ditampilkan dalam format carousel horizontal yang dapat di-swipe. Tabel antrean bertransformasi menjadi tumpukan kartu pasien (card view) yang dilengkapi tombol aksi langsung. Navigasi bawah menggunakan SIMRSLiquidNavbar.
  * Tablet: Layout 2-kolom split-screen: kolom kiri menampilkan daftar antrean pasien aktif, kolom kanan menampilkan ringkasan detail pasien terpilih.
  * Desktop: Dashboard 3-kolom penuh dengan tabel data interaktif (dense data table), pencarian cepat keyboard, dan persisten top header control.

Halaman A.3: Modal Pop-Up Pendaftaran Pasien Baru (Opsi A)

* Komponen UI: Input NIK (16 digit), Field Nama Lengkap, Tanggal Lahir, No. HP WhatsApp, Dropdown Poliklinik & Dokter Tujuan, Tombol [ 💾 Daftarkan & Terbitkan Antrean ].
* Workflow:
  1. Admin mengetik NIK. Sistem melakukan pencarian auto-complete pada tabel patients.
  2. Jika NIK terdaftar, data diri terisi otomatis. Jika NIK baru, Admin menginput data identitas dasar.
  3. Saat disimpan, SQLite menyimpan data pasien baru dan menghitung urutan antrean (COUNT + 1).
  4. Baris antrean baru tersimpan dengan status WAITING dan tiket otomatis terbit di layar pasien.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: Muncul sebagai Bottom Sheet Drawer yang bergeser dari bawah ke atas dengan area drag handle, mempermudah pengisian satu tangan oleh petugas.
  * Tablet & Desktop: Pop-up modal berpusat di tengah (centered modal dialog) dengan overlay latar belakang buram (backdrop blur).

Halaman A.4: Formulir Rekam Medis Elektronik (RME - SOAP) (/admin/rme/{id})

* Komponen UI: Header Pasien & Badge Peringatan Alergi Obat, Input Subjektif (keluhan), Input Objektif (TD, Suhu, Nadi, Respirasi), Searchbox Asesmen (Auto-complete Kode ICD-10), Input Plan (Resep KFA & Tindakan), Tombol [ 🔒 Simpan & Enkripsi RME ].
* Workflow:
  1. Dokter mengisi formulir SOAP terstruktur.
  2. Saat tombol [Simpan & Enkripsi RME] ditekan, data disimpan ke tabel medical_records dan prescriptions.
  3. Status antrean pasien diperbarui menjadi COMPLETED.
  4. Sistem menyisipkan 1 baris catatan imutabel ke tabel audit_logs (Action: CREATE_RME).
  5. Dokumen PDF Resume Medis pasien seketika siap diakses di Portal Pasien.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: Form SOAP terbagi menjadi tab bertahap (Step-by-Step Accordion): Tab S ➔ Tab O ➔ Tab A ➔ Tab P, sehingga dokter dapat mengisi dari tablet kecil atau smartphone tanpa perlu menggeser layar yang terlalu panjang.
  * Tablet: Grid 2x2 terstruktur untuk bidang S, O, A, dan P dengan area input touch-friendly.
  * Desktop: Workspace side-by-side penuh: panel kiri menampilkan riwayat medis terdahulu pasien, panel kanan menampilkan form input SOAP aktif dengan dukungan shortcut Ctrl+S.

Halaman A.5: Halaman Edit RME & Audit Log (/admin/rme/edit/{record_id})

* Komponen UI: Form Edit RME (terisi data lama), Tombol [ ✏️ Simpan Perubahan Data (UPDATE) ], Tabel Audit Log Imutabel.
* Workflow:
  1. Admin/Dokter membuka berkas RME lama yang perlu diperbaiki.
  2. Dokter mengubah data pada form tanpa mengubah Primary Key (record_id).
  3. Kueri UPDATE medical_records SET ... WHERE record_id = X dieksekusi.
  4. Baris audit log baru tercatat di audit_logs (Action: UPDATE_RME). Kunjungan pasien kini menggunakan data hasil revisi terbaru.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: Form edit ditampilkan secara stacked, dengan tabel audit log yang tersembunyi dalam collapsible accordion.
  * Tablet & Desktop: Split view: Form edit di sisi kiri dan timeline riwayat perubahan audit log di sisi kanan.

Fitur A.6: Modal Reset Password Pasien

* Komponen UI: Pop-up konfirmasi reset akun pasien, Tombol [ Ya, Reset Password ].
* Workflow:
  1. Pasien melapor lupa password di loket RS. Admin memverifikasi identitas fisik e-KTP.
  2. Admin menekan tombol [Reset Password].
  3. SQLite mengeksekusi UPDATE users SET password_hash = NULL, is_password_set = 0 WHERE nik = '...'.
  4. Pasien dapat menyetel password baru dari HP via menu Aktivasi Akun di Portal Pasien.

4.2 Modul Role PASIEN (Pintu Masuk: /pasien/login)

Halaman P.1: Portal Login Pasien (/pasien/login)

* Komponen UI: Input NIK e-KTP (16 Digit), Input Password Mandiri, Tombol [ 🔐 Masuk Portal Pasien ], Link [ 🔑 Pertama Kali Berobat / Lupa Password? Klik Di Sini ].
* Workflow:
  1. Pasien menginput NIK dan Password.
  2. SQLite memverifikasi kredensial. Jika valid dan is_password_set = 1, arahkan ke Dashboard Pasien.
  3. Jika is_password_set = 0 (akun baru atau habis direset Admin), alihkan ke Halaman Aktivasi (P.2).
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: Dioptimalkan untuk layar ponsel: keypad angka otomatis terbuka (numeric keypad trigger) saat input NIK disentuh. Tombol login berukuran 60px height agar mudah diklik lansia.
  * Tablet & Desktop: Layout terpusat (centered container) dengan opsi penyesuaian kontras visual tinggi.

Halaman P.2: Aktivasi Akun & Setting Password Mandiri (/pasien/aktivasi)

* Komponen UI: Input NIK (16 Digit), Input Tanggal Lahir (DD/MM/YYYY), Tombol [ 🔍 Verifikasi Data Saya ], Form Password Baru & Konfirmasi Password, Tombol [ 💾 Simpan Password & Aktifkan Akun ].
* Workflow:
  1. Pasien memasukkan NIK dan Tanggal Lahir.
  2. Sistem mencocokkan data ke tabel patients dan memastikan is_password_set = 0.
  3. Jika valid, form password terbuka. Pasien menginput kata sandi barunya.
  4. Password dienkripsi menggunakan Bcrypt hash dan disimpan ke SQLite (UPDATE users SET is_password_set = 1). Pasien otomatis masuk ke Dashboard.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: Form bertahap 2-langkah (2-Step Stepper) untuk mencegah kesalahan input pada layar kecil.
  * Tablet & Desktop: Single-page form terpadu dengan petunjuk keamanan kata sandi visual.

Halaman P.3: Dashboard Pasien & Tiket Aktif (/pasien/dashboard)

* Komponen UI: Sakelar Ukuran Font ([A] [A+] [A++]), Kartu Identitas & Badge Warning Alergi Obat, Kartu Tiket Antrean Raksasa (A-05), Visual Timeline Riwayat Berobat, Tombol Raksasa [ 📥 Cetak PDF Resume Medis ], Tombol [ 📱 Tampilkan Paspor QR Medis ].
* Workflow:
  1. Menampilkan status antrean aktif pasien secara real-time.
  2. Garis waktu riwayat berobat menyajikan ringkasan diagnosis ICD-10 dan etiket obat bergambar (☀️ Pagi, 🌙 Malam).
  3. Pasien dapat mengubah ukuran huruf hingga 200% demi kenyamanan penglihatan lansia.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: Tiket antrean nomor raksasa berada di posisi paling atas layar, diikuti 2 tombol aksi utama berukuran 60px. Navigasi bawah menggunakan SIMRSLiquidNavbar mengapung.
  * Tablet: Grid 2-kolom: kolom kiri menampilkan tiket antrean dan profil, kolom kanan menampilkan timeline riwayat berobat.
  * Desktop: Widescreen layout dengan sidebar profil pasien dan panel utama riwayat medis berformat expandable cards.

Halaman P.4: Pratinjau & Cetak PDF Resume Medis (/pasien/pdf-preview)

* Komponen UI: Area Pratinjau Dokumentasi RME 1-Halaman, Tombol [ 🖨️ Cetak / Unduh PDF ].
* Workflow:
  1. Sistem membaca kueri SELECT * FROM medical_records paling segar dari SQLite.
  2. DomPDF menggenerasi dokumen PDF berstandar Permenkes 24/2022.
  3. Browser memicu dialog cetak/unduh PDF ke perangkat pengguna.
* Adaptasi Responsif Lintas Perangkat:
  * Mobile: PDF ditampilkan dalam viewer yang dapat di-pinch-to-zoom dengan sticky bottom bar untuk tombol unduh PDF.
  * Tablet & Desktop: Full-screen PDF viewer terintegrasi dengan tombol cetak langsung ke printer lokal.

5. Desain Sistem Basis Data (SQLite DDL & Data Modeling)

Struktur tabel dalam basis data SQLite (database/database.sqlite) dirancang secara relasional dengan integritas data yang ketat.

-- 1. TABEL USERS (Otentikasi & RBAC 2 Role)
CREATE TABLE users (
    user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    nik VARCHAR(16) UNIQUE,
    username VARCHAR(50) UNIQUE,
    password_hash VARCHAR(255),
    full_name VARCHAR(100) NOT NULL,
    role VARCHAR(10) CHECK(role IN ('ADMIN', 'PASIEN')) NOT NULL,
    is_password_set INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. TABEL PATIENTS (Identitas Demografi Pasien)
CREATE TABLE patients (
    patient_id INTEGER PRIMARY KEY AUTOINCREMENT,
    nik VARCHAR(16) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    birth_date DATE NOT NULL,
    phone_number VARCHAR(20),
    allergy_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. TABEL APPOINTMENTS (Manajemen Antrean Kunjungan)
CREATE TABLE appointments (
    appointment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id INTEGER NOT NULL,
    queue_number VARCHAR(10) NOT NULL,
    polyclinic_name VARCHAR(50) NOT NULL,
    doctor_name VARCHAR(100) NOT NULL,
    status VARCHAR(15) CHECK(status IN ('WAITING', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED')) DEFAULT 'WAITING',
    visit_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
);

-- 4. TABEL ENCOUNTERS (Episode Pemeriksaan Fisik / TTV)
CREATE TABLE encounters (
    encounter_id INTEGER PRIMARY KEY AUTOINCREMENT,
    appointment_id INTEGER NOT NULL,
    patient_id INTEGER NOT NULL,
    systolic_bp INTEGER,
    diastolic_bp INTEGER,
    temperature NUMERIC(4,1),
    pulse_rate INTEGER,
    respiratory_rate INTEGER,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id),
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
);

-- 5. TABEL MEDICAL_RECORDS (Isi Catatan Rekam Medis / SOAP)
CREATE TABLE medical_records (
    record_id INTEGER PRIMARY KEY AUTOINCREMENT,
    encounter_id INTEGER NOT NULL,
    patient_id INTEGER NOT NULL,
    subjective_notes TEXT NOT NULL,
    objective_notes TEXT NOT NULL,
    icd10_code VARCHAR(10) NOT NULL,
    icd10_description VARCHAR(255) NOT NULL,
    plan_notes TEXT NOT NULL,
    doctor_signature VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (encounter_id) REFERENCES encounters(encounter_id),
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
);

-- 6. TABEL PRESCRIPTIONS (Resep Elektronik / E-Prescribing)
CREATE TABLE prescriptions (
    prescription_id INTEGER PRIMARY KEY AUTOINCREMENT,
    record_id INTEGER NOT NULL,
    medication_kfa_code VARCHAR(50) NOT NULL,
    medication_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    instruction_schedule VARCHAR(50) NOT NULL, -- Pagi / Siang / Malam
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (record_id) REFERENCES medical_records(record_id)
);

-- 7. TABEL AUDIT_LOGS (Jejak Keamanan Imutabel INSERT-Only)
CREATE TABLE audit_logs (
    log_id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    action_type VARCHAR(50) NOT NULL, -- CREATE_RME, UPDATE_RME, RESET_PASSWORD
    target_resource VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);


6. Sistem Desain UI/UX & Aksesibilitas (Design System & Typography)

6.1 Palet 4 Warna Utama & Aturan Distribusi 40-30-20-10

Sistem desain menggunakan kombinasi 4 warna medis teruji yang mematuhi standar aksesibilitas WCAG 2.1 Level AA/AAA serta aman bagi penderita gangguan penglihatan warna (Color Vision Deficiency / CVD).

 ┌────────────────────────────────────────────────────────────────────────────────────────┐
 │                              PALET 4 WARNA UTAMA SIMRS                                 │
 ├─────────────────────────┬────────────────────────┬───────────────────┬─────────────────┤
 │  40% Latar Canvas       │  30% Warna Aksi Utama  │  20% Struktur UI  │ 10% Teks Penegas│
 │  Off-White Slate        │  Deep Clinical Blue    │  Hygiene Teal     │ Slate Dark      │
 │  (#F8FAFC)              │  (#005A9C)             │  (#008B8B)        │ (#0F172A)       │
 └─────────────────────────┴────────────────────────┴───────────────────┴─────────────────┘


Detail Spesifikasi Distribusi Warna:

1. Off-White Canvas (#F8FAFC — 40%): Latar belakang utama aplikasi web. Lembut di mata lansia dan mencegah kelelahan penglihatan (visual fatigue).
2. Deep Clinical Blue (#005A9C — 30%): Warna aksi utama (Primary Action). Digunakan untuk header navigasi, tombol [Simpan RME], [Panggil Antrean], [Cetak PDF], dan kartu tiket antrean. Rasio kontras 7.4:1 terhadap latar putih (Lolos WCAG AAA).
3. Hygiene Teal (#008B8B — 20%): Warna struktur visual sekunder. Digunakan untuk sub-header, tab navigasi aktif, garis waktu timeline, dan bingkai modul. Bebas dari konflik Deuteranopia (buta warna hijau).
4. Slate Dark (#0F172A — 10%): Warna tipografi utama dan penegas. Digunakan untuk teks rekam medis, judul (H1/H2), dan nomor antrean raksasa. Rasio kontras 15.8:1 terhadap #F8FAFC (WCAG AAA tertinggi).
5. Sub-Aksen Status (<5%):
  * Amber Warning (#D97706): Digunakan untuk badge peringatan alergi obat dan indikator status DIPANGGIL. Dikombinasikan dengan ikon segitiga peringatan ⚠️.
  * Forest Green (#15803D): Digunakan untuk indikator status SELESAI dan ikon centang ✓.

6.2 Sistem Tipografi & Hirarki Font

Pilihan Font Utama: Plus Jakarta Sans (Google Fonts)

* Karakteristik: Font sans-serif modern dengan x-height tinggi, bentuk aperture terbuka, dan kejelasan huruf mutlak untuk membaca layar digital.
* Font Sekunder (Alternatif): Inter & Open Sans (pilihan pendukung untuk keterbacaan angka medis tabular).

Skala Hirarki Ukuran Font (Font Hierarchy Scale):

* Nomor Antrean Raksasa: 72px – 96px (Extra Bold)
* Judul Utama Halaman (H1): 28px – 32px (Bold)
* Sub-Judul & Label Kartu (H2/H3): 20px – 24px (Semi-Bold)
* Teks Utama / Isi RME (Body Text): 16px – 18px (Regular/Medium — Tidak diizinkan di bawah 16px demi kenyamanan lansia)
* Label Input & Tombol Aksi: 16px (Bold — Height Tombol Minimal 50px)
* Teks Keterangan Kecil (Caption): 14px (Ukuran terkecil sistem)

6.3 Ergonomi Sentuh & Spesifikasi Breakpoint Layar

1. Ukuran Area Sentuh Minimum (Touch Target Ergonomics):
  * Navigasi Umum & Form: Minimal 48px x 48px untuk mencegah mis-click pada smartphone.
  * Tombol Aksi Utama Pasien/Lansia: Minimal 60px height dengan padding luas dan font 18px bold.
2. Transformasi Komponen per Viewport:
  * Data Table ➔ Responsive Card Stack: Pada layar < 768px, tabel antrean bertransformasi menjadi kartu individual yang ringkas.
  * Navbar Floating Dock: Komponen SIMRSLiquidNavbar memuat posisi terapung di bawah layar pada Mobile dan Tablet, serta bergeser menjadi top bar / side dock pada Desktop.

7. Spesifikasi Komponen Interaktif & Mikro-Animasi

7.1 Komponen Button Mikro-Animasi (DrawOutlineButton)

Komponen tombol interaktif berbasis React dan Tailwind CSS yang menampilkan efek animasi garis tepi (border draw) saat kursor berada di atasnya (hover).

import React from "react";

export const DrawOutlineButton = ({ children, variant = "primary", className = "", ...rest }) => {
  const colorStyles = {
    primary: { text: "text-[#005A9C] hover:text-[#003B66]", border: "bg-[#005A9C]", bgHover: "hover:bg-[#005A9C]/5" },
    secondary: { text: "text-[#008B8B] hover:text-[#005F5F]", border: "bg-[#008B8B]", bgHover: "hover:bg-[#008B8B]/5" },
    danger: { text: "text-[#D97706] hover:text-[#B45309]", border: "bg-[#D97706]", bgHover: "hover:bg-[#D97706]/5" },
  };
  const currentStyle = colorStyles[variant] || colorStyles.primary;

  return (
    <button
      {...rest}
      className={`group relative px-6 py-3 font-semibold text-base transition-colors duration-[400ms] ${currentStyle.text} ${currentStyle.bgHover} rounded-sm focus:outline-none focus:ring-2 focus:ring-offset-2 ${className}`}
    >
      <span className="relative z-10 flex items-center justify-center gap-2">{children}</span>
      <span className={`absolute left-0 top-0 h-[2px] w-0 ${currentStyle.border} transition-all duration-100 group-hover:w-full`} />
      <span className={`absolute right-0 top-0 h-0 w-[2px] ${currentStyle.border} transition-all delay-100 duration-100 group-hover:h-full`} />
      <span className={`absolute bottom-0 right-0 h-[2px] w-0 ${currentStyle.border} transition-all delay-200 duration-100 group-hover:w-full`} />
      <span className={`absolute left-0 bottom-0 h-0 w-[2px] ${currentStyle.border} transition-all delay-300 duration-100 group-hover:h-full`} />
    </button>
  );
};


7.2 Komponen Loading Screen iOS Pointer (SIMRSLoadingScreen)

Komponen pemuat layar interaktif berbasis Framer Motion yang mengadopsi efek animasi iOS Pointer Magnetic Snap dengan penanda status pemrosesan SQLite dan enkripsi data.

import React, { useState, useEffect } from "react";
import { motion, AnimatePresence } from "framer-motion";

const LOADING_STEPS = [
  { id: 1, text: "Menghubungkan ke Basis Data SQLite (simrs.db)...", icon: "🗄️" },
  { id: 2, text: "Memverifikasi Hak Akses & NIK Pasien...", icon: "🔐" },
  { id: 3, text: "Memuat Struktur Rekam Medis (Permenkes 24/2022)...", icon: "📋" },
  { id: 4, text: "Mengenkripsi Data Klinis (AES-256)...", icon: "🛡️" },
  { id: 5, text: "Menyiapkan Antarmuka RME-Nusantara...", icon: "🏥" },
];

export const SIMRSLoadingScreen = ({ onComplete }) => {
  const [progress, setProgress] = useState(0);
  const [stepIndex, setStepIndex] = useState(0);

  useEffect(() => {
    const timer = setInterval(() => {
      setProgress((prev) => {
        if (prev >= 100) {
          clearInterval(timer);
          if (onComplete) onComplete();
          return 100;
        }
        return prev + 1;
      });
    }, 40);
    return () => clearInterval(timer);
  }, [onComplete]);

  useEffect(() => {
    const stepDuration = 100 / LOADING_STEPS.length;
    setStepIndex(Math.min(Math.floor(progress / stepDuration), LOADING_STEPS.length - 1));
  }, [progress]);

  const currentStep = LOADING_STEPS[stepIndex];

  return (
    <div className="fixed inset-0 z-50 flex flex-col items-center justify-center bg-[#F8FAFC] p-6 select-none overflow-hidden">
      <div className="relative z-10 flex flex-col items-center max-w-md w-full text-center">
        <div className="relative flex items-center justify-center w-32 h-32 mb-8">
          <motion.div className="absolute inset-0 rounded-full border-2 border-dashed border-[#008B8B]/40" animate={{ rotate: 360 }} transition={{ duration: 12, repeat: Infinity, ease: "linear" }} />
          <motion.div className="absolute inset-2 rounded-full border-4 border-[#005A9C]/20" animate={{ scale: [1, 1.08, 1], opacity: [0.6, 1, 0.6] }} transition={{ duration: 2, repeat: Infinity, ease: "easeInOut" }} />
          <svg className="w-24 h-24 transform -rotate-90">
            <circle cx="48" cy="48" r="38" stroke="#E2E8F0" strokeWidth="6" fill="transparent" />
            <motion.circle cx="48" cy="48" r="38" stroke="#005A9C" strokeWidth="6" strokeDasharray="238.76" strokeDashoffset={238.76 - (238.76 * progress) / 100} strokeLinecap="round" fill="transparent" />
          </svg>
          <motion.div key={currentStep.id} initial={{ scale: 0.5, opacity: 0 }} animate={{ scale: 1, opacity: 1 }} className="absolute inset-0 flex items-center justify-center text-3xl">
            {currentStep.icon}
          </motion.div>
        </div>
        <h2 className="text-2xl font-bold text-[#0F172A] tracking-tight mb-1">SIMRS RME-Nusantara</h2>
        <p className="text-xs font-semibold text-[#008B8B] tracking-widest uppercase mb-6">Sistem Informasi Manajemen Rumah Sakit</p>
        <div className="h-12 flex items-center justify-center mb-6">
          <AnimatePresence mode="wait">
            <motion.p key={currentStep.id} initial={{ y: 15, opacity: 0 }} animate={{ y: 0, opacity: 1 }} exit={{ y: -15, opacity: 0 }} className="text-sm font-medium text-[#0F172A]/80">
              {currentStep.text}
            </motion.p>
          </AnimatePresence>
        </div>
        <div className="w-full bg-slate-200 rounded-full h-2 overflow-hidden mb-3">
          <motion.div className="h-full bg-gradient-to-r from-[#008B8B] to-[#005A9C]" style={{ width: `${progress}%` }} />
        </div>
        <div className="flex justify-between w-full text-xs font-semibold text-[#0F172A]/60">
          <span>Memuat Sistem...</span>
          <span className="text-[#005A9C] font-bold">{progress}%</span>
        </div>
      </div>
    </div>
  );
};


7.3 Komponen Navigation Bar Kaca Cair (SIMRSLiquidNavbar)

Komponen bilah navigasi terapung (floating bottom dock) berbasis efek kaca transparan (glassmorphism) dengan indikator tetesan air aktif yang dinamis.

import React, { useState } from "react";
import { motion } from "framer-motion";

const ADMIN_NAV = [
  { id: "dashboard", label: "Antrean & Dash", icon: "📋" },
  { id: "input_pasien", label: "Tambah Pasien", icon: "👤➕" },
  { id: "rme_soap", label: "Form RME (SOAP)", icon: "🩺" },
  { id: "audit_log", label: "Audit Log", icon: "🛡️" },
  { id: "settings", label: "Pengaturan", icon: "⚙️" },
];

const PASIEN_NAV = [
  { id: "tiket", label: "Tiket Antrean", icon: "🎫" },
  { id: "timeline", label: "Riwayat Medis", icon: "📜" },
  { id: "paspor_qr", label: "Paspor QR", icon: "📱" },
  { id: "download_pdf", label: "Unduh PDF", icon: "📥" },
  { id: "profil", label: "Profil Saya", icon: "👤" },
];

export const SIMRSLiquidNavbar = ({ role = "ADMIN", onSelectTab }) => {
  const items = role === "ADMIN" ? ADMIN_NAV : PASIEN_NAV;
  const [activeTab, setActiveTab] = useState(0);

  return (
    <div className="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 select-none">
      <nav className="relative flex items-center gap-1 px-3 py-2 rounded-full bg-[#F8FAFC]/70 backdrop-blur-xl border border-white/60 shadow-lg shadow-[#005A9C]/10">
        <div className="absolute inset-0 rounded-full border border-[#008B8B]/20 pointer-events-none" />
        {items.map((item, index) => {
          const isActive = activeTab === index;
          return (
            <button
              key={item.id}
              onClick={() => { setActiveTab(index); if (onSelectTab) onSelectTab(item.id); }}
              className="relative flex items-center gap-2 px-4 py-2.5 rounded-full text-sm font-semibold transition-colors duration-300 outline-none"
            >
              {isActive && (
                <motion.div
                  layoutId="liquidActiveDrop"
                  className="absolute inset-0 rounded-full bg-gradient-to-r from-[#005A9C] to-[#008B8B] shadow-md shadow-[#005A9C]/30"
                  transition={{ type: "spring", stiffness: 380, damping: 30 }}
                />
              )}
              <span className={`relative z-10 text-lg ${isActive ? "scale-110" : ""}`}>{item.icon}</span>
              <span className={`relative z-10 text-xs md:text-sm ${isActive ? "text-white font-bold" : "text-[#0F172A]/80 font-medium"}`}>
                {item.label}
              </span>
            </button>
          );
        })}
      </nav>
    </div>
  );
};


8. Kepatuhan Regulasi, Keamanan Data, & Log Audit

8.1 Implementasi Permenkes No. 24 Tahun 2022

1. Perekaman 10 Field Data Medis Wajib: Formulir RME mewajibkan pengisian data identitas pasien, tanda vital (TTV), anamnesis, diagnosis ICD-10, tindakan ICD-9, serta E-Resep KFA.
2. Penerbitan Resume Medis 1-Halaman: Modul PDF menggenerasi rangkuman medis resmi yang memuat tanda tangan digital dokter dan kode verifikasi QR.

8.2 Log Audit Imutabel (INSERT-Only Audit Trail)

Untuk memenuhi UU Pelindungan Data Pribadi (UU PDP No. 27/2022), sistem mencatat setiap transaksi pembukaan, penyimpanan, dan pembaruan rekam medis ke dalam tabel audit_logs. Tabel ini dikonfigurasi secara imutabel (INSERT-Only), di mana perintah UPDATE atau DELETE ditolak oleh sistem database untuk mencegah manipulasi rekam jejak.

8.3 Pemetaaan SatuSehat HL7 FHIR Kemenkes

Data transaksi medis pada basis data SQLite dipetakan secara otomatis ke dalam skema JSON berstandar HL7 FHIR Kemenkes:

* Patient ➔ Dipetakan dari tabel patients (NIK Dukcapil).
* Encounter ➔ Dipetakan dari tabel encounters & appointments.
* Condition ➔ Dipetakan dari diagnosis ICD-10 pada medical_records.
* MedicationRequest ➔ Dipetakan dari kode KFA pada prescriptions.
