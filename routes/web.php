<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\QueueController as AdminQueueController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Dokter\AuthController as DokterAuthController;
use App\Http\Controllers\Dokter\BreakGlassController;
use App\Http\Controllers\Dokter\DashboardController as DokterDashboardController;
use App\Http\Controllers\Dokter\FhirExportController as DokterFhirExportController;
use App\Http\Controllers\Dokter\HistoryController as DokterHistoryController;
use App\Http\Controllers\Dokter\MedicalCertificateController as DokterMedicalCertificateController;
use App\Http\Controllers\Dokter\MedicalRecordController as DokterMedicalRecordController;
use App\Http\Controllers\Dokter\QueueController as DokterQueueController;
use App\Http\Controllers\Patient\ActivationController;
use App\Http\Controllers\Patient\AuthController as PatientAuthController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Patient\MedicalCertificateController as PatientMedicalCertificateController;
use App\Http\Controllers\Patient\ProfileController;
use App\Http\Controllers\Patient\ResumeController;
use App\Http\Controllers\PublicQueueDisplayController;
use App\Http\Controllers\PublicVerificationController;
use Illuminate\Support\Facades\Route;

// Pintu publik diarahkan ke portal pasien; petugas dan dokter memakai tautan khusus.
Route::redirect('/', '/pasien/login');

// Autentikasi admin internal.
Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'store'])
    ->middleware('throttle:login')
    ->name('admin.login.store');

// Autentikasi dokter.
Route::get('/dokter/login', [DokterAuthController::class, 'create'])->name('dokter.login');
Route::post('/dokter/login', [DokterAuthController::class, 'store'])
    ->middleware('throttle:login')
    ->name('dokter.login.store');

// Autentikasi pasien dan aktivasi akun mandiri.
Route::get('/pasien/login', [PatientAuthController::class, 'create'])->name('pasien.login');
Route::post('/pasien/login', [PatientAuthController::class, 'store'])
    ->middleware('throttle:login')
    ->name('pasien.login.store');
Route::get('/pasien/aktivasi', [ActivationController::class, 'create'])->name('pasien.aktivasi');
Route::post('/pasien/aktivasi/verifikasi', [ActivationController::class, 'verify'])
    ->middleware('throttle:login')
    ->name('pasien.aktivasi.verify');
Route::post('/pasien/aktivasi/simpan', [ActivationController::class, 'store'])
    ->middleware('throttle:login')
    ->name('pasien.aktivasi.store');

// Keluar sesi berlaku untuk seluruh peran.
Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

// Verifikasi publik hanya dapat dibuka melalui URL bertanda tangan (QR).
Route::get('/verifikasi/resume/{record}', [PublicVerificationController::class, 'show'])
    ->middleware('signed')
    ->name('verifikasi.resume');
Route::get('/verifikasi/surat/{certificate}', [PublicVerificationController::class, 'showCertificate'])
    ->middleware('signed')
    ->name('verifikasi.surat');

// Layar TV ruang tunggu; data yang tampil dibatasi pada antrean hari ini.
Route::get('/layar-antrean', [PublicQueueDisplayController::class, 'index'])
    ->name('queue.display');

// Area staf internal rumah sakit: pendaftaran, loket, audit, pengaturan, pengguna.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:ADMIN'])->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/pasien/cari', [PatientController::class, 'search'])->name('patients.search');
    Route::post('/pendaftaran', [PatientController::class, 'store'])->name('appointments.store');
    Route::post('/pasien/{patient}/reset-password', [PatientController::class, 'resetPassword'])
        ->name('patients.reset-password');

    Route::post('/antrean', [AdminQueueController::class, 'store'])->name('queue.store');
    Route::post('/antrean/{appointment}/batal', [AdminQueueController::class, 'cancel'])
        ->name('queue.cancel');

    Route::get('/pengguna', [UserManagementController::class, 'index'])->name('users.index');
    Route::patch('/pengguna/{user}/status', [UserManagementController::class, 'toggleStatus'])
        ->name('users.toggle-status');

    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/pengaturan', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan/profil', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/pengaturan/password', [SettingsController::class, 'updatePassword'])
        ->name('settings.password');
});

// Area dokter: antrean klinis, RME, rujukan, break-glass, FHIR, dan PDF.
Route::prefix('dokter')->name('dokter.')->middleware(['auth', 'role:DOKTER'])->group(function (): void {
    Route::get('/dashboard', [DokterDashboardController::class, 'index'])->name('dashboard');

    Route::post('/antrean/panggil', [DokterQueueController::class, 'callNext'])->name('queue.call-next');
    Route::post('/antrean/{appointment}/panggil-ulang', [DokterQueueController::class, 'recall'])
        ->name('queue.recall');
    Route::post('/antrean/{appointment}/lewati', [DokterQueueController::class, 'skip'])
        ->name('queue.skip');
    Route::post('/antrean/{appointment}/mulai', [DokterQueueController::class, 'startRme'])
        ->name('queue.start-rme');

    Route::get('/rme/{encounter}', [DokterMedicalRecordController::class, 'form'])->name('rme.form');
    Route::post('/rme/{encounter}', [DokterMedicalRecordController::class, 'store'])->name('rme.store');
    Route::put('/rme/{encounter}', [DokterMedicalRecordController::class, 'update'])->name('rme.update');
    Route::get('/rme/{record}/pdf', [DokterMedicalRecordController::class, 'streamPdf'])->name('rme.pdf');
    Route::get('/rme/{record}/fhir', [DokterFhirExportController::class, 'show'])->name('rme.fhir');

    Route::get('/riwayat', [DokterHistoryController::class, 'index'])->name('history');

    Route::get('/surat-medis', [DokterMedicalCertificateController::class, 'index'])->name('certificates.index');
    Route::post('/surat-medis', [DokterMedicalCertificateController::class, 'store'])->name('certificates.store');
    Route::put('/surat-medis/{certificate}', [DokterMedicalCertificateController::class, 'update'])->name('certificates.update');
    Route::get('/surat-medis/{certificate}/pdf', [DokterMedicalCertificateController::class, 'streamPdf'])->name('certificates.pdf');

    Route::get('/akses-darurat', [BreakGlassController::class, 'index'])->name('break-glass');
    Route::get('/akses-darurat/cari', [BreakGlassController::class, 'search'])->name('break-glass.search');
    Route::post('/akses-darurat', [BreakGlassController::class, 'store'])->name('break-glass.store');
});

// Portal pasien dan keluarga.
Route::prefix('pasien')->name('pasien.')->middleware(['auth', 'role:PASIEN'])->group(function (): void {
    Route::get('/dashboard', [PatientDashboardController::class, 'index'])->name('dashboard');
    Route::get('/riwayat', [PatientDashboardController::class, 'history'])->name('history');
    Route::get('/pdf-preview', [ResumeController::class, 'preview'])->name('pdf.preview');
    Route::get('/pdf/stream', [ResumeController::class, 'stream'])->name('pdf.stream');
    Route::get('/pdf/download', [ResumeController::class, 'download'])->name('pdf.download');
    Route::get('/paspor-qr', [ResumeController::class, 'qrPassport'])->name('qr-passport');

    Route::get('/surat-sakit', [PatientMedicalCertificateController::class, 'index'])->name('certificates.index');
    Route::get('/surat-sakit/{certificate}/stream', [PatientMedicalCertificateController::class, 'stream'])->name('certificates.stream');
    Route::get('/surat-sakit/{certificate}/download', [PatientMedicalCertificateController::class, 'download'])->name('certificates.download');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password');
});
