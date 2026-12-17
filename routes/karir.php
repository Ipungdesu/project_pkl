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
    ->middleware(['auth', 'email.verified'])
    ->name('profil');

Route::middleware(['auth', 'email.verified', 'role:magang'])
    ->prefix('pelamar/dokumen-terbit')
    ->name('applicant.issued-documents.')
    ->group(function (): void {
        Route::get('/', [ProfileController::class, 'issuedDocuments'])
            ->name('index');
        Route::get('/{issuedDocument}/pratinjau', [ProfileController::class, 'previewIssuedDocument'])
            ->name('preview');
        Route::get('/{issuedDocument}/cetak', [ProfileController::class, 'printIssuedDocument'])
            ->name('print');
        Route::get('/{issuedDocument}/unduh', [ProfileController::class, 'downloadIssuedDocument'])
            ->name('download');
    });

Route::get('/riwayat-lamaran', [KarirController::class, 'history'])
    ->middleware(['auth', 'email.verified', 'role:magang,karyawan'])
    ->name('lamaran.riwayat');
