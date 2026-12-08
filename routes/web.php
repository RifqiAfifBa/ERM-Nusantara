<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FhirExportController;
use App\Http\Controllers\Admin\MedicalRecordController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\QueueController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Patient\ActivationController;
use App\Http\Controllers\Patient\AuthController as PatientAuthController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Patient\ProfileController;
use App\Http\Controllers\Patient\ResumeController;
use App\Http\Controllers\PublicQueueDisplayController;
use App\Http\Controllers\PublicVerificationController;
use Illuminate\Support\Facades\Route;

// Pintu publik diarahkan ke portal pasien; admin memakai tautan khusus petugas.
Route::redirect('/', '/pasien/login');

// Autentikasi admin internal.
Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'store'])
    ->middleware('throttle:login')
    ->name('admin.login.store');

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

// Keluar sesi berlaku untuk kedua peran.
Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

// Verifikasi publik hanya dapat dibuka melalui URL bertanda tangan (QR).
Route::get('/verifikasi/resume/{record}', [PublicVerificationController::class, 'show'])
    ->middleware('signed')
    ->name('verifikasi.resume');

// Layar TV ruang tunggu; data yang tampil dibatasi pada antrean hari ini.
Route::get('/layar-antrean', [PublicQueueDisplayController::class, 'index'])
    ->name('queue.display');

// Area staf internal rumah sakit.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:ADMIN'])->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/pasien/cari', [PatientController::class, 'search'])->name('patients.search');
    Route::post('/pendaftaran', [PatientController::class, 'store'])->name('appointments.store');
    Route::post('/pasien/{patient}/reset-password', [PatientController::class, 'resetPassword'])
        ->name('patients.reset-password');

    Route::post('/antrean/panggil', [QueueController::class, 'callNext'])->name('queue.call-next');
    Route::post('/antrean/{appointment}/batal', [QueueController::class, 'cancel'])
        ->name('queue.cancel');

    Route::get('/rme/{appointment}', [MedicalRecordController::class, 'create'])->name('rme.create');
    Route::post('/rme/{appointment}', [MedicalRecordController::class, 'store'])->name('rme.store');
    Route::get('/rme/edit/{record}', [MedicalRecordController::class, 'edit'])->name('rme.edit');
    Route::put('/rme/edit/{record}', [MedicalRecordController::class, 'update'])->name('rme.update');
    Route::get('/rme/{record}/pdf/stream', [MedicalRecordController::class, 'streamPdf'])
        ->name('rme.pdf.stream');
    Route::get('/rme/{record}/pdf/download', [MedicalRecordController::class, 'downloadPdf'])
        ->name('rme.pdf.download');
    Route::get('/rme/{record}/fhir', [FhirExportController::class, 'show'])->name('rme.fhir');

    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/pengaturan', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan/profil', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/pengaturan/password', [SettingsController::class, 'updatePassword'])
        ->name('settings.password');
});

// Portal pasien dan keluarga.
Route::prefix('pasien')->name('pasien.')->middleware(['auth', 'role:PASIEN'])->group(function (): void {
    Route::get('/dashboard', [PatientDashboardController::class, 'index'])->name('dashboard');
    Route::get('/riwayat', [PatientDashboardController::class, 'history'])->name('history');
    Route::get('/pdf-preview', [ResumeController::class, 'preview'])->name('pdf.preview');
    Route::get('/pdf/stream', [ResumeController::class, 'stream'])->name('pdf.stream');
    Route::get('/pdf/download', [ResumeController::class, 'download'])->name('pdf.download');
    Route::get('/paspor-qr', [ResumeController::class, 'qrPassport'])->name('qr-passport');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password');
});
