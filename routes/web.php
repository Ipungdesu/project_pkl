<?php

use App\Http\Controllers\Admin\ApplicantManagementController;
use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\CalonNasabahController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\InternController;
use App\Http\Controllers\Admin\JobOpeningController as AdminJobOpeningController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Applicant\ApplicationController;
use App\Http\Controllers\Applicant\JobOpeningController;
use App\Http\Controllers\Applicant\PasswordController as ApplicantPasswordController;
use App\Http\Controllers\Applicant\ProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginOtpController;
use App\Http\Controllers\Auth\PasswordOtpController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Intern\DocumentController as InternDocumentController;
use App\Http\Controllers\KarirController;
use App\Http\Controllers\Operator\AuditTrailController;
use App\Http\Controllers\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\Operator\UserController;
use App\Http\Middleware\CacheAdminPages;
use App\Models\JobOpening;
use Illuminate\Support\Facades\Route;

// Rute untuk Halaman Utama (Beranda / Landing Page)
Route::get('/', function () {
    try {
        $jobOpenings = JobOpening::open()
            ->orderBy('deadline')
            ->orderBy('id')
            ->get();
    } catch (Throwable) {
        $jobOpenings = collect();
    }

    return view('welcome', compact('jobOpenings'));
})->name('beranda');

// Rute untuk Halaman Tentang Kami
Route::get('/tentang', function () {
    return view('about');
})->name('tentang');

// Rute untuk Halaman Peluang Karir
Route::get('/peluang-karir', [KarirController::class, 'index'])->name('karir');

// Rute tampilan autentikasi
Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'login')->name('login');
    Route::get('/register', 'register')->name('register');
    Route::get('/lupa-password', 'forgotPassword')->name('lupa-password');
});

Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1', 'throttle:otp-public'])
    ->name('register.store');

