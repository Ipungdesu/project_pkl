<?php

use App\Http\Controllers\KarirController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route Fitur Karir (Front-End Mock M1 - M4)
|--------------------------------------------------------------------------
| Dipisahkan dari routes/web.php agar mudah di-merge.
| Detail dan riwayat M3 terpisah dari placeholder profil M4.
*/

Route::get('/lowongan/{id}', [KarirController::class, 'show'])
    ->whereNumber('id')
    ->name('lowongan.detail');

Route::get('/pilih-jalur', function () {
    return view('karir.pilih-jalur');
})->name('jalur');

Route::get('/profil/lengkapi', function () {
    return view('karir.profil-lengkapi');
})->name('profil.lengkapi');

Route::get('/profil', function () {
    return view('karir.placeholder', [
        'pageTitle' => 'Profil Pelamar',
        'badgeText' => 'Milestone 4',
        'heading' => 'Profil Pelamar',
        'description' => 'Ringkasan profil dan dokumen pelamar sedang disiapkan.',
    ]);
})->name('profil');

Route::get('/riwayat-lamaran', [KarirController::class, 'history'])->name('lamaran.riwayat');

Route::get('/ubah-sandi', function () {
    return view('karir.placeholder', [
        'pageTitle' => 'Ubah Sandi',
        'badgeText' => 'Milestone 4',
        'heading' => 'Ubah Sandi',
        'description' => 'Pengaturan pembaruan kata sandi akun pelamar sedang disiapkan.',
    ]);
})->name('sandi');
