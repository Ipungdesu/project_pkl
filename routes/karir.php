<?php

use App\Http\Controllers\KarirController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route Fitur Karir (Front-End Mock M1 - M4)
|--------------------------------------------------------------------------
| Dipisahkan dari routes/web.php agar mudah di-merge.
| Detail, riwayat, dan halaman profil karir memakai modul publik.
*/

Route::get('/lowongan/{id}', [KarirController::class, 'show'])
    ->whereNumber('id')
    ->name('lowongan.detail');

Route::get('/karir/lowongan-aktif', [KarirController::class, 'activeJobIds'])
    ->name('karir.lowongan.aktif');

Route::get('/pilih-jalur', function () {
    return view('karir.pilih-jalur');
})->name('jalur');

Route::get('/profil/lengkapi', function () {
    return view('karir.profil-lengkapi');
})->name('profil.lengkapi');

Route::get('/profil', function () {
    return view('karir.profil');
})->name('profil');

Route::get('/riwayat-lamaran', [KarirController::class, 'history'])->name('lamaran.riwayat');

Route::get('/ubah-sandi', function () {
    return view('karir.ubah-sandi');
})->name('sandi');