Route::get('/verifikasi', [EmailVerificationController::class, 'show'])->name('verifikasi');
Route::post('/verifikasi', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:otp-public')
    ->name('email.verification.verify');
Route::post('/verifikasi/kirim-ulang', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:otp-public')
    ->name('email.verification.resend');

Route::post('/lupa-password', [PasswordOtpController::class, 'send'])
    ->middleware(['throttle:password-otp', 'throttle:otp-public'])
    ->name('password.otp.send');
Route::get('/verify-password-otp', [PasswordOtpController::class, 'showVerify'])
    ->name('password.otp.form');
Route::post('/verify-password-otp', [PasswordOtpController::class, 'verify'])
    ->middleware('throttle:otp-public')
    ->name('password.otp.verify');
Route::post('/verify-password-otp/resend', [PasswordOtpController::class, 'resend'])
    ->middleware('throttle:otp-public')
    ->name('password.otp.resend');
Route::get('/reset-password', [PasswordOtpController::class, 'showReset'])->name('reset-password');
Route::post('/reset-password', [PasswordOtpController::class, 'reset'])
    ->middleware('throttle:otp-public')
    ->name('password.update');

// Proses Login (POST)
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('throttle:otp-public')
    ->name('login.store');
Route::get('/login/verify-otp', [LoginOtpController::class, 'show'])->name('login.otp.form');
Route::post('/login/verify-otp', [LoginOtpController::class, 'verify'])
    ->middleware('throttle:otp-public')
    ->name('login.otp.verify');
Route::post('/login/verify-otp/resend', [LoginOtpController::class, 'resend'])
    ->middleware('throttle:otp-public')
    ->name('login.otp.resend');

Route::prefix('operator')->name('operator.')->middleware(['auth', 'role:operator'])->group(function (): void {
    Route::get('/dashboard', [OperatorDashboardController::class, 'index'])->name('dashboard');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/admins', [UserController::class, 'storeAdmin'])->name('users.admins.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
    Route::patch('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->name('users.reset-password');
    Route::get('/audit/export', [AuditTrailController::class, 'export'])->name('audit.export');
    Route::get('/audit', [AuditTrailController::class, 'index'])->name('audit.index');
});

// Rute Terautentikasi
Route::middleware(['auth', 'email.verified'])->group(function (): void {
    // Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Pelamar tetap menggunakan halaman karir publik; dashboard hanya untuk admin/operator.
    Route::get('/dashboard', function () {
        $user = request()->user();

        if ($user?->isOperator()) {
            return redirect()->route('operator.dashboard');
        }

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->isMagang() || $user?->isKaryawan()) {
            return redirect()->route('karir');
        }

        if ($user?->role === null) {
            return redirect()->route('beranda');
        }

        abort(403);
    })->name('dashboard');

    Route::post('/pelamar/jalur', [ProfileController::class, 'updateTrack'])
        ->name('applicant.track.update');
    Route::get('/pelamar/profil/career-data', [ProfileController::class, 'careerData'])
        ->name('applicant.profile.career-data.read');
    Route::put('/pelamar/profil/career-data', [ProfileController::class, 'saveCareerData'])
        ->name('applicant.profile.career-data.update');
    Route::post('/pelamar/profil/dokumen', [ProfileController::class, 'storeCareerDocument'])
        ->name('applicant.profile.documents.store');
    Route::post('/pelamar/profil/foto', [ProfileController::class, 'updatePhoto'])
        ->name('applicant.profile.photo.update');
    Route::delete('/pelamar/profil/foto', [ProfileController::class, 'destroyPhoto'])
        ->name('applicant.profile.photo.destroy');
    Route::post('/pelamar/lowongan/{jobOpening}/lamar', [JobOpeningController::class, 'apply'])
        ->name('applicant.jobs.apply');

    // Pelamar (Magang & Karyawan)
    Route::middleware('role:magang,karyawan')->prefix('pelamar')->name('applicant.')->group(function (): void {
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/ganti-kata-sandi', [ApplicantPasswordController::class, 'edit'])
            ->name('password.edit');
        Route::put('/ganti-kata-sandi', [ApplicantPasswordController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('password.update');
        Route::get('/lowongan', [JobOpeningController::class, 'index'])->name('jobs.index');
        Route::get('/lamaran', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/lamaran/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/lamaran/{application}/kirim', [ApplicationController::class, 'submit'])
            ->name('applications.submit');
    });

    Route::get('/dokumen-lamaran/{document}', [ApplicationController::class, 'download'])
        ->whereNumber('document')
        ->middleware('throttle:60,1')
        ->name('application-documents.download');

    // ================= MODUL PORTAL ADMIN =================
    Route::middleware(['role:admin', CacheAdminPages::class])->prefix('admin')->name('admin.')->group(function (): void {
        // 1. Beranda Eksekutif (EIS)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/etl', [DashboardController::class, 'runEtl'])->name('dashboard.etl');
        Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');

        // Lowongan hanya dapat dikelola oleh admin.
        Route::resource('jobs', AdminJobOpeningController::class)
            ->except(['show'])
            ->parameters(['jobs' => 'jobOpening']);
        Route::patch('/jobs/{jobOpening}/toggle', [AdminJobOpeningController::class, 'toggle'])
            ->name('jobs.toggle');

        // Dokumen Resmi Magang (LoA / Form Penerimaan) — khusus admin.
        Route::get('/documents', [AdminDocumentController::class, 'index'])->name('documents.index');
        Route::get('/documents/create', [AdminDocumentController::class, 'create'])->name('documents.create');
        Route::post('/documents', [AdminDocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{issuedDocument}/edit', [AdminDocumentController::class, 'edit'])->name('documents.edit');
        Route::put('/documents/{issuedDocument}', [AdminDocumentController::class, 'update'])->name('documents.update');
        Route::post('/documents/{issuedDocument}/issue', [AdminDocumentController::class, 'issue'])->name('documents.issue');
        Route::patch('/documents/{issuedDocument}/schedule', [AdminDocumentController::class, 'schedule'])->name('documents.schedule');
        Route::post('/documents/{issuedDocument}/revoke', [AdminDocumentController::class, 'revoke'])->name('documents.revoke');
        Route::get('/documents/{issuedDocument}/preview', [AdminDocumentController::class, 'preview'])->name('documents.preview');
        Route::get('/documents/{issuedDocument}/print', [AdminDocumentController::class, 'print'])->name('documents.print');
    });

    Route::middleware(['role:admin,operator', CacheAdminPages::class])->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/application', fn () => redirect()->route('admin.applications.index'))
            ->name('application.index');
        Route::get('/applications', [AdminApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [AdminApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/reveal-nik', [AdminApplicationController::class, 'revealNik'])
            ->name('applications.reveal-nik');
        Route::get('/applications/{application}/whatsapp', [AdminApplicationController::class, 'whatsapp'])
            ->name('applications.whatsapp');
        Route::post('/applications/{application}/status', [AdminApplicationController::class, 'transition'])
            ->name('applications.status');
        Route::post('/applications/{application}/transition', [AdminApplicationController::class, 'transition'])
            ->name('applications.transition');
        Route::post('/applications/{application}/reject', [AdminApplicationController::class, 'reject'])
            ->name('applications.reject');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/interns', [InternController::class, 'index'])->name('interns.index');
        Route::get('/interns/placements/{placement}/edit', [InternController::class, 'edit'])
            ->name('interns.placements.edit');
        Route::put('/interns/placements/{placement}', [InternController::class, 'update'])
            ->name('interns.placements.update');

        // 2. Calon Nasabah
        Route::get('/calon-nasabah', [CalonNasabahController::class, 'index'])->name('calon-nasabah.index');
        Route::get('/calon-nasabah/export', [CalonNasabahController::class, 'export'])->name('calon-nasabah.export');
        Route::post('/calon-nasabah', [CalonNasabahController::class, 'store'])->name('calon-nasabah.store');

        // 3. Pendaftar Magang & Fulltime
        Route::get('/pendaftar', [ApplicantManagementController::class, 'index'])->name('pendaftar.index');
        Route::get('/pendaftar/export', [ApplicantManagementController::class, 'export'])->name('pendaftar.export');
        Route::patch('/pendaftar/{application}/status', [ApplicantManagementController::class, 'updateStatus'])
            ->name('pendaftar.update-status');

        // 4. Sertifikat
        Route::get('/sertifikat', [CertificateController::class, 'index'])->name('sertifikat.index');
        Route::post('/sertifikat', [CertificateController::class, 'store'])->name('sertifikat.store');
        Route::get('/sertifikat/export', [CertificateController::class, 'export'])->name('sertifikat.export');
        Route::post('/sertifikat/terbitkan-semua', [CertificateController::class, 'issueAll'])->name('sertifikat.issue-all');
        Route::post('/sertifikat/template', [CertificateController::class, 'storeTemplate'])->name('sertifikat.templates.store');
        Route::patch('/sertifikat/template/{template}/toggle', [CertificateController::class, 'toggleTemplate'])
            ->name('sertifikat.templates.toggle');
        Route::delete('/sertifikat/template/{template}', [CertificateController::class, 'destroyTemplate'])
            ->name('sertifikat.templates.destroy');
        Route::post('/sertifikat/{issuedDocument}/terbitkan', [CertificateController::class, 'issue'])
            ->name('sertifikat.issue');
        Route::get('/sertifikat/{issuedDocument}/cetak', [CertificateController::class, 'print'])
            ->name('sertifikat.print');

        // 5. Pengaturan Akun & Profil
        Route::get('/pengaturan', [SettingController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan/profil', [SettingController::class, 'updateProfile'])->name('pengaturan.profile');
        Route::put('/pengaturan/avatar', [SettingController::class, 'updateAvatar'])->name('pengaturan.avatar.update');
        Route::delete('/pengaturan/avatar', [SettingController::class, 'destroyAvatar'])->name('pengaturan.avatar.destroy');
        Route::put('/pengaturan/password', [SettingController::class, 'updatePassword'])->name('pengaturan.password');

        // 6. Karyawan
        Route::get('/karyawan', [EmployeeController::class, 'index'])->name('employees.karyawan');

        // 7. Magang (Intern Placements)
        Route::get('/magang', [InternController::class, 'index'])->name('interns.magang');
        Route::get('/magang/{placement}/edit', [InternController::class, 'edit'])->name('interns.edit');
        Route::put('/magang/{placement}', [InternController::class, 'update'])->name('interns.update');
    });

    // URL dashboard pelamar lama diarahkan kembali ke halaman karir publik.
    Route::get('/magang/dashboard', fn () => redirect()->route('karir'))
        ->middleware('role:magang')
        ->name('magang.dashboard');

    // Dokumen Resmi Peserta Magang (berbasis kepemilikan intern_placements, tanpa middleware role:magang).
    Route::prefix('magang')->name('magang.')->group(function (): void {
        Route::get('/dokumen', [InternDocumentController::class, 'index'])->name('documents.index');
        Route::get('/dokumen/{issuedDocument}', [InternDocumentController::class, 'show'])->name('documents.show');
    });

    Route::get('/karyawan/dashboard', fn () => redirect()->route('karir'))
        ->middleware('role:karyawan')
        ->name('karyawan.dashboard');

});

// require __DIR__ . '/auth.php';
require __DIR__.'/karir.php';
