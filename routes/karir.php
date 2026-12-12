<?php

use App\Http\Controllers\Applicant\ProfileController;
use App\Http\Controllers\KarirController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route fitur karir
|--------------------------------------------------------------------------
| Dipisahkan dari routes/web.php untuk rute publik karir dan profil pelamar.
*/

Route::get('/lowongan/{id}', [KarirController::class, 'show'])
    ->whereNumber('id')
    ->name('lowongan.detail');

Route::get('/karir/lowongan-aktif', [KarirController::class, 'activeJobIds'])
    ->name('karir.lowongan.aktif');

Route::get('/pilih-jalur', function () {
    return redirect()->route('karir');
})->name('jalur');

Route::get('/profil/lengkapi', [ProfileController::class, 'careerWizard'])
    ->middleware(['auth', 'email.verified'])
    ->name('profil.lengkapi');

Route::get('/profil', [ProfileController::class, 'careerProfile'])
    ->middleware(['auth', 'email.verified', 'role:magang,karyawan'])
    ->name('profil');

Route::get('/riwayat-lamaran', [KarirController::class, 'history'])
    ->middleware(['auth', 'email.verified', 'role:magang,karyawan'])
    ->name('lamaran.riwayat');
