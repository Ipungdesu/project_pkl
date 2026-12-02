<?php

use App\Http\Controllers\Admin\ApplicantManagementController;
use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\CalonNasabahController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\InternController;
use App\Http\Controllers\Admin\JobOpeningController as AdminJobOpeningController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Applicant\ApplicationController;
use App\Http\Controllers\Applicant\JobOpeningController;
use App\Http\Controllers\Applicant\ProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginOtpController;
use App\Http\Controllers\Auth\PasswordOtpController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Operator\AdminController;
use App\Models\Application;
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
Route::get('/peluang-karir', function () {
    return view('karir');
})->name('karir');

// Rute Fitur Otentikasi & Akun Demo
Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'login')->name('login');
    Route::get('/register', 'register')->name('register');
    Route::get('/pendaftaran-berhasil', 'done')->name('pendaftaran.berhasil');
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

// Rute Terautentikasi
Route::middleware(['auth', 'email.verified'])->group(function (): void {
    // Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Pengarah Dashboard berdasarkan Role
    Route::get('/dashboard', function () {
        $user = request()->user();

        if ($user?->isOperator()) {
            return redirect()->route('operator.dashboard');
        }

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->isMagang()) {
            return redirect()->route('magang.dashboard');
        }

        if ($user?->isKaryawan()) {
            return redirect()->route('karyawan.dashboard');
        }

        abort(403);
    })->name('dashboard');

    // Pelamar (Magang & Karyawan)
    Route::middleware('role:magang,karyawan')->prefix('pelamar')->name('applicant.')->group(function (): void {
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/lowongan', [JobOpeningController::class, 'index'])->name('jobs.index');
        Route::post('/lowongan/{jobOpening}/lamar', [JobOpeningController::class, 'apply'])->name('jobs.apply');
        Route::get('/lamaran', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/lamaran/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/lamaran/{application}/dokumen', [ApplicationController::class, 'storeDocument'])
            ->name('applications.documents.store');
        Route::post('/lamaran/{application}/kirim', [ApplicationController::class, 'submit'])
            ->name('applications.submit');
    });

    Route::get('/dokumen-lamaran/{document}', [ApplicationController::class, 'download'])
        ->name('application-documents.download');

    // Operator Dashboard
    Route::get('/operator/dashboard', fn () => view('dashboards.operator'))
        ->middleware('role:operator')
        ->name('operator.dashboard');

    Route::get('/admin/dashboard', function () {
        $pendingReviewCount = Application::query()
            ->where('status', 'submitted')
            ->count();
        $interviewCount = Application::query()
            ->where('status', 'interview')
            ->count();
        $acceptedThisMonthCount = Application::query()
            ->where('status', 'accepted')
            ->whereBetween('reviewed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return view('dashboards.admin', [
            'pendingReviewCount' => $pendingReviewCount,
            'interviewCount' => $interviewCount,
            'acceptedThisMonthCount' => $acceptedThisMonthCount,
        ]);
    })
        ->middleware('role:admin,operator')
        ->name('admin.dashboard');
    // ================= MODUL PORTAL ADMIN =================
    Route::middleware('role:admin,operator')->prefix('admin')->name('admin.')->group(function (): void {
        // 1. Beranda Eksekutif (EIS)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('applications', AdminApplicationController::class)
            ->only(['index', 'show']);
        Route::post('/applications/{application}/reveal-nik', [AdminApplicationController::class, 'revealNik'])
            ->name('applications.reveal-nik');
        Route::get('/applications/{application}/whatsapp', [AdminApplicationController::class, 'whatsapp'])
            ->name('applications.whatsapp');
        Route::post('/applications/{application}/status', [AdminApplicationController::class, 'transition'])
            ->name('applications.transition');
        Route::post('/applications/{application}/reject', [AdminApplicationController::class, 'reject'])
            ->name('applications.reject');

        Route::resource('jobs', AdminJobOpeningController::class)
            ->except(['show'])
            ->parameters(['jobs' => 'jobOpening']);
        Route::patch('/jobs/{jobOpening}/toggle', [AdminJobOpeningController::class, 'toggle'])
            ->name('jobs.toggle');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/interns', [InternController::class, 'index'])->name('interns.index');
        Route::get('/interns/placements/{placement}/edit', [InternController::class, 'edit'])
            ->name('interns.placements.edit');
        Route::put('/interns/placements/{placement}', [InternController::class, 'update'])
            ->name('interns.placements.update');

        // 2. Calon Nasabah
        Route::get('/calon-nasabah', [CalonNasabahController::class, 'index'])->name('calon-nasabah.index');
        Route::post('/calon-nasabah', [CalonNasabahController::class, 'store'])->name('calon-nasabah.store');

        // 3. Pendaftar Magang & Fulltime
        Route::get('/pendaftar', [ApplicantManagementController::class, 'index'])->name('pendaftar.index');
        Route::patch('/pendaftar/{application}/status', [ApplicantManagementController::class, 'updateStatus'])
            ->name('pendaftar.update-status');

        // 4. Sertifikat
        Route::get('/sertifikat', [CertificateController::class, 'index'])->name('sertifikat.index');
        Route::post('/sertifikat/{id}/terbitkan', [CertificateController::class, 'issue'])
            ->name('sertifikat.issue');

        // 5. Pengaturan Akun & Profil
        Route::get('/pengaturan', [SettingController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan/profil', [SettingController::class, 'updateProfile'])->name('pengaturan.profile');
        Route::put('/pengaturan/password', [SettingController::class, 'updatePassword'])->name('pengaturan.password');
    });

    // Magang Dashboard
    Route::get('/magang/dashboard', fn () => view('dashboards.magang'))
        ->middleware('role:magang')
        ->name('magang.dashboard');

    // Karyawan Dashboard
    Route::get('/karyawan/dashboard', fn () => view('dashboards.karyawan'))
        ->middleware('role:karyawan')
        ->name('karyawan.dashboard');

    // Operator Admin Management CRUD
    Route::prefix('operator')->name('operator.')->middleware('role:operator')->group(function (): void {
        Route::resource('admins', AdminController::class)
            ->except(['show'])
            ->parameters(['admins' => 'user']);
    });
});
