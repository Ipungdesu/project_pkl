<?php

/*
|--------------------------------------------------------------------------
| Profil Perusahaan (Kop Surat Dokumen Resmi)
|--------------------------------------------------------------------------
|
| Dipakai untuk kop surat LoA / form penerimaan magang. Semua nilai berasal
| dari env dan default KOSONG: jangan mengisi nilai karangan di sini.
| Penerbitan dokumen ditolak selama App\Support\CompanyProfile::isComplete()
| bernilai false.
|
*/

return [
    'name' => env('COMPANY_NAME', ''),
    'branch' => env('COMPANY_BRANCH', ''),
    'address' => env('COMPANY_ADDRESS', ''),
    'phone' => env('COMPANY_PHONE', ''),
    'email' => env('COMPANY_EMAIL', ''),
    'letter_city' => env('COMPANY_LETTER_CITY', ''),
    'signatory_name' => env('COMPANY_SIGNATORY_NAME', ''),
    'signatory_title' => env('COMPANY_SIGNATORY_TITLE', ''),
];
