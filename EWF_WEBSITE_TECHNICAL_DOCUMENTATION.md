# Dokumentasi Teknis dan Analisis Proyek Website PT Equityworld Futures

---

## 1. Ringkasan Eksekutif

Proyek ini merupakan aplikasi web berbasis **Laravel 13** (`laravel/framework` `13.35.0` pada PHP `8.5.6`) yang dikembangkan sebagai platform informasi korporat, portal rekrutmen karyawan dan program magang, portal administrasi SDM/kepatuhan, portal operator sistem, serta fondasi Sistem Informasi Eksekutif (SIE) untuk **PT Equityworld Futures (EWF)** (dengan referensi operasional Jakarta Cyber 2 Tower dan cabang Surabaya Trillium pada materi antarmuka maupun *seeder*).

Berdasarkan audit langsung terhadap *source code*, rute (`85` rute non-vendor), *controller*, model Eloquent (`18` model), migrasi basis data (`23` file migrasi), *view* Blade, skrip JavaScript *frontend*, serta berkas pengujian (`24` berkas tes), aplikasi ini memiliki **arsitektur ganda (transisional)** antara implementasi *backend* Laravel + PostgreSQL yang telah matang pada sejumlah modul inti dan antarmuka *frontend* baru yang masih mengandung komponen *mock* (*localStorage*) maupun data *fallback* statis.

Ringkasan kondisi aktual implementasi:

- **Terealisasi Penuh (*Backend + UI Terintegrasi*):** Sistem autentikasi & keamanan OTP (registrasi, verifikasi email via OTP, login dengan *lockout* 5 percobaan gagal, *optional* 2FA login OTP, reset password via OTP), kontrol akses berbasis peran (*RBAC* 4 peran: `operator`, `admin`, `magang`, `karyawan`), Portal Operator (*dashboard* metrik operasional, manajemen akun user & admin, *audit trail* + ekspor CSV aman dari *formula injection*), pengelolaan lowongan kerja/magang (`Admin\JobOpeningController`), pengelolaan lamaran pelamar beserta unggah/unduh berkas privat (`Applicant\ApplicationController`, `Admin\ApplicationController`), enkripsi & *masking* NIK/telepon (`Profile` + `nik_hash`), pengelolaan penempatan magang (`Admin\InternController`), pendaftaran/direktori calon nasabah (`Admin\CalonNasabahController`), serta objek SQL tingkat lanjut PostgreSQL (*trigger*, *stored function* `fn_accept_application`, *view*, *materialized view*, dan *Row Level Security*).
- **Terealisasi Sebagian (*Hybrid / Ada Kesenjangan Sinkronisasi*):**
  - **Alur Karir Pelamar Publik (`/peluang-karir`, `/lowongan/{id}`, `/pilih-jalur`, `/profil`, `/profil/lengkapi`, `/riwayat-lamaran`, `/ubah-sandi`):** Katalog dan detail lowongan sudah membaca PostgreSQL (`KarirController`) dan pemilihan jalur memanggil endpoint backend (`POST /pelamar/jalur`), namun pengisian biodata/resume, unggah dokumen wizard, tombol *"Lamar Posisi Ini"*, riwayat lamaran, simulasi LoA/Sertifikat, dan ubah sandi pada rute `/profil*`, `/riwayat-lamaran`, `/ubah-sandi` masih berjalan pada *mock layer* `localStorage` (`public/js/career-mock.js`). Di sisi lain, modul pelamar *server-side* yang terhubung penuh ke database berada di prefix `/pelamar/*` (`Applicant\ProfileController`, `Applicant\JobOpeningController`, `Applicant\ApplicationController`), tetapi menggunakan tampilan Blade sederhana yang belum ditautkan ke menu navigasi publik baru.
  - **Panel Admin (`layouts/admin` vs `layouts/app`):** Antarmuka baru (`admin/dashboard`, `admin/pendaftar`, `admin/calon-nasabah`, `admin/sertifikat`, `admin/pengaturan`) memiliki beberapa tombol aksi berbasis `alert(...)` (ekspor laporan, persetujuan massal, tambah pelamar manual, unggah foto profil, keluar dari perangkat lain), data *fallback* statis ketika query kosong/gagal, serta beberapa bug pencatatan `ActivityLog`/`ApplicationStatusHistory` pada `ApplicantManagementController`, `CalonNasabahController`, dan `CertificateController`. Sementara itu, modul admin *server-side* yang tervalidasi penuh (`admin/applications/*`, `admin/employees`, `admin/interns`) tidak tertaut pada bilah navigasi `layouts/admin.blade.php`.
- **Belum Terintegrasi / Belum Diimplementasikan:**
  - **Sistem Informasi Eksekutif (SIE) Analitik Lanjutan:** Grafik tren dan donat pada `admin/dashboard.blade.php` masih berupa SVG statis *hardcoded*. Tabel analitik `dashboard_daily_stats`, `etl_runs`, *view* `v_application_funnel`, `v_job_applicant_counts`, dan `mv_monthly_applications` telah tersedia di database dan *seeder* (`DashboardStatsSeeder`), tetapi belum dikonsumsi oleh `Admin\DashboardController` dan belum memiliki *Artisan command* `etl:run`. Fitur **Drilldown Analysis** dan **What-if Analysis** **belum diimplementasikan**.
  - **CMS Konten Perusahaan & Berita/FAQ:** Tabel `site_contents`, `carousel_slides`, dan `gallery_items` sudah ada di migrasi dan model, tetapi belum memiliki *controller*, rute, maupun halaman CRUD/publik untuk mengelolanya atau menampilkannya di `welcome.blade.php` dan `about.blade.php`.
  - **Eksekusi Pengujian Otomatis di Lingkungan Audit:** Terdapat 24 berkas tes di repositori, namun saat dijalankan pada lingkungan sandbox saat ini, PHPUnit gagal membuka `vendor/autoload.php` (*exit code* 1), sehingga eksekusi *pass/fail* tidak dapat diverifikasi secara langsung pada sesi ini.

---

## 2. Gambaran Umum Proyek

| Atribut Proyek | Keterangan Berdasarkan Bukti Proyek |
|---|---|
| **Nama Proyek** | Website Korporat & Sistem Rekrutmen PT Equityworld Futures (EWF) (pada `composer.json` masih menggunakan nama kerangka bawaan `laravel/laravel`; identitas proyek di seluruh *view* dan konfigurasi menggunakan nama **PT Equityworld Futures**). |
| **Direktori Proyek** | Root repositori Laravel (`project_pkl`). |
| **Jenis Aplikasi** | Aplikasi Web Monolitik *Server-Side Rendered* (Laravel Blade) dengan progresif *enhancement* JavaScript vanilla (*fetch fragment* katalog karir, SPA *pane swap* autentikasi, dan modul *mock* karir `localStorage`). |
| **Hubungan dengan PT Equityworld Futures** | Aplikasi dikembangkan sebagai portal resmi informasi profil perusahaan, legalitas pialang berjangka (BAPPEBTI, BBJ/JFX, KBI), rekrutmen karyawan penuh waktu (*fulltime*) dan peserta magang (termasuk program MBKM), pengelolaan data prospek calon nasabah, serta portal administrasi dan pengawasan internal EWF. |
| **Target Pengguna** | 1. Pengunjung publik (calon pelamar & pencari informasi perusahaan)<br>2. Pelamar jalur Magang (`magang`) dan Karyawan (`karyawan`)<br>3. Administrator HRD / Kepatuhan (`admin`)<br>4. Operator Sistem (`operator`) |

### Proses Bisnis Utama yang Didukung

Berdasarkan implementasi rute dan *controller* yang terverifikasi:

1. **Publikasi Profil Korporat & Peluang Karir:** Menampilkan profil legalitas, visi-misi, alur rekrutmen, serta katalog lowongan kerja/magang aktif yang diambil dari basis data.
2. **Registrasi & Autentikasi Keamanan Berlapis:** Pendaftaran akun pelamar dengan verifikasi email OTP, login dengan proteksi *account lockout*, reset sandi OTP, serta dukungan opsional OTP 2FA saat login.
3. **Rekrutmen Karyawan & Magang:** Pengisian profil terenkripsi (NIK & telepon), pengajuan lamaran, pengunggahan berkas persyaratan privat, peninjauan berjenjang (`submitted` -> `in_review` -> `interview` -> `accepted` / `rejected`), hingga pencatatan penempatan magang (*intern placement*) dan penerbitan dokumen sertifikat.
4. **Administrasi Calon Nasabah:** Pencatatan dan pencarian prospek calon nasabah walk-in/rujukan oleh admin (`calon_nasabahs`).
5. **Tata Kelola Akun & Audit Sistem (Operator):** Pembuatan/pengelolaan akun admin, penangguhan/aktivasi akun pengguna, reset kredensial admin, pemantauan metrik sistem, dan ekspor *audit trail*.

---

## 3. Latar Belakang dan Tujuan Sistem

### Latar Belakang Bisnis

PT Equityworld Futures bergerak di bidang pialang berjangka komoditi dan derivatif yang berada di bawah pengawasan regulasi ketat (BAPPEBTI, PT Bursa Berjangka Jakarta / JFX, dan PT Kliring Berjangka Indonesia). Perusahaan membutuhkan media digital resmi yang mampu mempresentasikan profil dan kepatuhan hukum perusahaan secara profesional sekaligus menertibkan proses rekrutmen talenta baru (karyawan profesional maupun mahasiswa magang) serta pencatatan administrasi terkait.

*(Catatan: Dokumen Proposal/BRS resmi dari perusahaan tidak ditemukan di repositori; latar belakang bisnis di atas disimpulkan dari konten resmi yang tertulis di `resources/views/welcome.blade.php`, `resources/views/about.blade.php`, `resources/views/karir.blade.php`, serta deskripsi modul di kode sumber. Detail latar belakang non-teknis di luar kode sumber belum dapat diverifikasi dari source code atau dokumentasi proyek yang tersedia.)*

### Permasalahan yang Ingin Diselesaikan

Berdasarkan fitur-fitur yang dibangun dalam kode sumber:

1. Ketersediaan informasi resmi mengenai legalitas perusahaan, visi-misi, dan alur seleksi secara terpusat untuk publik.
2. Kebutuhan pengelolaan lowongan kerja dan magang yang terstruktur (pembatasan kuota, tenggat waktu, pemisahan jalur `magang` vs `kerja`, serta pencegahan lamaran ganda).
3. Perlindungan data pribadi pelamar yang sensitif (seperti NIK dan nomor HP) melalui enkripsi di sisi server, *blind index* untuk pencegahan duplikasi NIK, penyimpanan dokumen lamaran di disk privat, dan pencatatan log saat admin membuka NIK.
4. Keterlacakan perubahan status lamaran (*audit history* via *trigger* database) dan jejak aktivitas keamanan (*activity logs*).
5. Kebutuhan pemisahan kewenangan antara pengelola SDM (`admin`) dan pengelola keamanan/akun sistem (`operator`), serta ringkasan eksekutif (SIE) bagi pengambil keputusan.

### Evaluasi Pencapaian Tujuan Bisnis

| Tujuan Bisnis | Status Implementasi Aktual | Bukti Verifikasi |
|---|---|---|
| 1. Menyediakan informasi profil perusahaan | **Terimplementasi (Statis Blade)** | `welcome.blade.php`, `about.blade.php`; tabel `site_contents`/`carousel_slides`/`gallery_items` belum dihubungkan ke UI. |
| 2. Mendukung rekrutmen karyawan | **Terimplementasi (Backend Penuh + UI Terpisah)** | Alur *server-side* lengkap di `/pelamar/*` dan `/admin/applications/*`; UI publik `/peluang-karir` & `/lowongan/{id}` terhubung ke DB untuk katalog, tetapi aksi lamar & profil pada `/profil*` masih memakai *mock* `localStorage`. |
| 3. Mendukung rekrutmen magang | **Terimplementasi (Backend Penuh + UI Terpisah)** | Sama seperti poin 2, ditambah entitas `intern_details`, `intern_placements` (otomatis via `fn_accept_application`), dan `issued_documents` (`CertificateController`, `InternController`). |
| 4. Menyediakan alat administratif pengelolaan website & rekrutmen | **Terimplementasi Sebagian** | Manajemen lowongan (`Admin\JobOpeningController`), review lamaran (`Admin\ApplicationController`), penempatan magang (`InternController`), calon nasabah (`CalonNasabahController`), dan manajemen akun/audit (`Operator\UserController`, `AuditTrailController`) berfungsi. Namun manajemen konten website (`site_contents`, berita, galeri) belum ada, dan beberapa tombol UI di panel `layouts/admin` masih berupa `alert(...)`. |
| 5. Menyediakan informasi eksekutif & analisis rekrutmen (SIE) | **Terimplementasi Sebagian / Fondasi Database** | KPI ringkasan *real-time* ada di `Operator\DashboardController` dan sebagian di `Admin\DashboardController`; struktur tabel `dashboard_daily_stats`, `etl_runs`, *view* & *materialized view* SQL sudah ada. Namun grafik di `admin/dashboard.blade.php` masih statis, tidak ada Drilldown maupun What-if Analysis. |

---

## 4. Ruang Lingkup Sistem

### Fitur dalam Ruang Lingkup (Terdapat dalam Kode Sumber)

- **Area Publik:** Halaman Beranda (`/`), Tentang Kami (`/tentang`), Peluang Karir & Pencarian Katalog Lowongan (`/peluang-karir`), dan Detail Lowongan (`/lowongan/{id}`).
- **Area Autentikasi & Akun:** Registrasi pelamar, Verifikasi Email OTP, Login (dengan *lockout* & opsional 2FA OTP), Lupa/Reset Password OTP, Logout.
- **Area Pelamar (`magang` & `karyawan`):**
  - Jalur *backend* terautentikasi (`/pelamar/profil`, `/pelamar/lowongan`, `/pelamar/lamaran`, `/dokumen-lamaran/{document}`, `POST /pelamar/jalur`).
  - Jalur *UI karir* (`/pilih-jalur`, `/profil`, `/profil/lengkapi`, `/riwayat-lamaran`, `/ubah-sandi`) yang saat ini masih beroperasi menggunakan *mock* `localStorage` kecuali `POST /pelamar/jalur`.
- **Area Admin (`admin` dan sebagian dapat diakses `operator`):**
  - Dashboard SIE (`/admin/dashboard`)
  - Calon Nasabah (`/admin/calon-nasabah`)
  - Pendaftar Ringkas (`/admin/pendaftar`) & Detail Review Lamaran (`/admin/applications`, `/admin/applications/{application}`)
  - Kelola Lowongan (`/admin/jobs/*`)
  - Kelola Karyawan (`/admin/karyawan`, `/admin/employees`) & Penempatan Magang (`/admin/magang`, `/admin/interns`)
  - Sertifikat (`/admin/sertifikat`)
  - Pengaturan Akun Admin (`/admin/pengaturan`)
- **Area Operator (`operator`):**
  - Overview Sistem (`/operator/dashboard`)
  - Manajemen User & Akun Admin (`/operator/users/*`)
  - Audit Trail & Ekspor CSV (`/operator/audit`, `/operator/audit/export`)

### Fitur di Luar Ruang Lingkup / Belum Tersedia

- Modul transaksi perdagangan berjangka/nasabah (*trading platform*).
- Modul Berita, FAQ, Manajemen Cabang dinamis, dan CMS *Site Content* / *Carousel* / *Gallery*.
- Pengiriman notifikasi email status lamaran otomatis atau integrasi API WhatsApp Gateway (fitur WhatsApp hanya berupa *redirect* tautan `https://wa.me/...`).
- Modul Drilldown Analysis, What-if Analysis, dan *scheduler/command* `etl:run` otomatis.
- Halaman unduh PDF/rendering HTML LoA dan Sertifikat resmi dari `document_templates` untuk pelamar maupun admin.

---

## 5. Teknologi dan Lingkungan Pengembangan

Seluruh versi dan teknologi berikut diverifikasi langsung melalui `composer.json`, `package.json`, `php -v`, `php artisan --version`, `composer show --direct`, `vite.config.js`, `.env.example`, `config/*`, dan berkas *view*.

### 5.1 *Backend* & *Runtime*

| Teknologi | Versi Terverifikasi | Peran dalam Proyek | Bukti Lokasi File |
|---|---|---|---|
| **PHP** | `8.5.6` (syarat `composer.json`: `^8.3`) | Bahasa pemrograman sisi server, menggunakan fitur PHP 8 seperti atribut `#[Fillable]`, `#[Hidden]`, *match expression*, *typed properties*, dan `readonly` constructor promotion. | `composer.json:9`, `app/Models/*.php`, output `php -v` |
| **Laravel Framework** | `13.35.0` (`^13.17`) | Kerangka kerja utama MVC, routing, middleware, Eloquent ORM, validasi FormRequest, Policy/Gate, Mail, Cache, RateLimiter, dan Artisan CLI. | `composer.json:10`, `bootstrap/app.php`, output `php artisan --version` |
| **Laravel Tinker** | `3.0.2` (`^3.0`) | REPL interaktif untuk debugging dan inspeksi model melalui Artisan. | `composer.json:11` |
| **Laravel Boost** | `2.10.4` (`^2.10`, *dev*) | Server MCP dan panduan kontekstual untuk asisten coding AI dalam pengembangan Laravel. | `composer.json:15`, `.mcp.json`, `boost.json` |
| **Laravel Breeze** | `2.4` (`^2.4`, *dev*) | Kerangka awal *scaffolding* autentikasi (telah dikustomisasi dengan alur OTP dan halaman auth kustom; `routes/auth.php` tidak lagi dimuat). | `composer.json:16`, `routes/web.php:239` |
| **Laravel Pint** | `1.32.1` (`^1.27`, *dev*) | *Code formatter* resmi PHP sesuai standar proyek Laravel. | `composer.json:19` |
| **Laravel Pail & PAO** | `1.2.7` & `1.1.5` (*dev*) | Pemantauan log real-time dan optimasi output pengujian untuk agen AI. | `composer.json:17-18` |
| **PHPUnit** | `12.5.39` (`^12.5.12`, *dev*) | Kerangka kerja pengujian otomatis (Unit & Feature test). | `composer.json:22`, `phpunit.xml` |
| **Mockery & FakerPHP** | `1.6.15` & `1.24.1` (*dev*) | *Mocking* dependensi pengujian (mis. `Mail`/`Log`) dan generator data dummy (`UserFactory`). | `composer.json:14,20`, `database/factories/UserFactory.php` |

### 5.2 *Frontend*, *Templating*, dan *Build Tools*

| Teknologi | Versi Terverifikasi | Peran dalam Proyek | Bagian Aplikasi Pengguna | Bukti Lokasi File |
|---|---|---|---|---|
| **Blade Template Engine** | Bawaan Laravel `13.35.0` | *Templating engine* sisi server untuk seluruh tampilan publik, autentikasi, pelamar, admin, operator, dan email OTP. | Seluruh modul antarmuka | `resources/views/**/*.blade.php` |
| **Tailwind CSS (Vite Plugin)** | `^4.0.0` (`@tailwindcss/vite`: `^4.0.0`) | Kompilasi utilitas CSS modern dengan tema kustom `@theme` (`ewf-orange`, `ewf-amber`, `font-ewf`). | Digunakan khusus oleh **Panel Operator** via `@vite`. | `package.json:10,13`, `resources/css/app.css`, `resources/views/layouts/operator.blade.php:12` |
| **Tailwind CSS CDN** | CDN `https://cdn.tailwindcss.com` | *Runtime styling* berbasis konfigurasi JS inline untuk palet desain EWF. | Digunakan oleh **Website Publik**, **Halaman Auth**, **Panel Admin**, dan **Portal Pelamar (`layouts/app`)**. | `layouts/public.blade.php:21`, `layouts/admin.blade.php:15`, `layouts/auth.blade.php:14`, `layouts/app.blade.php:13` |
| **Vite & Laravel Vite Plugin** | `^8.0.0` & `^3.1` | *Bundler* aset `resources/css/app.css` dan `resources/js/app.js` serta integrasi font lokal Bunny Fonts (`Instrument Sans`). | Menghasilkan `public/build/manifest.json` untuk Panel Operator. | `vite.config.js`, `package.json:12,14`, `public/build/manifest.json` |
| **JavaScript Vanilla (ES5/ES6 IIFE)** | Tanpa *framework* JS (tanpa React/Vue/Alpine/Chart.js) | Menangani *fetch* fragmen katalog karir, transisi SPA halaman auth, komponen password/OTP, animasi 3D globe `<canvas>`, serta *mock layer* karir berbasis `localStorage`. | Publik, Auth, Karir. | `public/js/career-*.js`, `public/assets/js/auth.js`, `public/assets/js/globe.js` |
| **Google Fonts & Material Symbols** | Eksternal CDN | Tipografi (`Plus Jakarta Sans`, `Inter`, `JetBrains Mono`) dan ikon UI (`Material Symbols Outlined`). | Publik, Auth, Admin, Operator. | `layouts/admin.blade.php:12-13`, `layouts/operator.blade.php:10-11` |

### 5.3 Basis Data, Penyimpanan, Sesi, dan Layanan Eksternal

| Komponen | Konfigurasi / Teknologi | Peran & Bukti |
|---|---|---|
| **DBMS Utama (Target/Produksi)** | **PostgreSQL (Supabase)** | Dibuktikan oleh penggunaan fitur khusus PostgreSQL pada migrasi: tipe `jsonb`, operator `ilike`, `ALTER TABLE ... DISABLE/ENABLE TRIGGER`, `PL/pgSQL` trigger & stored function (`fn_accept_application`), `MATERIALIZED VIEW`, `FILTER (WHERE ...)`, `CHECK` constraint PostgreSQL, serta migrasi `enable_rls_on_public_tables.php` (khusus Supabase PostgREST). |
| **DBMS Pengujian Lokal / Fallback** | **SQLite** (`:memory:` / `database.sqlite`) | Dikonfigurasi pada `.env.example:23` dan `phpunit.xml:26-27` (digunakan oleh `OperatorPortalTestCase` dan `OtpServiceTest`). |
| **Session & Cache** | `database` driver (`sessions` table) & `file` cache (`config/karir.php`) | `.env.example:30,40`; `Operator\UserController::revokeDatabaseSessions()` menghapus sesi aktif di tabel `sessions`. Katalog publik `KarirController` memakai `Cache::store('file')` dengan TTL 30 detik (`config/karir.php:4`). |
| **Filesystem / Storage** | Disk `local` (`storage/app/private`) & `public` (`storage/app/public`) | `config/filesystems.php:33-48`. Berkas dokumen pelamar disimpan privat di disk `local` (`Applicant\ApplicationController:74`); gambar lowongan disimpan di disk `public` (`Admin\JobOpeningController:181`). |
| **Mail** | Laravel `Mail` (`OtpMail`, `PasswordResetOtpMail`) | Pengiriman kode OTP sinkron untuk `email_verify` dan `login_2fa`, serta *deferred* (`defer()`) untuk `forgot_password`. Konfigurasi SMTP/mailer aktual bergantung pada `.env` (pada `.env.example:50` bernilai `log`). |
| **Integrasi Eksternal Lain** | WhatsApp Web URL (`https://wa.me/...`), Unsplash (URL gambar placeholder pada `karir.blade.php` & `welcome.blade.php`), Google Fonts & Tailwind CDN | Tidak ada integrasi SDK API pihak ketiga (tidak ada Stripe, Midtrans, S3 aktif, atau API Bappebti/KBI). |

---

## 6. Arsitektur Sistem

### 6.1 Pola Arsitektur Keseluruhan

Aplikasi menerapkan arsitektur **Monolitik MVC (*Model–View–Controller*) Berbasis Laravel** yang diperkaya dengan beberapa lapisan pendukung:

1. **Routing & Middleware Pipeline (`routes/web.php`, `routes/karir.php`, `bootstrap/app.php`):**
   - Middleware global `SecurityHeaders` menyuntikkan header keamanan HTTP pada setiap respons.
   - Middleware rute `auth`, `email.verified` (`EnsureEmailIsVerified`), `role:...` (`RoleMiddleware`), dan `throttle:...` (`RateLimiter`).
2. **Controllers & Form Requests (`app/Http/Controllers/`, `app/Http/Requests/`):**
   - Controller dipisahkan berdasarkan domain pengguna: `Auth\*`, `Applicant\*`, `Admin\*`, `Operator\*`, serta controller publik (`KarirController`, `AuthController`).
   - Sebagian operasi Admin dan seluruh operasi Operator memakai *FormRequest* khusus untuk otorisasi dan validasi input.
3. **Domain Services, Policies & Presenters (`app/Services/`, `app/Policies/`, `app/Support/`):**
   - Logika OTP dipusatkan di `OtpService` dan `OtpDeliveryService`; pencatatan audit autentikasi di `AuthActivityLogger`.
   - Otorisasi level *record* menggunakan `ApplicationPolicy` dan `IssuedDocumentPolicy`.
   - Pemformatan data lowongan publik dienkapsulasi di `KarirJobPresenter`.
4. **Models & Database Logic (`app/Models/`, `database/migrations/`):**
   - Eloquent ORM menangani relasi, *casting*, enkripsi atribut (`Profile::$nik_encrypted`, `Profile::$phone_encrypted`, `User::$two_factor_secret`), dan *scope* (`JobOpening::scopeOpen`).
   - Sebagian logika integritas dan analitik berada langsung di lapisan PostgreSQL (*trigger* `trg_application_status_history`, `trg_user_role_change`, *stored function* `fn_accept_application`, *view* dan *materialized view*).
5. **Frontend Dual-Pattern:**
   - *Server-Rendered Blade* murni pada Panel Operator, Auth, dan `/pelamar/*`.
   - *Hybrid Server + Client Mock* pada modul karir publik (`/peluang-karir` memakai *fragment fetch* HTML via header `X-Career-Fragment: catalog`, sedangkan `/profil*` dan `/riwayat-lamaran` merender kontainer kosong dari Blade lalu diisi DOM oleh JS dari `localStorage`).

### 6.2 Diagram Arsitektur Sistem

```mermaid
flowchart LR
    User["Pengguna (Publik / Pelamar / Admin / Operator)"] --> Web["Web Browser (Blade + Tailwind + Vanilla JS)"]
    Web -->|HTTP/HTTPS + CSRF| Router["Laravel Router (routes/web.php & karir.php)"]
    Router --> MW["Middleware Pipeline (SecurityHeaders, auth, email.verified, role, throttle)"]
    MW --> Ctrl["Controllers (Auth / Applicant / Admin / Operator / Karir)"]
    Ctrl --> Val["FormRequest / Inline Validation & Policies"]
    Val --> Svc["Services (OtpService, OtpDeliveryService, AuthActivityLogger)"]
    Val --> Model["Eloquent Models (18 Models + Enkripsi Crypt/HMAC)"]
    Model --> DB["PostgreSQL / Supabase (23 Migrations, Triggers, fn_accept_application, Views, RLS)"]
    Ctrl --> Storage["Filesystem Storage (local: private docs, public: job images)"]
    Svc --> Mail["Mail Transport (OtpMail)"]
    Web -.->|Mock M2-M5 pada /profil* & /riwayat-lamaran| LS["Browser localStorage (career-mock.js)"]
```

### 6.3 Contoh Alur Permintaan (*Request Flow*) Representatif

#### Alur A: Pengajuan dan Pemrosesan Lamaran (*Server-Side* Terintegrasi)
1. **Request Masuk:** Pelamar terautentikasi mengakses `POST /pelamar/lowongan/{jobOpening}/lamar` (`applicant.jobs.apply`).
2. **Middleware:** `SecurityHeaders` -> `auth` -> `email.verified` (`EnsureEmailIsVerified`) -> `role:magang,karyawan` (`RoleMiddleware`).
3. **Controller (`Applicant\JobOpeningController::apply`):**
   - Memeriksa kelengkapan profil via `$user->hasCompleteApplicantProfile()`.
   - Memvalidasi kesesuaian tipe lowongan (`magang` vs `kerja`) dengan peran user dan status aktif/`deadline` lowongan (`JobOpening::open()`).
   - Memastikan belum ada lamaran duplikat, lalu membuat baris `Application` berstatus `draft`.
4. **Trigger Database (`trg_application_status_history`):** Secara otomatis menyisipkan baris awal ke `application_status_history` dan `activity_logs` (`application_created`).
5. **Unggah & Kirim:** Pelamar mengunggah berkas ke `storage/app/private/applications/{id}/<uuid>.<ext>` via `ApplicationController::storeDocument`, lalu mengirim via `ApplicationController::submit` sehingga status berubah menjadi `submitted`.
6. **Respons:** Browser diarahkan ulang (*redirect*) dengan *flash session* ke `applicant.applications.show`.

---

## 7. Struktur Direktori Proyek

Berikut pohon direktori proyek yang disederhanakan pada komponen bermakna (mengabaikan `vendor/`, `node_modules/`, dan berkas terkompilasi berulang):

```text
project_pkl/
├── app/
│   ├── Exceptions/                 # OtpRateLimitException.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/              # 9 controller (Dashboard, Application, ApplicantManagement, JobOpening, Intern, Employee, CalonNasabah, Certificate, Setting)
│   │   │   ├── Applicant/          # 3 controller (Profile, JobOpening, Application)
│   │   │   ├── Auth/               # 5 controller (AuthenticatedSession, RegisteredUser, EmailVerification, LoginOtp, PasswordOtp)
│   │   │   ├── Operator/           # 4 controller (Dashboard, User, AuditTrail, Admin[legacy])
│   │   │   ├── AuthController.php  # View rendering halaman auth
│   │   │   └── KarirController.php # Katalog & detail lowongan publik
│   │   ├── Middleware/             # EnsureEmailIsVerified, RoleMiddleware, SecurityHeaders
│   │   └── Requests/               # FormRequests untuk Admin (5) dan Operator (6)
│   ├── Mail/                       # OtpMail, PasswordResetOtpMail
│   ├── Models/                     # 18 model Eloquent
│   ├── Policies/                   # ApplicationPolicy, IssuedDocumentPolicy
│   ├── Providers/                  # AppServiceProvider (Gate policies & RateLimiter)
│   ├── Services/                   # OtpService, OtpDeliveryService, AuthActivityLogger
│   └── Support/                    # KarirJobPresenter
├── bootstrap/                      # app.php (routing, middleware, exception), providers.php
├── config/                         # app, auth, cache, database, filesystems, karir, mail, otp, session, dll.
├── database/
│   ├── factories/                  # UserFactory.php
│   ├── migrations/                 # 23 file migrasi (skema inti, PostgreSQL objects, RLS, tambahan)
│   └── seeders/                    # 8 seeder demo & prototipe ETL (DatabaseSeeder, DashboardStatsSeeder, dll.)
├── docs/                           # backend-contract.md, otp-security-design.md
├── public/
│   ├── assets/                     # Gambar aset perusahaan & public/assets/js/{auth,globe}.js
│   ├── build/                      # Aset hasil Vite build (app.css, app.js, fonts, manifest.json)
│   └── js/                         # 8 skrip modul karir publik & mock (career-*.js)
├── resources/
│   ├── css/                        # app.css (Tailwind v4 @theme untuk Panel Operator)
│   ├── js/                         # app.js, auth.js, globe.js
│   ├── mockups/operator/           # overview.html (referensi desain operator)
│   └── views/
│       ├── admin/                  # Views panel admin (dashboard, pendaftar, calon-nasabah, sertifikat, pengaturan, jobs/*, applications/*, interns/*, employees/*)
│       ├── applicant/              # Views server-side pelamar (profile/*, jobs/*, applications/*)
│       ├── auth/                   # login, register, otp, forgot, password-reset, + legacy (verify, reset, done)
│       ├── dashboards/             # magang, karyawan, + legacy (admin, operator)
│       ├── emails/                 # otp.blade.php, password-reset-otp.blade.php
│       ├── karir/                  # lowongan-detail, _katalog, pilih-jalur, profil, profil-lengkapi, riwayat-lamaran, ubah-sandi, not-found, placeholder
│       ├── layouts/                # public, auth, admin, operator, app, guest
│       ├── operator/               # dashboard, users/*, audit/*, + legacy admins/*
│       ├── partials/               # navbar-user.blade.php
│       ├── welcome.blade.php       # Beranda publik
│       ├── about.blade.php         # Tentang Kami publik
│       └── karir.blade.php         # Peluang Karir publik
├── routes/                         # web.php, karir.php, console.php, auth.php (tidak aktif)
├── tests/                          # 24 berkas pengujian (Unit & Feature: Admin, Applicant, Auth, Models, Operator)
├── CATATAN_BACKEND.md              # Catatan audit integrasi frontend-backend internal tim
├── composer.json & package.json    # Definisi dependensi PHP dan JS
└── vite.config.js & phpunit.xml    # Konfigurasi Vite bundler dan PHPUnit
```

**Temuan Penting pada Struktur:** Terdapat duplikasi aset JS autentikasi antara `resources/js/{auth,globe}.js` dan `public/assets/js/{auth,globe}.js` (yang dimuat `layouts/auth.blade.php` adalah salinan di `public/assets/js/`). Selain itu, terdapat berkas warisan (*legacy*) yang sudah tidak dirutekan di `routes/web.php`, yaitu `routes/auth.php`, `Operator\AdminController`, `resources/views/operator/admins/*`, `resources/views/dashboards/{admin,operator}.blade.php`, `resources/views/auth/{verify,reset}.blade.php`, dan `App\Mail\PasswordResetOtpMail`.

---

## 8. Hak Akses dan Autentikasi

### 8.1 Daftar Peran (*User Roles*)

Berdasarkan skema kolom `users.role` (`nullable`, nilai enum `operator`, `admin`, `magang`, `karyawan` pada migrasi `2026_11_16_100001` dan `2026_12_03_033915`) serta implementasi `RoleMiddleware` dan `routes/web.php`:

| Peran (`users.role`) | Deskripsi | Rute Landing Setelah Login | Akses Fitur Utama |
|---|---|---|---|
| **Pengunjung Publik (*Guest*)** | Pengguna belum login | `/` (`beranda`) | Beranda, Tentang Kami, Peluang Karir, Detail Lowongan, Registrasi, Login, Lupa Password, serta halaman UI karir tanpa middleware auth (tetapi fungsi mock). |
| **Pelamar Baru (`null`)** | Akun baru hasil registrasi sebelum memilih jalur | `/` (`beranda`) | Dapat memilih jalur melalui `POST /pelamar/jalur` (`/pilih-jalur`), mengubah profil di jalur karir UI. Belum bisa mengakses `/magang/dashboard`, `/karyawan/dashboard`, atau `/pelamar/*` karena middleware `role:magang,karyawan`. |
| **Pelamar Magang (`magang`)** | Pelamar program magang / MBKM | `/` (`beranda`) | Akses `/magang/dashboard` & `/pelamar/*` (hanya melihat/melamar lowongan tipe `magang`, dokumen wajib `cv`, `ktp`, `transkrip`). Dapat mengakses `/dokumen-lamaran/{document}` miliknya. |
| **Pelamar Karyawan (`karyawan`)** | Pelamar posisi kerja penuh waktu | `/` (`beranda`) | Akses `/karyawan/dashboard` & `/pelamar/*` (hanya melihat/melamar lowongan tipe `kerja`, dokumen wajib `cv`, `ktp`). Dapat mengakses `/dokumen-lamaran/{document}` miliknya. |
| **Administrator (`admin`)** | Pengelola SDM, lowongan, lamaran, nasabah, sertifikat | `/admin/dashboard` (`admin.dashboard`) | Seluruh rute di bawah prefix `/admin/*` (Dashboard SIE, Calon Nasabah, Pendaftar, Lowongan, Lamaran + reveal NIK + WhatsApp + terima/tolak, Karyawan, Magang/Placement, Sertifikat, Pengaturan) dan unduh dokumen lamaran. Dilarang (`403`) mengakses `/operator/*`. |
| **Operator Sistem (`operator`)** | Pengelola identitas/akses, audit trail, dan pengawas sistem | `/operator/dashboard` (`operator.dashboard`) | Seluruh rute `/operator/*` (Overview, Kelola User & Admin, Audit Trail & CSV Export) **dan** mayoritas rute `/admin/*` karena grup admin memakai `role:admin,operator`—**kecuali** `Admin\JobOpeningController` yang memanggil `$this->authorizePanel()` khusus `isAdmin()` (sehingga operator mendapat `403` saat mengakses `/admin/jobs*`, meskipun pada `operator/dashboard.blade.php:13` terdapat tombol pintasan ke `admin.jobs.index`). |

### 8.2 Alur Autentikasi, Verifikasi, dan Keamanan Sesi

1. **Proses Registrasi (`POST /register` -> `RegisteredUserController::store`):**
   - Middleware: `guest`, `throttle:5,1`, `throttle:otp-public`.
   - Validasi: `name` (`required|string|max:255`), `email` (`required|lowercase|email|unique:users`), `password` (`required|confirmed|Rules\Password::defaults()`).
   - Server **mengabaikan** input peran dari klien (`role` dipaksa `null`, `status` dipaksa `active`) dan otomatis membuat baris `profiles` awal berisi `full_name`.
   - Sesi diregenerasi, `email_verification_user_id` disimpan di sesi, dan `OtpService::issue($user, 'email_verify')` menerbitkan OTP 6 digit yang dikirim via `OtpDeliveryService::send()` (`OtpMail`), lalu redirect ke `GET /verifikasi`.
   - *Catatan UI:* Form registrasi (`auth/register.blade.php`) menampilkan checkbox persetujuan kebijakan privasi dan elemen reCAPTCHA visual di `auth.js`, namun validasi *captcha* dan checkbox `agree` hanya berjalan di sisi klien (*JavaScript*), tidak divalidasi di *backend*.

2. **Verifikasi Email OTP (`GET/POST /verifikasi` -> `EmailVerificationController`):**
   - Memvalidasi 6 digit OTP terhadap hash HMAC-SHA256 di tabel `otp_codes` dengan *row lock* (`lockForUpdate`).
   - Jika valid: mengisi `email_verified_at = now()`, mencatat `otp_verified` & `email_verified` di `activity_logs`, melakukan `Auth::login($user)`, meregenerasi sesi, dan redirect sesuai peran.

3. **Proses Login (`POST /login` -> `AuthenticatedSessionController::store`):**
   - Menggunakan transaksi DB dengan `lockForUpdate()` pada record `User`.
   - Menolak user tidak ditemukan, `status !== 'active'` (*suspended*), atau `locked_until` masih di masa depan.
   - Kegagalan password menaikkan `failed_login_count`; pada kegagalan ke-5, `locked_until` diset `+15 menit` dan dicatat ke `activity_logs` (`login_failed`, `lockout`).
   - Jika kredensial benar tetapi `email_verified_at === null`, user tidak diizinkan masuk dan langsung diarahkan ke alur verifikasi OTP email.
   - Jika `config('otp.login_enabled')` bernilai `true` dan `user->role` termasuk dalam `config('otp.login_roles')`, user masuk fase `login_2fa` tertunda di sesi (maksimal 10 menit) menuju `/login/verify-otp` (`LoginOtpController`). Default di `.env.example` dan `config/otp.php` adalah `false`.
   - Jika lolos, `Auth::login()` dipanggil dan sesi diregenerasi.

4. **Lupa Password & Reset Password OTP (`PasswordOtpController`):**
   - `POST /lupa-password` (dibatasi `throttle:password-otp` 3x/15 menit per HMAC(email+IP) dan `throttle:otp-public`) selalu mengembalikan respons generik *"Jika email terdaftar, kode OTP telah dikirim."* untuk mencegah *user enumeration*, dan mengirim email OTP secara *deferred* (`defer()`).
   - Verifikasi OTP di `/verify-password-otp` menginvalidasi semua OTP aktif dan menaruh token acak 64 karakter (`otp_password_reset`) ke sesi selama 10 menit.
   - `POST /reset-password` memverifikasi `reset_token` dengan `hash_equals()`, memperbarui password, menginvalidasi OTP, dan mencatat log `security/password_reset`.

5. **Proses Logout (`POST /logout` -> `AuthenticatedSessionController::destroy`):**
   - Dilindungi middleware `auth` dan `email.verified` (yang secara eksplisit mengecualikan rute `logout`). Memanggil `Auth::guard('web')->logout()`, `session()->invalidate()`, dan `session()->regenerateToken()`, lalu redirect ke `/`.

---

## 9. Fitur Website Publik

### A. Beranda / Landing Page (`/`)
- **Tujuan:** Mengenalkan PT Equityworld Futures sebagai pialang berjangka resmi dan mengarahkan pengunjung ke informasi perusahaan atau portal karir.
- **Fungsionalitas & Interaksi:**
  - *Hero Section*: Tagline, headline, 3 lencana regulasi (BAPPEBTI, Anggota BBJ, Kliring KBI), tombol CTA ke `/peluang-karir` dan `/tentang`, serta kartu informasi "Kantor Pusat Jakarta" dengan statistik statis *"6 Kantor / 4 Kota"* dan gambar placeholder Unsplash.
  - *Alur Rekrutmen Section*: 4 kartu tahapan rekrutmen statis (Pengajuan Berkas Online, Verifikasi Kualifikasi HRD, Wawancara & Psikotes, Onboarding & Pembekalan) plus banner imbauan rekrutmen gratis dengan tautan ke WhatsApp Aduan HRD (`wa.me/6289673014646`).
  - *CTA Bergabung Section*: Ajakan bergabung dengan 2 tombol menuju `/peluang-karir`.
  - *Navbar & Footer (`layouts/public.blade.php`)*: Navigasi desktop/mobile, slot autentikasi dinamis (`partials/navbar-user.blade.php` yang dimanipulasi `career-auth-bridge.js` & `career-ui.js`), tautan footer (Ketentuan Hukum, Kebijakan Privasi, Pusat Bantuan masih berupa `href="#"`).
- **Rute & Backend:** Rute closure di `routes/web.php:29-40` (`beranda`) melakukan query `JobOpening::open()->orderBy('deadline')->orderBy('id')->get()`, **tetapi variabel `$jobOpenings` tidak dirender di `resources/views/welcome.blade.php`**.
- **Status Implementasi:** **Terimplementasi (Konten Statis)**. Query `$jobOpenings` di rute tidak terpakai oleh *view*, dan modul CMS (`carousel_slides`, `gallery_items`, `site_contents`) belum terhubung ke beranda.

### B. Profil Perusahaan (`/tentang`)
- **Tujuan:** Menyajikan profil legalitas, informasi kantor pusat, visi, misi, dan nilai-nilai perusahaan.
- **Fungsionalitas:** Menampilkan hero legalitas resmi sejak 2005 (Izin BAPPEBTI No. 54/BAPPEBTI/SI/1/2005), kartu alamat Kantor Pusat Cyber 2 Tower Jakarta (menyebut *"7 Cabang di 5 Kota Besar"* — catatan: berbeda dengan angka *"6 Kantor / 4 Kota"* di halaman beranda), 4 kartu metrik perusahaan, Visi & Misi, serta 4 kartu Nilai-Nilai Perusahaan.
- **Rute & Backend:** Rute closure `GET /tentang` (`tentang`, `routes/web.php:43-45`) mengembalikan `resources/views/about.blade.php` tanpa query database.
- **Status Implementasi:** **Terimplementasi (Konten Statis)**. Teks tidak mengambil dari tabel `site_contents`.

### C. Peluang Karir & Rekrutmen (`/peluang-karir` dan `/lowongan/{id}`)
- **Tujuan:** Menjadi pusat informasi rekrutmen karyawan penuh waktu dan program magang MBKM beserta katalog lowongan aktif.
- **Fungsionalitas & Interaksi:**
  - Pada `/peluang-karir`: Bagian Hero, bagian "Jalur Penerimaan Talenta" (kartu Jalur Profesional & Jalur Magang — catatan: tautan tombol `#formulir-profesional` dan `#formulir-magang` mengarah ke ID anchor yang tidak ada di halaman), bagian **Katalog Lowongan Terkini** dengan formulir pencarian (`q`) dan filter tipe (`kerja`/`magang`), paginasi 6 item per halaman, serta kanal sosial media resmi (`@galerimagang.id`).
  - *Progressive Enhancement:* `public/js/career-catalog.js` mencegat input pencarian (*debounce* 300 ms), perubahan dropdown tipe, tombol reset, dan link paginasi, lalu mengirim `fetch()` dengan header `X-Career-Fragment: catalog` untuk memperbarui hanya fragmen `karir/_katalog.blade.php` tanpa *reload* penuh.
  - Pada `/lowongan/{id}` (`karir/lowongan-detail.blade.php`): Menampilkan gambar (disk `public`), tipe, kuota posisi, batas waktu, tanggal posting, deskripsi, kualifikasi, dan panel aksi *"Lamar Posisi Ini"*.
- **Rute, Controller & Tabel:**
  - `GET /peluang-karir` (`karir`) -> `KarirController::index()`
  - `GET /lowongan/{id}` (`lowongan.detail`) -> `KarirController::show()` (404 ke `karir/not-found.blade.php` jika tidak ditemukan/nonaktif)
  - `GET /karir/lowongan-aktif` (`karir.lowongan.aktif`) -> `KarirController::activeJobIds()`
  - Model/Tabel: `JobOpening` (`job_openings`), presenter `KarirJobPresenter`, cache file 30 detik (`config/karir.php`).
- **Status Implementasi:** **Terimplementasi Penuh untuk Katalog & Detail**, namun **Aksi Lamar di `/lowongan/{id}` Bersifat Mock/Prototype**: tombol *"Lamar Posisi Ini"* ditangani oleh `public/js/career-applications.js` yang memanggil `EwfCareerMock.applications.apply(...)` ke `localStorage`, bukan mengirim `POST /pelamar/lowongan/{jobOpening}/lamar` ke server.

### D. Portal Pelamar & Alur Karir Lanjutan (Dual Implementation)
Aplikasi memiliki **dua jalur antarmuka pelamar** yang perlu dibedakan secara tegas:

1. **Jalur UI Karir Berbasis Mock (`/pilih-jalur`, `/profil/lengkapi`, `/profil`, `/riwayat-lamaran`, `/ubah-sandi` — `routes/karir.php`):**
   - `/pilih-jalur` (`jalur`): Memilih jalur `magang` vs `kerja`. Jika user login via Laravel (`EWF_CAREER_AUTH_USER`), JS mengirim `POST /pelamar/jalur` (`Applicant\ProfileController::updateTrack`) ke database untuk mengubah `users.role`, lalu menyimpan juga ke `localStorage`.
   - `/profil/lengkapi` (`profil.lengkapi`) & `/profil` (`profil`): *Wizard* dan dashboard profil lengkap (Biodata, Pendidikan berulang, Keahlian & Organisasi, Riwayat Kerja, Media Sosial, Dokumen, tab LoA, tab Sertifikat). **Seluruh data pada halaman ini disimpan dan dibaca dari `localStorage` via `career-mock.js`, bukan ke server Laravel**, dan fitur LoA/Sertifikat di dalamnya merupakan simulasi demo lokal (`career-profile.js` + `career-mock.js`).
   - `/riwayat-lamaran` (`lamaran.riwayat`): Membaca riwayat lamaran dari `localStorage` dan mencocokkan ID lowongan aktif dari `/karir/lowongan-aktif`.
   - `/ubah-sandi` (`sandi`): Tertulis eksplisit di UI bahwa halaman ini adalah *"Simulasi tampilan pembaruan kata sandi akunmu; sandi tidak disimpan atau diubah di server"* (`resources/views/karir/ubah-sandi.blade.php:16`).

2. **Jalur Pelamar *Server-Side* Terintegrasi (`/pelamar/*` — `routes/web.php:144-158`):**
   - `GET/PUT /pelamar/profil` (`Applicant\ProfileController@edit`, `@update`): Menyimpan biodata dasar (`profiles` dengan NIK & HP terenkripsi AES-256 via `Crypt::encryptString` + `nik_hash` HMAC-SHA256) dan data akademik magang (`intern_details` jika `role === 'magang'`). Catatan: kolom `profiles.photo_path` tersedia di migrasi, tetapi belum ada unggah foto di `ProfileController::update`.
   - `GET /pelamar/lowongan` & `POST /pelamar/lowongan/{jobOpening}/lamar` (`Applicant\JobOpeningController`): Menampilkan lowongan terbuka sesuai peran (`magang` atau `kerja`), memvalidasi kelengkapan profil, mencegah duplikasi lamaran, dan membuat lamaran berstatus `draft`.
   - `GET /pelamar/lamaran`, `GET /pelamar/lamaran/{application}`, `POST .../dokumen`, `POST .../kirim`, `GET /dokumen-lamaran/{document}` (`Applicant\ApplicationController`): Mengunggah dokumen wajib (`cv`, `ktp`, dan `transkrip` untuk magang; maks 2 MB, PDF/JPG/PNG) dengan nama UUID ke disk privat `local`, mengirim lamaran (`draft` -> `submitted`), memantau `statusHistory`, dan mengunduh berkas dengan otorisasi `ApplicationPolicy`.
   - **Status Implementasi:** Backend `/pelamar/*` berfungsi penuh dan teruji oleh skrip tes, namun view Blade-nya (`resources/views/applicant/*`) masih polos/minimal dan tidak ditautkan dari *navbar* utama publik (`partials/navbar-user.blade.php` + `career-ui.js` masih mengarahkan ke rute mock `/profil`, `/riwayat-lamaran`, `/ubah-sandi`).

### E. Modul Publik Lain (Berita, Kontak, Cabang, FAQ)
- **Berita, FAQ, Daftar Cabang Interaktif:** Tidak ditemukan rute, *controller*, maupun halaman khusus. Hanya terdapat informasi alamat kantor pusat (Jakarta) pada `about.blade.php` dan alamat kantor operasional Surabaya serta nomor telepon/email/WhatsApp pada footer `layouts/public.blade.php`.

---

## 10. Fitur Admin Panel

Panel Admin dapat diakses melalui prefix `/admin/*` oleh peran `admin` (dan sebagian besar rute juga mengizinkan `operator`, kecuali pengelolaan lowongan `/admin/jobs*`). Seperti modul pelamar, Admin Panel memiliki **dua kelompok tampilan** (tampilan baru di `layouts/admin` dan tampilan operasional di `layouts/app`).

### Ringkasan Modul Admin & Verifikasi Operasi CRUD

| Modul Admin | Rute & Controller | Operasi Nyata yang Berjalan (*Verified*) | Elemen Mock / Placeholder / Bug yang Ditemukan | Status Implementasi |
|---|---|---|---|---|
| **1. Beranda Eksekutif (SIE)** | `GET /admin/dashboard` (`admin.dashboard`) -> `Admin\DashboardController@index` | **Read** sebagian: menghitung `Application::count()`, `CalonNasabah::count()`, `IssuedDocument::where('type','sertifikat')->count()`, serta mengambil maksimal 4 `Application` (`submitted`/`in_review`) dan 4 `ActivityLog` terbaru jika database terisi. | Jika jumlah 0 atau query error, jatuh ke *fallback* dummy. Angka pertumbuhan (`+22.4% MoM`), SLA (`89.2%`), grafik tren SVG, grafik donat SVG, tombol *"Ekspor Lap. Bulanan"*, dan *"Unduh Audit Trail Lengkap (.CSV)"* (`onclick="alert(...)"`) **100% statis/non-fungsional**. | **Parsial / Prototipe UI** |
| **2. Kelola Lowongan** | `/admin/jobs` (`admin.jobs.*`) -> `Admin\JobOpeningController` (khusus `isAdmin()`) | **Create, Read, Update, Toggle Aktif/Nonaktif**: Form lengkap (`title`, `type`, `position_count`, `deadline`, `image` upload ke disk `public` maks 5 MB, `description`, `requirements`, `is_active`), paginasi 15, mencatat `ActivityLog` (`job_created`, `job_updated`, `job_toggled`). | **Delete** (`destroy`) sengaja diblokir di controller (selalu redirect dengan error meminta menonaktifkan lowongan saja). Duplikasi definisi rute di `routes/web.php:179-198`. | **Fungsional Penuh** (kecuali Delete memang dibatasi kebijakan) |
| **3. Manajemen Lamaran Detail** | `/admin/applications` (`admin.applications.*`) -> `Admin\ApplicationController` | **Read, Filter, Search, Reveal NIK, WhatsApp, Transisi Status, Tolak**: Filter `type`, `status`, `job_opening_id`, `search` (`ilike`), paginasi 15; tampilkan profil, masking NIK/HP + tombol *Reveal NIK* (mencatat log `security/nik_revealed` ke `activity_logs` & menyimpan izin di sesi), tombol WhatsApp (normalisasi `08`/`8` -> `62` & log `whatsapp_contacted`), unduh berkas privat, transisi status (`in_review`, `interview`, `accepted` via `fn_accept_application`), dan `reject` dengan catatan wajib. | Tidak ditautkan di navbar `layouts/admin.blade.php` (hanya ditautkan dari `dashboards/admin.blade.php` yang sudah tidak terpakai dan dari halaman `interns`/`employees`). Memakai `layouts/app.blade.php`. | **Fungsional Penuh** (Terisolasi dari menu utama admin) |
| **4. Pendaftar Magang & Fulltime** | `GET /admin/pendaftar` (`admin.pendaftar.index`), `PATCH /admin/pendaftar/{application}/status` (`admin.pendaftar.update-status`) -> `Admin\ApplicantManagementController` | **Read** 10 pendaftar magang & 10 fulltime terbaru; **Update status** pada baris Magang (`accepted`, `interview`) saat data bukan fallback. | 1) Jika kosong/error menampilkan data fallback dummy.<br>2) Tombol Ekspor Excel/CSV, Tambah Pelamar Manual, Bulk Approve, Lihat Berkas, filter divisi, paginasi, serta seluruh tombol aksi tabel Fulltime hanya `onclick="alert(...)"` / statis.<br>3) `updateStatus()` memanggil `$application->update()` langsung (tidak memanggil `fn_accept_application` sehingga *intern placement* tidak otomatis dibuat saat `accepted`), dan blok `ApplicationStatusHistory::create` memakai kolom `'comment'` (seharusnya `'note'`) serta `ActivityLog::create` memakai `'details'` (seharusnya `'metadata'`) yang error-nya ditelan `try/catch` kosong. | **Parsial / Berisiko Bug** |
| **5. Calon Nasabah** | `GET /admin/calon-nasabah`, `POST /admin/calon-nasabah` (`admin.calon-nasabah.*`) -> `Admin\CalonNasabahController` | **Create & Read & Filter/Sort**: Menyimpan `nama`, `telepon`, `tanggal`, `status` ke tabel `calon_nasabahs`; pencarian `nama`/`telepon` dan urutan `terbaru`/`terlama`/`abjad`; tombol WhatsApp per baris. | 1) Kartu statistik atas (`totalStats = 1192`, `newCount = 84`, `Kepatuhan KBI: 95.5%`, grafik tren 7 hari) dan kontrol paginasi HTML bersifat statis; tombol Ekspor CSV hanya `alert(...)`.<br>2) Pada `store()`, pencatatan `ActivityLog` memakai `category => 'compliance'` (di luar enum migrasi `activity_logs`) dan key `'details'`, sehingga log gagal diam-diam di `try/catch`.<br>3) View tidak menampilkan `session('status')` dari redirect. Tidak ada fitur Edit/Delete nasabah. | **Parsial (Create & Read Berjalan)** |
| **6. Sertifikat Magang** | `GET /admin/sertifikat`, `POST /admin/sertifikat/{id}/terbitkan` (`admin.sertifikat.*`) -> `Admin\CertificateController` | **Read & Update (Issue)**: Membaca `issued_documents` tipe `sertifikat` (tab `semua`, `siap`, `terbit`) dan `issue()` mengubah status ke `issued`, mengisi `doc_number` (`EWF-CERT/YYYY/000X`), `issued_by`, `issued_at`. | 1) Pencarian, filter durasi, tab `berjalan`/`evaluasi`, ekspor PDF/Excel, batch issue, unduh PDF, dan detail mentor hanya tombol statis/`alert(...)`.<br>2) `issue()` tetap mengembalikan pesan sukses palsu dengan angka acak jika ID tidak ditemukan atau error.<br>3) `ActivityLog` memakai `category => 'compliance'` & `'details'` (gagal diam-diam).<br>4) Belum ada form/aksi pembuatan atau unggah file sertifikat/LoA baru, dan tidak ada validasi status placement `completed`. | **Parsial (Issue Tunggal Berjalan)** |
| **7. Karyawan & Penempatan Magang** | `GET /admin/karyawan` (`admin.employees.index`) -> `EmployeeController`; `GET /admin/magang`, `GET/PUT /admin/magang/{placement}/edit` (`admin.interns.*`) -> `InternController` | **Read & Update**: Daftar user `karyawan` & `magang` beserta lamaran terakhir; edit & update `intern_placements` (`division`, `mentor_name`, `start_date`, `end_date` dengan validasi `after_or_equal:start_date`, `status` `active`/`completed`/`cancelled`). | Tidak ditautkan di navbar `layouts/admin.blade.php`. Rute `employees.index` dan `interns.index` terdaftar dua kali di `routes/web.php` (`/employees` vs `/karyawan`, `/interns` vs `/magang`). Memakai `layouts/app.blade.php`. | **Fungsional Penuh** (Terisolasi dari menu utama admin) |
| **8. Pengaturan Akun Admin** | `GET /admin/pengaturan`, `PUT /admin/pengaturan/profil`, `PUT /admin/pengaturan/password` (`admin.pengaturan.*`) -> `Admin\SettingController` | **Read & Update**: Memperbarui `users.name` & `users.email` (unik) serta `users.password` (verifikasi `current_password`, minimal 8 karakter, konfirmasi) dan mencatat `ActivityLog` (`security/profile_updated`, `security/password_updated`). | Input *Gelar Akademis*, *NIP*, *Jabatan*, *WhatsApp*, *Lokasi Kantor*, *Bio*, tombol *Unggah/Hapus Foto*, *Toggle Notifikasi*, *Bahasa Antarmuka*, daftar *Sesi Aktif* (MacBook Pro / iPhone 14 dummy), dan tombol *Keluar Dari Semua Perangkat Lain* (`alert(...)`) **tidak terhubung ke backend**. View juga tidak merender `session('status')`. | **Parsial (Update Nama/Email/Sandi Berjalan)** |

---

## 11. Implementasi Sistem Informasi Eksekutif (SIE)

Bagian ini mengaudit secara ketat klaim dan implementasi fitur Sistem Informasi Eksekutif (SIE) di seluruh aplikasi:

### A. *Executive Dashboard*

Aplikasi memiliki **dua dashboard** yang menyajikan ringkasan eksekutif/operasional:

1. **Admin EIS Dashboard (`GET /admin/dashboard` -> `Admin\DashboardController` & `resources/views/admin/dashboard.blade.php`):**
   - **Indikator KPI:**
     - *Pendaftar Magang & Fulltime*: Mengambil `Application::count()` bila `> 0` (selain itu fallback `482`), sedangkan `+22.4% MoM`, `+48 Hari Ini`, dan `98.4% Berkas Lengkap` bersifat *hardcoded*.
     - *Calon Nasabah Terdaftar*: Mengambil `CalonNasabah::count()` bila `> 0` (selain itu fallback `1248`), sedangkan `+14.6% MoM` dan `+84 Akun Baru` bersifat *hardcoded*.
     - *Sertifikat Magang & WPB*: Mengambil `IssuedDocument::where('type', 'sertifikat')->count()` bila `> 0` (selain itu fallback `96`), sedangkan `14 approval akhir mentor` bersifat *hardcoded*.
     - *Tingkat Konversi & Seleksi (SLA)*: Seluruhnya *hardcoded* (`89.2%`, `+3.4 Hari`, `Audit Bappebti A+`).
   - **Visualisasi Grafik:**
     - Grafik garis kurva *"Tren Calon Nasabah Baru vs Pendaftar Talenta"* dan grafik donat *"Komposisi Talenta"* diimplementasikan sebagai **elemen `<svg>` statis (*hardcoded*)** di Blade. Teks *"Sumber Data: SIE Core Aggregator API"* pada footer grafik tidak merujuk ke API nyata.
   - **Antrean Review & Log:** Mengambil maksimal 4 baris terbaru dari `applications` (`submitted`/`in_review`) dan 4 baris `activity_logs` (atau fallback dummy bila kosong).

2. **Operator Overview Dashboard (`GET /operator/dashboard` -> `Operator\DashboardController` & `resources/views/operator/dashboard.blade.php`):**
   - **Data 100% Real-Time dari Database (Tanpa Fallback Dummy):**
     - Total pengguna & breakdown per `role` (`operator`, `admin`, `magang`, `karyawan`).
     - Pengguna baru 7 hari terakhir.
     - Login berhasil hari ini (rentang waktu `Asia/Jakarta` dikonversi ke UTC dari `activity_logs`).
     - Kejadian keamanan hari ini (`login_failed`, `lockout`, `otp_failed`).
     - Lamaran menunggu review (`status = 'submitted'`).
     - Lowongan aktif (`JobOpening::open()->count()`).
     - Status eksekusi ETL terakhir dari tabel `etl_runs` (`status`, `started_at`, `rows_loaded`).

### B. Pelaporan (*Reporting*) dan Ekspor

- **Ekspor yang Benar-Benar Berfungsi:** Hanya tersedia di **Portal Operator** melalui `GET /operator/audit/export` (`Operator\AuditTrailController::export`), yang men-*stream* file CSV dari `activity_logs` sesuai filter waktu (`all`, `1h`, `today`, `7d`), kategori, dan pencarian, dibatasi maksimal `10.000` baris, dengan mitigasi *CSV formula injection* (menambahkan awalan `'` pada sel berawalan `=`, `+`, `-`, `@`) serta mencatat `admin/audit_exported`.
- **Ekspor pada Panel Admin:** Tombol *"Ekspor Lap. Bulanan (.PDF)"* dan *"Unduh Audit Trail Lengkap (.CSV)"* di `admin/dashboard.blade.php`, tombol ekspor di `admin/pendaftar.blade.php`, `admin/calon-nasabah.blade.php`, dan `admin/sertifikat.blade.php` **hanya memicu `alert(...)` JavaScript (prototipe UI)**.

### C. Infrastruktur Analitik Database (ETL & View SQL) yang Belum Terhubung ke UI

Pada lapisan basis data (`database/migrations/2026_11_16_100013` & `100015`, serta `database/seeders/DashboardStatsSeeder.php`), pengembang *backend* telah merancang fondasi data warehouse/SIE berupa:
- Tabel agregasi **`dashboard_daily_stats`** (`stat_date`, `job_opening_id`, `type`, `submitted`, `accepted`, `rejected`, `avg_review_days`) dan tabel log **`etl_runs`**.
- View **`v_application_funnel`** (agregasi jumlah lamaran per `type` dan `status`).
- View **`v_job_applicant_counts`** (`LEFT JOIN` lowongan dengan lamaran non-draft + `RANK() OVER (PARTITION BY j.type ORDER BY COUNT(a.id) DESC)`).
- Materialized View **`mv_monthly_applications`** (tren bulanan menggunakan CTE + fungsi window `LAG()` untuk menghitung `growth_pct` antar bulan).
- **Status Keterhubungan:** Seeder `DashboardStatsSeeder` berisi prototipe SQL *Extract-Transform-Load* (ETL) dan `REFRESH MATERIALIZED VIEW`, dengan komentar rencana pemindahan ke perintah `php artisan etl:run`. Namun hingga saat audit ini dilakukan, **belum ada command `etl:run`** di `routes/console.php` maupun `app/Console`, dan **`Admin\DashboardController` belum melakukan query ke `dashboard_daily_stats`, `v_application_funnel`, `v_job_applicant_counts`, maupun `mv_monthly_applications`**.

### D. *Drilldown Analysis* dan *What-if Analysis*

| Fitur SIE | Status Implementasi | Penjelasan Verifikasi |
|---|---|---|
| **Drilldown Analysis** | **Tidak Diimplementasikan** | Tidak terdapat mekanisme navigasi hierarkis dari grafik/KPI ringkasan menuju level detail dengan penerusan parameter filter (klik grafik SVG tidak memiliki *event handler* atau tautan drilldown; tautan pada kartu aksi cepat di `admin/dashboard.blade.php` hanya mengarah ke halaman indeks umum). |
| **What-if Analysis** | **Tidak Diimplementasikan** | Tidak terdapat formulir parameter simulasi, *slider*, perhitungan proyeksi skenario vs *baseline*, ataupun model/service simulasi di seluruh *controller* maupun *view*. |

---

## 12. Perancangan dan Implementasi Basis Data

### 12.1 Ringkasan Tabel Utama (Berdasarkan Migrasi)

Berdasarkan `23` berkas migrasi di `database/migrations/`, berikut seluruh tabel aplikasi pada schema `public` beserta kunci dan fungsinya (catatan: `CATATAN_BACKEND.md` juga mencatat adanya schema bawaan Supabase `auth`, `realtime`, `storage`, `vault` di instance PostgreSQL eksternal, yang tidak dimodelkan oleh migrasi Laravel ini):

| Nama Tabel | Primary Key | Foreign Keys | Kolom & Constraint Penting | Tujuan |
|---|---|---|---|---|
| `users` | `id` | `created_by` -> `users.id` (nullOnDelete) | `email` (unique), `role` (nullable enum: `operator`, `admin`, `magang`, `karyawan`), `status` (`active`, `suspended`), `failed_login_count`, `locked_until`, `two_factor_secret` (encrypted), `email_verified_at` | Akun pengguna, RBAC, dan kontrol keamanan autentikasi. |
| `profiles` | `id` | `user_id` (unique) -> `users.id` (cascade) | `full_name`, `nik_encrypted`, `nik_hash` (unique, 64 char HMAC), `phone_encrypted`, `birth_place`, `birth_date`, `address`, `last_education`, `photo_path` | Biodata pelamar dengan enkripsi NIK & telepon. |
| `intern_details` | `id` | `user_id` (unique) -> `users.id` (cascade) | `university`, `major`, `student_id_number`, `semester` | Data akademik khusus pelamar peran `magang`. |
| `job_openings` | `id` | `created_by` -> `users.id` (nullOnDelete) | `title`, `type` (`magang`, `kerja`), `description`, `requirements`, `deadline`, `is_active`, `image_path`, `position_count` | Master lowongan kerja dan magang. |
| `applications` | `id` | `applicant_id` -> `users.id`, `job_opening_id` -> `job_openings.id` (restrict), `reviewed_by` -> `users.id` | `status` (`draft`, `submitted`, `in_review`, `interview`, `accepted`, `rejected`), `admin_note`, `submitted_at`, `reviewed_at`; **unique(`applicant_id`, `job_opening_id`)** | Transaksi lamaran pelamar (1 pelamar maks 1x per lowongan). |
| `application_documents` | `id` | `application_id` -> `applications.id` (cascade) | `doc_type` (`cv`, `ktp`, `transkrip`, `surat_pengantar`), `file_path`, `original_name`; **unique(`application_id`, `doc_type`)** | Metadata berkas lamaran yang disimpan di disk privat. |
| `application_status_history` | `id` | `application_id` -> `applications.id` (cascade), `changed_by` -> `users.id` | `from_status`, `to_status`, `note`, timestamps | Riwayat perubahan status lamaran (diisi otomatis oleh trigger PostgreSQL). |
| `intern_placements` | `id` | `application_id` (unique) -> `applications.id` (cascade) | `division`, `mentor_name`, `start_date`, `end_date`, `status` (`active`, `completed`, `cancelled`) | Penempatan peserta magang yang diterima. |
| `document_templates` | `id` | - | `type` (`loa`, `sertifikat`, `form_penerimaan`), `name`, `html_template`, `is_active` | Template HTML dokumen magang dengan placeholder. |
| `issued_documents` | `id` | `placement_id` -> `intern_placements.id` (cascade), `template_id` -> `document_templates.id`, `issued_by` -> `users.id` | `type` (`loa`, `sertifikat`, `form_penerimaan`), `doc_number` (unique), `status` (`requested`, `issued`, `revoked`), `file_path`, `requested_at`, `issued_at` | Dokumen resmi yang diterbitkan untuk penempatan magang. |
| `otp_codes` | `id` | `user_id` -> `users.id` (cascade) | `purpose` (`forgot_password`, `login_2fa`, `email_verify`), `code_hash`, `attempts`, `expires_at`, `used_at` | Penyimpanan hash OTP (HMAC-SHA256) sekali pakai. |
| `activity_logs` | `id` | `user_id` -> `users.id` (nullOnDelete) | `category` (`auth`, `security`, `application`, `document`, `admin`), `action`, `entity_type`, `entity_id`, `ip_address`, `metadata` (`jsonb`), `created_at` (tanpa `updated_at`) | Jejak audit keamanan dan aktivitas sistem (*append-only*). |
| `dashboard_daily_stats` | `id` | `job_opening_id` -> `job_openings.id` (cascade) | `stat_date`, `type`, `submitted`, `accepted`, `rejected`, `avg_review_days`; **unique(`stat_date`, `job_opening_id`)** | Tabel ringkasan harian SIE hasil ETL. |
| `etl_runs` | `id` | - | `started_at`, `finished_at`, `rows_loaded`, `status` (`running`, `success`, `failed`), `error_message` | Log eksekusi proses ETL SIE. |
| `calon_nasabahs` | `id` | `created_by` -> `users.id` (nullOnDelete) | `nama`, `telepon`, `tanggal_registrasi`, `status` (default `Reguler`) | Direktori prospek calon nasabah EWF. |
| `carousel_slides`, `gallery_items`, `site_contents` | `id` | `site_contents.updated_by` -> `users.id` | `site_contents.key` (unique), `value`, `image_path`, `sort_order`, `is_active` | Tabel CMS konten situs (belum digunakan oleh *controller/view*). |
| `sessions`, `password_reset_tokens`, `cache`, `jobs` | Sesuai Laravel | `sessions.user_id` (indexed) | Tabel sistem bawaan Laravel untuk sesi database, antrean, dan cache. | Infrastruktur runtime Laravel. |

### 12.2 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o| PROFILES : "memiliki 1"
    USERS ||--o| INTERN_DETAILS : "memiliki 1 (magang)"
    USERS ||--o{ JOB_OPENINGS : "membuat (created_by)"
    USERS ||--o{ APPLICATIONS : "melamar (applicant_id)"
    USERS ||--o{ APPLICATIONS : "mereview (reviewed_by)"
    USERS ||--o{ OTP_CODES : "memiliki"
    USERS ||--o{ ACTIVITY_LOGS : "pelaku"
    USERS ||--o{ CALON_NASABAHS : "mencatat (created_by)"
    JOB_OPENINGS ||--o{ APPLICATIONS : "menerima"
    JOB_OPENINGS ||--o{ DASHBOARD_DAILY_STATS : "diringkas"
    APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : "memiliki"
    APPLICATIONS ||--o{ APPLICATION_STATUS_HISTORY : "mencatat riwayat"
    APPLICATIONS ||--o| INTERN_PLACEMENTS : "menghasilkan (magang)"
    INTERN_PLACEMENTS ||--o{ ISSUED_DOCUMENTS : "menerbitkan"
    DOCUMENT_TEMPLATES ||--o{ ISSUED_DOCUMENTS : "digunakan oleh"
```

### 12.3 Objek PostgreSQL & Aliran Data Aplikasi

1. **Trigger Otomatis (`trg_application_status_history`, `trg_user_role_change`):** Setiap `INSERT` atau `UPDATE OF status` pada `applications` otomatis mengisi `application_status_history` dan `activity_logs`. Setiap perubahan `users.role` otomatis dicatat ke `activity_logs` sebagai kategori `security`.
2. **Stored Function Transaksional (`fn_accept_application`):** Dipanggil oleh `Application::accept()` (jalur `Admin\ApplicationController::transition`). Memvalidasi status aktif admin/operator, mengunci baris `applications` (`FOR UPDATE`), memastikan status berada di `submitted`/`in_review`/`interview`, mengubah status ke `accepted`, dan bila lowongan bertipe `magang`, otomatis menyisipkan baris `intern_placements` berstatus `active` (`ON CONFLICT DO NOTHING`).
3. **Row Level Security (`enable_rls_on_public_tables.php`):** Mengaktifkan RLS tanpa *policy* pada seluruh tabel schema `public` saat migrasi dijalankan di PostgreSQL oleh role dengan `rolbypassrls`/`rolsuper`, guna menutup akses langsung via Supabase Data API (PostgREST) sehingga seluruh akses wajib melalui Laravel. *(Catatan: tabel yang dibuat oleh migrasi setelah `2026_11_16_100016`, seperti `calon_nasabahs`, belum otomatis ter-cover oleh migrasi RLS tersebut.)*

---

## 13. Alur Proses Bisnis dan User Flow

### 13.1 Alur Pengunjung Publik, Registrasi, & Pemilihan Jalur

```mermaid
flowchart TD
    A["Pengunjung buka / atau /peluang-karir"] --> B["Cari/filter lowongan & buka /lowongan/{id}"]
    B --> C{"Sudah login?"}
    C -- "Belum" --> D["Buka /register -> POST /register"]
    D --> E["User dibuat (role=null) + OTP email_verify dikirim"]
    E --> F["Verifikasi OTP di /verifikasi -> Login otomatis"]
    C -- "Sudah" --> G{"Sudah punya role magang/karyawan?"}
    F --> G
    G -- "Belum (role=null)" --> H["Pilih jalur di /pilih-jalur -> POST /pelamar/jalur"]
    H --> I["Role diset ke magang atau karyawan"]
    G -- "Sudah" --> J["Lanjut alur profil & lamaran"]
    I --> J
```

### 13.2 Alur Rekrutmen Karyawan & Magang (Backend Terintegrasi `/pelamar/*` & `/admin/applications/*`)

1. Pelamar membuka `GET /pelamar/profil` dan menyimpan biodata (NIK 16 digit, No. HP, TTL, alamat, pendidikan, ditambah detail kampus/NIM/semester jika `magang`) melalui `PUT /pelamar/profil`.
2. Pelamar membuka `GET /pelamar/lowongan` (otomatis terfilter sesuai role `magang`/`kerja`) dan menekan Lamar -> `POST /pelamar/lowongan/{jobOpening}/lamar` membentuk lamaran `draft`.
3. Pada `GET /pelamar/lamaran/{application}`, pelamar mengunggah dokumen wajib (`cv`, `ktp`, + `transkrip` untuk magang) ke `POST /pelamar/lamaran/{application}/dokumen` (tersimpan di disk privat `local`).
4. Pelamar menekan Kirim -> `POST /pelamar/lamaran/{application}/kirim` mengubah status menjadi `submitted` (trigger database mencatat riwayat status).
5. Admin membuka `GET /admin/applications`, memfilter dan membuka detail `GET /admin/applications/{application}` (dapat melakukan *Reveal NIK* atau klik WhatsApp).
6. Admin memproses status ke `in_review` -> `interview` -> `accepted` (`POST /admin/applications/{application}/status`) atau `rejected` (`POST /admin/applications/{application}/reject` dengan catatan wajib). Jika `accepted` pada lowongan `magang`, `fn_accept_application` otomatis membuat `intern_placements` berstatus `active`.
7. Admin dapat memperbarui divisi, mentor, tanggal mulai/selesai, dan status placement (`completed`) melalui `PUT /admin/interns/placements/{placement}` (`Admin\InternController`).

*(Catatan Kesenjangan: Pada antarmuka publik `/lowongan/{id}`, `/profil`, `/profil/lengkapi`, dan `/riwayat-lamaran`, alur langkah 1–4 saat ini masih disimulasikan di browser melalui `localStorage` oleh `career-wizard.js`, `career-profile.js`, `career-applications.js`, dan `career-mock.js`.)*

### 13.3 Alur Administrator Login, Pengelolaan Lowongan, Calon Nasabah & Sertifikat

- **Login Admin/Operator:** `POST /login` -> verifikasi kredensial (+ opsional 2FA OTP) -> redirect ke `/admin/dashboard` atau `/operator/dashboard`.
- **Kelola Lowongan (`admin`):** `/admin/jobs` -> `create` -> `store` (wajib upload gambar max 5 MB) / `edit` -> `update` / `PATCH toggle` aktif-nonaktif.
- **Calon Nasabah (`admin`/`operator`):** `/admin/calon-nasabah` -> isi form entri cepat -> `POST /admin/calon-nasabah` menyimpan ke `calon_nasabahs` -> muncul di direktori dengan tombol kontak WhatsApp.
- **Sertifikat (`admin`/`operator`):** `/admin/sertifikat` -> pada entri `issued_documents` tipe `sertifikat` berstatus `requested`, klik Terbitkan -> `POST /admin/sertifikat/{id}/terbitkan` mengubah status ke `issued` dengan nomor `EWF-CERT/YYYY/XXXX`.

### 13.4 Alur Operator (Manajemen User & Audit Trail)

- **Manajemen User:** `/operator/users` -> filter `search`, `role`, `status` -> buat akun admin (`POST /operator/users/admins`, password acak 32 karakter ditampilkan sekali via dialog), edit admin (`PUT`), reset password admin (`POST .../reset-password` sekaligus mencabut sesi database), atau suspend/aktivasi akun non-operator (`PATCH`).
- **Audit Trail:** `/operator/audit` -> filter waktu (`all`, `1h`, `today`, `7d` WIB), kategori, dan kata kunci -> klik Ekspor CSV (`GET /operator/audit/export`) untuk mengunduh hingga 10.000 baris log yang aman dari formula injection.

---

## 14. Validasi, Keamanan, dan Penanganan Kesalahan

### Mekanisme Keamanan & Validasi Terverifikasi

1. **Validasi Sisi Server:** Diterapkan melalui Laravel `FormRequest` (`app/Http/Requests/Admin/*`, `app/Http/Requests/Operator/*`) dan `$request->validate(...)` di controller (`ProfileController`, `ApplicationController`, `KarirController`, `Auth\*`).
2. **Validasi Sisi Klien:** Skrip `public/assets/js/auth.js` memvalidasi format email, kekuatan password (8 karakter, kapital, angka, simbol), konfirmasi password, dan input 6 digit OTP. Skrip `public/js/career-wizard.js` dan `career-password.js` memvalidasi form mock karir di klien.
3. **Autentikasi, Brute-Force & OTP:**
   - Hashing password menggunakan cast `'hashed'` (Bcrypt, `BCRYPT_ROUNDS=12` di `.env.example`).
   - Account lockout: 5 kali salah password (atau salah OTP login) mengunci akun 15 menit.
   - OTP 6 digit (`random_int`), masa berlaku 10 menit, maks 5 percobaan salah, *cooldown* 60 detik, batas 5 permintaan/jam/user/purpose, serta rate limiting IP (`otp-public`: 10/menit; `password-otp`: 3/15 menit per HMAC email+IP). Kode OTP disimpan sebagai hash `HMAC-SHA256` dengan `APP_KEY` dan diverifikasi dengan `hash_equals()`.
   - Regenerasi ID sesi setelah login, setelah verifikasi OTP, dan invalidasi sesi saat logout (`Auth::logout()` + `invalidate()` + `regenerateToken()`).
4. **Otorisasi & Kontrol Akses:**
   - Middleware `role` memeriksa `$user->status === 'active'` dan pencocokan role ketat (`in_array($user->role, $roles, true)`).
   - Middleware `email.verified` mencegah pengguna yang belum verifikasi email mengakses rute terlindungi.
   - `ApplicationPolicy` & `IssuedDocumentPolicy` membatasi akses dokumen hanya kepada pemilik atau admin/operator.
   - Operator dilarang mengedit/menangguhkan akun operator lain atau dirinya sendiri (`UpdateUserStatusRequest`, `UpdateAdminRequest`).
5. **Proteksi CSRF & Header Keamanan:**
   - Seluruh form POST/PUT/PATCH/DELETE memakai `@csrf`, serta meta `csrf-token` untuk request fetch/AJAX (`POST /pelamar/jalur`).
   - Middleware global `SecurityHeaders` menetapkan `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, dan `Referrer-Policy: strict-origin-when-cross-origin`.
6. **Enkripsi Data Sensitif & Keamanan Berkas:**
   - `Profile` mengenkripsi NIK dan nomor HP menggunakan `Crypt::encryptString()` (AES-256-CBC) dan membuat `nik_hash` HMAC-SHA256 untuk cek keunikan tanpa menyimpan NIK *plaintext*.
   - Tampilan admin & pelamar secara default hanya menampilkan *masked* NIK/HP; pembukaan NIK penuh memerlukan `POST` khusus yang dicatat di `activity_logs`.
   - Upload berkas pelamar memvalidasi `mimes:pdf,jpg,jpeg,png`, `extensions:pdf,jpg,jpeg,png`, `max:2048` (2 MB), menamai ulang dengan `Str::uuid()`, dan menyimpan di disk privat `local` (`storage/app/private`). Upload gambar lowongan oleh admin memvalidasi `image`, `mimes:jpg,jpeg,png,webp`, `max:5120`, `dimensions:max_width=4000,max_height=4000`.
   - Ekspor CSV audit melindungi sel dari *spreadsheet formula injection* (`^[=+\-@]`).

### Keterbatasan & Catatan Keamanan Penting

1. **Captcha Login/Register Bersifat Simulasi Klien:** Elemen kotak `"Saya bukan robot / reCAPTCHA"` di `auth/login.blade.php`, `auth/register.blade.php`, dan `public/assets/js/auth.js:6,95-106` hanyalah animasi *spinner* 700 ms di browser tanpa token/verifikasi Google reCAPTCHA atau Turnstile di *backend*.
2. **Aturan Password Registrasi vs Validasi Klien:** UI `auth.js` mewajibkan 8 karakter + kapital + angka + simbol, tetapi `RegisteredUserController` dan `PasswordOtpController` memakai `Rules\Password::defaults()` (default Laravel hanya minimal 8 karakter jika tidak dikonfigurasi lebih ketat di `AppServiceProvider`).
3. **Penangkapan Exception Terlalu Luas (`catch (Throwable)`):** Controller `Admin\DashboardController`, `ApplicantManagementController`, `CalonNasabahController`, `CertificateController`, dan `SettingController` menggunakan `try/catch` yang menelan `Throwable` lalu menampilkan fallback data atau pesan sukses palsu, yang berisiko menyembunyikan bug database atau kegagalan penulisan log di produksi.
4. **Data Sensitif di `localStorage` pada Mode Mock:** Selama alur `/profil/lengkapi` masih memakai `career-mock.js`, data profil contoh (termasuk input NIK form mock) tersimpan dalam JSON tidak terenkripsi di `localStorage` browser (`CATATAN_BACKEND.md:51` sudah menandai hal ini sebelum produksi).
5. **Mode Demo Aktif Secara Default di Layout Publik:** `layouts/public.blade.php:446` menyetel `window.EWF_DEMO_ENABLED = true;`, yang memunculkan widget panel demo karir di sudut kiri bawah halaman publik (`career-ui.js`).

---

## 15. Pengujian dan Status Implementasi

### 15.1 Inventarisasi Pengujian Otomatis di Repositori

Repositori memiliki **24 berkas pengujian** (1 Unit test + 23 Feature tests):

| Kelompok Pengujian | Berkas Tes | Basis Koneksi | Cakupan Skenario dalam Kode Tes |
|---|---|---|---|
| **Unit** | `tests/Unit/ExampleTest.php` | Tanpa DB | Pengujian dasar contoh Laravel. |
| **Auth (SQLite)** | `OtpServiceTest.php`, `OtpDeliveryServiceTest.php` | SQLite `:memory:` | Pembuatan OTP HMAC, sekali pakai, kedaluwarsa 10 menit, limit 5 salah, cooldown 60 detik, maks 5/jam, serta kegagalan pengiriman email tanpa membocorkan kode OTP di log. |
| **Operator (SQLite)** | `PortalAccessTest.php`, `DashboardMetricsTest.php`, `UserManagementTest.php`, `AuditTrailTest.php`, `JobOpeningManagementTest.php` | SQLite `:memory:` (`OperatorPortalTestCase`) | Akses role operator, metrik dashboard & batas hari `Asia/Jakarta`, pembuatan admin dengan password sementara, filter/paginasi user, suspend/activate, reset password + pencabutan sesi, audit filter + escape XSS + CSV formula injection + batas 10.000 baris, dan CRUD lowongan dengan gambar. |
| **Auth, Model, Applicant, Admin (PostgreSQL)** | `RegistrationTest.php`, `EmailVerificationTest.php`, `LoginSecurityTest.php`, `LoginOtpTest.php`, `PasswordOtpTest.php`, `RoleAccessTest.php`, `PolicyTest.php`, `ApplicantApplicationFlowTest.php`, `CareerTrackTest.php`, `AdminPanelTest.php`, `ApplicationTest.php`, `JobOpeningTest.php`, `ProfileTest.php`, `UserTest.php`, `Feature/ExampleTest.php` | PostgreSQL dari `.env` (`PostgresFeatureTestCase` dengan `beginTransaction`/`rollBack`) | Registrasi & pengabaian role klien, verifikasi email OTP, lockout 5x gagal, login OTP 2FA, reset password OTP, matriks akses 4 role, policy dokumen/aplikasi, enkripsi/blind index NIK, unggah/kirim lamaran, transisi status + trigger history + `fn_accept_application`, validasi placement, pemilihan jalur. |

### 15.2 Verifikasi Eksekusi Perintah Aman pada Audit Ini

Selama audit, dilakukan perintah baca-saja dan percobaan eksekusi tes terisolasi SQLite (tanpa menjalankan `PostgresFeatureTestCase` demi menjaga keamanan data pada database `.env`):

1. **`php artisan route:list --except-vendor`**
   - **Tujuan:** Memverifikasi seluruh rute terdaftar.
   - **Hasil:** Berhasil (`exit code 0`), menampilkan **85 rute**.
2. **`php -v`, `php artisan --version`, `composer show --direct`**
   - **Tujuan:** Memverifikasi versi runtime dan dependensi terpasang.
   - **Hasil:** Berhasil (`exit code 0`), PHP `8.5.6`, Laravel `13.35.0`, seluruh paket sesuai `composer.json`.
3. **`php artisan test tests/Unit tests/Feature/Operator tests/Feature/Auth/OtpServiceTest.php tests/Feature/Auth/OtpDeliveryServiceTest.php --compact`**
   - **Tujuan:** Menguji subset tes yang terisolasi pada SQLite `:memory:`.
   - **Hasil:** **Gagal dijalankan** (`exit code 1`) dengan pesan error: `Cannot open bootstrap script "C:\Users\Lenovo\Documents\COOL-YEAH\SEMESTER 5\MAGANG\project_pkl\vendor/autoload.php"`.
4. **`Test-Path vendor\autoload.php; php vendor\phpunit\phpunit\phpunit tests\Unit\ExampleTest.php`**
   - **Tujuan:** Memeriksa keberadaan `vendor/autoload.php` dan mencoba menjalankan PHPUnit secara langsung.
   - **Hasil:** `Test-Path vendor\autoload.php` mengembalikan `True`, namun eksekusi PHPUnit tetap keluar dengan kode `1` dan pesan error yang sama (`Cannot open bootstrap script "...\vendor/autoload.php"`).

**Kesimpulan Status Pengujian:** Meskipun 24 berkas pengujian lengkap tersedia di repositori (dan sebagian besar ditulis dengan skenario komprehensif), **tidak ada pengujian otomatis yang dapat dinyatakan lulus pada sesi audit ini** karena kendala pembacaan *bootstrap script* oleh PHPUnit di lingkungan eksekusi saat ini. Dokumentasi pengujian manual oleh tim pengembang juga **belum dapat diverifikasi dari source code atau dokumentasi proyek yang tersedia**. Selain itu, teridentifikasi ketidaksesuaian pada `tests/Feature/ApplicantApplicationFlowTest.php:127-143` (`test_landing_page_displays_only_open_database_job_openings`), karena `welcome.blade.php` saat ini tidak merender variabel `$jobOpenings`.

---

## 16. Workflow Pengembangan Berbantuan AI

Berdasarkan bukti artifak konfigurasi yang ditemukan langsung di dalam repositori:

1. **Perangkat & Konfigurasi Agen AI yang Terbukti Ada:**
   - `boost.json` mencantumkan integrasi **Laravel Boost** (`laravel/boost` v2.10.4) untuk tiga agen coding: `claude_code`, `antigravity`, dan `cursor`.
   - `.mcp.json` dan `.agents/mcp_config.json` mengonfigurasi server MCP `laravel-boost` (`php artisan boost:mcp`).
   - `AGENTS.md` dan `CLAUDE.md` memuat aturan instruksi khusus proyek (konvensi PHP 8.5, Laravel Boost, penggunaan Pint formatter, PHPUnit, dan larangan skrip verifikasi ad-hoc).
   - Direktori `.agents/skills/` dan `.claude/skills/` berisi *domain skills* untuk `laravel-best-practices`, `testing-best-practices`, `tailwindcss-development`, `deploying-to-cloud`, dan `infer-conventions`.
2. **Bukti Kolaborasi & Pembagian Kerja Tim:**
   - Berkas `CATATAN_BACKEND.md` dan `docs/backend-contract.md`, `docs/otp-security-design.md`, serta riwayat commit Git (81 commit, pesan commit seperti *"Merge pull request #8 from Ipungdesu/feat/operator-portal"*, *"Merge pull request #9 from hizkia-23/fitur/karir"*, *"Merge pull request #10 from Ipungdesu/feat/otp-verification"*, *"tampilan baru admin"*, *"Login register udah berfungsi dengan baik, sudah merge dengan ipung, role user sudah berfungsi"*) menunjukkan proyek dikerjakan secara kolaboratif oleh beberapa kontributor dengan pemisahan cabang *frontend karir*, *portal operator*, *OTP/keamanan*, dan *admin panel*.
   - `CATATAN_BACKEND.md` secara eksplisit merupakan dokumen audit sinkronisasi antara modul *frontend mock* karir dengan *backend* yang sudah ada.
3. **Batasan Bukti:**
   - *Source code* dan konfigurasi tidak menyimpan riwayat *prompt* spesifik, model AI mana yang menulis berkas tertentu, atau bagian mana yang ditulis manual oleh pengembang vs dihasilkan oleh AI. Oleh karena itu, **rincian pembagian tugas spesifik antara pengembang dan AI pada setiap tahap pengembangan memerlukan konfirmasi langsung dari pengembang** (belum dapat diverifikasi dari source code atau dokumentasi proyek yang tersedia).

---

## 17. Keterbatasan dan Pengembangan Lanjutan

### A. Keterbatasan yang Ada Saat Ini

1. **Dualisme Antarmuka Pelamar (`/pelamar/*` vs `/profil*` & `/riwayat-lamaran`):** Data biodata lengkap wizard (pendidikan berulang, keahlian, organisasi, pengalaman kerja, media sosial, pas foto, surat lamaran, proposal) serta tombol "Lamar Posisi Ini" pada `/lowongan/{id}` masih berjalan di `localStorage` (`career-mock.js`) dan belum terhubung ke `Applicant\*Controller`.
2. **Dualisme Antarmuka Admin (`layouts/admin` vs `layouts/app`):** Rute operasional utama seperti `admin.applications.index`, `admin.applications.show`, `admin.interns.index`, dan `admin.employees.index` tidak tertaut pada bilah navigasi `layouts/admin.blade.php`.
3. **Ketidaksinkronan Jalur Persetujuan Pendaftar:** `Admin\ApplicantManagementController::updateStatus()` pada `/admin/pendaftar` memperbarui status langsung tanpa memanggil `Application::accept()`/`fn_accept_application()`, sehingga penempatan magang (`intern_placements`) tidak otomatis terbentuk dari halaman ini, dan pencatatan riwayat/log mengalami kesalahan nama kolom (`comment` vs `note`, `details` vs `metadata`).
4. **Kesenjangan Skema Log & Flash Session:** `CalonNasabahController::store()` dan `CertificateController::issue()` menggunakan `category => 'compliance'` yang tidak ada dalam enum `activity_logs.category`. Sementara itu, `layouts/admin.blade.php` mengecek `session('success')`, sedangkan controller mem-*flash* `session('status')`.
5. **Visualisasi SIE Masih Statis:** Grafik tren dan komposisi di `admin/dashboard.blade.php` masih statis, tombol ekspor masih `alert(...)`, dan tabel `dashboard_daily_stats` serta *view* SQL belum digunakan oleh dashboard.
6. **Ketidakkonsistenan Konten & Duplikasi Asset/Rute:** Terdapat perbedaan jumlah cabang pada Beranda (*6 Kantor / 4 Kota*) vs Tentang Kami (*7 Cabang / 5 Kota*); `$jobOpenings` di `/` tidak dirender; rute `admin.employees.index` & `admin.interns.index` serta `admin.jobs.*` terdefinisi ganda di `routes/web.php`; terdapat berkas legacy yang tidak terpakai; serta `window.EWF_DEMO_ENABLED = true` masih aktif di `layouts/public.blade.php`.
7. **Ketiadaan Fitur Unduh & Render Dokumen Resmi (`issued_documents`):** Belum ada controller/rute untuk menghasilkan PDF dari `document_templates` atau mengunduh file LoA dan Sertifikat resmi.
8. **Captcha Login/Register & Pengaturan Admin Belum Penuh:** ReCAPTCHA di halaman auth masih simulasi visual JS, dan beberapa field di `admin/pengaturan` (bio, jabatan, lokasi, toggle notifikasi, keluar semua perangkat) belum persisten di backend.

### B. Fitur dalam Tahap Pengembangan / Transisi

- Integrasi penuh M2–M5 modul Karir (`CATATAN_BACKEND.md` mendokumentasikan pemetaan celah antara UI karir mock dan tabel backend yang sudah tersedia).
- Otomatisasi ETL SIE (logika SQL telah dibuat di `DashboardStatsSeeder` dengan catatan akan dipindahkan ke `php artisan etl:run`).
- Pengelolaan konten dinamis website (tabel `site_contents`, `carousel_slides`, `gallery_items` sudah dimigrasi tetapi belum memiliki modul UI/controller).

### C. Peluang Pengembangan Lanjutan

1. Mengganti lapisan `career-mock.js` secara bertahap dengan endpoint API/form Laravel ke `/pelamar/*` (termasuk menyepakati penambahan tabel pendukung resume jika diperlukan) dan menautkan seluruh modul `admin/applications/*` & `admin/interns/*` ke `layouts/admin.blade.php`.
2. Mengimplementasikan *Artisan command* `etl:run` terjadwal serta menghubungkan grafik `admin/dashboard.blade.php` ke `dashboard_daily_stats`, `v_application_funnel`, dan `mv_monthly_applications` menggunakan pustaka grafik interaktif untuk mendukung *Drilldown* dan *What-if Analysis*.
3. Mengimplementasikan generator/unduhan PDF LoA dan Sertifikat memakai `document_templates` serta rute unduh terproteksi `IssuedDocumentPolicy`.
4. Memperbaiki bug kolom `ActivityLog`/`ApplicationStatusHistory`, menstandardisasi pesan flash `layouts/admin.blade.php`, serta mengaktifkan *server-side verification* untuk captcha pada login/registrasi dan menonaktifkan `EWF_DEMO_ENABLED` sebelum rilis produksi.

---

## 18. Relevansi Proyek terhadap Mata Kuliah

Pemetaan berikut merupakan **potensi pemetaan bukti aktivitas teknis proyek** terhadap bidang mata kuliah konversi PKL (bukan klaim pemenuhan otomatis; validasi akhir tetap mengacu pada silabus/RPS resmi program studi):

### 1. Front End dan Backend Developer
- **Aktivitas Proyek Relevan:** Pengembangan aplikasi web full-stack menggunakan Laravel MVC, Blade, Tailwind CSS, dan JavaScript vanilla.
- **Fitur / Pekerjaan Teknis:** Pembuatan halaman publik responsif (`welcome`, `about`, `karir`), *partial fragment loading* via Fetch API (`career-catalog.js`), *FormRequest* & *Eloquent ORM*, CRUD lowongan dengan unggah gambar, alur lamaran + unggah berkas privat, serta portal Admin dan Operator.
- **Teknologi / Metode:** PHP 8.5, Laravel 13, Blade, Tailwind CSS v4 (Vite) & CDN, Vanilla JS (Fetch, DOMParser, History API).
- **Bukti Tersedia:** `routes/web.php`, `app/Http/Controllers/**`, `resources/views/**`, `public/js/career-catalog.js`, `vite.config.js`.
- **Keterbatasan / Bukti Kurang:** Modul karir (`/profil*`, `/riwayat-lamaran`) masih memakai mock `localStorage`, beberapa tombol panel admin masih berupa `alert(...)`, serta `layouts/public` & `layouts/admin` masih bergantung pada Tailwind CDN alih-alih *build* Vite.
- **Alasan Relevansi:** Menunjukkan kompetensi merancang antarmuka responsif, interaksi asinkron *client-server*, pemodelan MVC, validasi, dan integrasi basis data.

### 2. Structured Query Language (SQL)
- **Aktivitas Proyek Relevan:** Perancangan skema relasional, optimasi indeks, pemrograman objek database PostgreSQL, dan query agregasi.
- **Fitur / Pekerjaan Teknis:** Pembuatan 23 migrasi dengan *foreign key* (`cascade`/`restrict`/`nullOnDelete`), *composite unique constraints*, migrasi indeks pencarian/audit (`2026_11_26_071144`), 2 *trigger function* PL/pgSQL (`fn_log_application_status`, `fn_log_role_change`), 1 *stored function* transaksional dengan `FOR UPDATE` (`fn_accept_application`), 2 *view* (`v_application_funnel`, `v_job_applicant_counts` dengan `LEFT JOIN` + `RANK() OVER`), dan 1 *materialized view* (`mv_monthly_applications` dengan CTE + `LAG()`), serta prototipe query ETL (`DashboardStatsSeeder`).
- **Teknologi / Metode:** PostgreSQL (PL/pgSQL, CTE, Window Functions, Triggers, Stored Functions, Materialized Views, Row Level Security).
- **Bukti Tersedia:** `database/migrations/2026_11_16_100001` s.d. `2026_12_03_033915`, khususnya `create_postgres_objects.php` dan `DashboardStatsSeeder.php`.
- **Keterbatasan / Bukti Kurang:** Sebagian objek (`v_application_funnel`, `v_job_applicant_counts`, `mv_monthly_applications`) belum dipanggil oleh *controller* dashboard; jalannya *stored function* dan *trigger* tercantum dalam tes `PostgresFeatureTestCase` namun belum dapat dieksekusi di sandbox audit ini.
- **Alasan Relevansi:** Memperlihatkan penerapan langsung konsep SQL dasar hingga lanjut (*joins, constraints, triggers, stored routines, window functions, CTE, views*).

### 3. Testing dan Implementasi
- **Aktivitas Proyek Relevan:** Penyusunan skenario uji otomatis (*feature & unit testing*), isolasi data uji, integrasi modul, dan penyiapan dokumentasi kontrak teknis.
- **Fitur / Pekerjaan Teknis:** Penulisan 24 berkas PHPUnit meliputi pengujian keamanan login, OTP, policy otorisasi, alur lamaran & unggah file, manajemen admin/operator, dan pencegahan regresi XSS/CSV injection; penulisan `docs/backend-contract.md`, `docs/otp-security-design.md`, dan `CATATAN_BACKEND.md`.
- **Teknologi / Metode:** PHPUnit 12, Laravel Testing (`Storage::fake`, `Mail::fake`, `travelTo`), `Refresh/Transaction` rollback pada `PostgresFeatureTestCase`, in-memory SQLite pada `OperatorPortalTestCase`.
- **Bukti Tersedia:** `tests/Unit/*`, `tests/Feature/**`, `phpunit.xml`, `docs/*.md`, `CATATAN_BACKEND.md`.
- **Keterbatasan / Bukti Kurang:** Pengujian gagal dijalankan pada sesi audit karena error `autoload.php` pada PHPUnit di sandbox; tidak ditemukan dokumen log/laporan UAT manual formal; serta 1 tes pada `ApplicantApplicationFlowTest` tidak sinkron dengan `welcome.blade.php` terkini.
- **Alasan Relevansi:** Membuktikan praktik penulisan *automated test* berbasis risiko dan dokumentasi kontrak implementasi sistem.

### 4. Sistem Informasi Eksekutif (SIE)
- **Aktivitas Proyek Relevan:** Perancangan arsitektur data ringkasan manajerial, KPI eksekutif, dan prototipe ETL untuk pemantauan rekrutmen dan prospek bisnis.
- **Fitur / Pekerjaan Teknis:** Penyediaan halaman Beranda Eksekutif (`admin/dashboard`) dan Overview Operator (`operator/dashboard`), tabel agregasi harian `dashboard_daily_stats`, log `etl_runs`, prototipe ETL `DashboardStatsSeeder`, serta *view* tren bulanan `mv_monthly_applications`.
- **Teknologi / Metode:** Pemodelan tabel fakta agregat (*Extract–Transform–Load*), *Materialized View*, *Window Function* (`LAG` untuk *MoM growth*), dan penyajian KPI dashboard.
- **Bukti Tersedia:** `Admin\DashboardController`, `Operator\DashboardController`, `resources/views/admin/dashboard.blade.php`, `resources/views/operator/dashboard.blade.php`, `create_dashboard_stats_and_etl_runs_tables.php`, `DashboardStatsSeeder.php`, `create_postgres_objects.php`.
- **Keterbatasan / Bukti Kurang:** Grafik pada `admin/dashboard.blade.php` masih SVG *hardcoded* dengan beberapa angka KPI statis; `etl:run` sebagai command terjadwal belum diimplementasikan; **Drilldown Analysis** dan **What-if Analysis** belum ada.
- **Alasan Relevansi:** Menunjukkan pemahaman konseptual dan arsitektur fondasi SIE (KPI, ETL, agregasi historis), sekaligus memperjelas komponen yang masih memerlukan penyelesaian menuju SIE interaktif penuh.

### 5. Keamanan Sistem Informasi
- **Aktivitas Proyek Relevan:** Implementasi aspek *Authentication, Authorization, Accounting* (3A), perlindungan data sensitif (*cryptography*), mitigasi serangan web umum, dan *database hardening*.
- **Fitur / Pekerjaan Teknis:** OTP HMAC-SHA256 dengan *rate limit* & anti-enumeration (`OtpService`, `PasswordOtpController`), *account lockout* 5x salah (`AuthenticatedSessionController`), RBAC & Policies (`RoleMiddleware`, `ApplicationPolicy`, `IssuedDocumentPolicy`), enkripsi NIK/telepon AES-256 + blind index HMAC + *masked display* + audit *Reveal NIK*, penyimpanan berkas privat UUID, *security headers* (`SecurityHeaders`), proteksi *CSV formula injection* (`AuditTrailController`), audit trail *append-only* (`activity_logs`), serta *Row Level Security* pada PostgreSQL/Supabase (`enable_rls_on_public_tables.php`).
- **Teknologi / Metode:** Enkripsi simetris Laravel `Crypt`, HMAC-SHA256, `hash_equals()`, Bcrypt, PostgreSQL RLS, HTTP Security Headers, Rate Limiting, Row Locking (`lockForUpdate`).
- **Bukti Tersedia:** `docs/otp-security-design.md`, `app/Services/OtpService.php`, `app/Models/Profile.php`, `app/Http/Middleware/*`, `app/Http/Controllers/Auth/*`, `app/Http/Controllers/Operator/AuditTrailController.php`, `enable_rls_on_public_tables.php`.
- **Keterbatasan / Bukti Kurang:** Captcha di form login/register masih berupa animasi sisi klien (`auth.js`); migrasi RLS tidak otomatis melindungi tabel yang dibuat setelahnya (`calon_nasabahs`); data mock `localStorage` menyimpan input profil tanpa enkripsi; serta `try/catch` pada beberapa controller admin menelan kegagalan penulisan `ActivityLog`.
- **Alasan Relevansi:** Memberikan bukti teknis yang sangat kaya dan terukur mengenai penerapan kontrol keamanan informasi di lapisan aplikasi maupun basis data.

---

## 19. Kesimpulan

Website PT Equityworld Futures telah dibangun sebagai aplikasi Laravel 13 + PostgreSQL (Supabase) dengan fondasi *backend* dan keamanan yang kuat—mencakup sistem autentikasi OTP, RBAC 4 peran, enkripsi data sensitif pelamar, pengelolaan lowongan & lamaran privat, portal operator dengan audit trail ekspor CSV, serta objek SQL tingkat lanjut (trigger, stored function, view, materialized view, dan RLS).

Meskipun demikian, audit menyeluruh menunjukkan bahwa proyek ini **masih berada pada fase transisi integrasi antara antarmuka baru dan modul backend yang sudah matang**. Halaman profil karir publik (`/profil*`, `/riwayat-lamaran`, tombol lamar pada `/lowongan/{id}`) masih beroperasi menggunakan *mock* `localStorage`, sejumlah tombol serta grafik pada tampilan baru Admin Panel (`admin/dashboard`, `admin/pendaftar`, `admin/calon-nasabah`, `admin/sertifikat`, `admin/pengaturan`) masih bersifat statis/`alert(...)` dengan data *fallback*, fitur Drilldown dan What-if Analysis pada SIE belum tersedia, dan seluruh rangkaian PHPUnit belum berhasil dieksekusi lolos dalam sesi audit ini. Dokumentasi ini dapat digunakan sebagai acuan faktual dan objektif bagi penyusunan Laporan PKL serta rencana penyempurnaan sistem selanjutnya.

---

## 20. Lampiran Struktur Proyek dan *Evidence Matrix*

### 20.1 Evidence Matrix Verifikasi Proyek

| Topik | Temuan | Bukti / Path File | Status Verifikasi |
|---|---|---|---|
| **Versi PHP & Framework** | PHP `8.5.6`, Laravel `13.35.0`, Tailwind v4 (`@tailwindcss/vite`), Vite `8`, PHPUnit `12.5.39`. | `composer.json`, `package.json`, `vite.config.js`, output `php -v`, `php artisan --version`, `composer show --direct` | **Terverifikasi** |
| **Jumlah & Daftar Rute** | Total 85 rute aplikasi non-vendor aktif (`web.php` + `karir.php`); `routes/auth.php` tidak dimuat. | `routes/web.php`, `routes/karir.php`, output `php artisan route:list --except-vendor` | **Terverifikasi** |
| **Sistem Autentikasi & OTP** | Registrasi (role null), verifikasi email OTP, login lockout 5x, opsional 2FA OTP, reset password OTP, HMAC-SHA256 + rate limit. | `app/Http/Controllers/Auth/*`, `app/Services/OtpService.php`, `config/otp.php`, `docs/otp-security-design.md` | **Terverifikasi** |
| **Captcha Login & Register** | Elemen `.capw` / reCAPTCHA hanya animasi klien 700 ms tanpa verifikasi server. | `resources/views/auth/login.blade.php:35`, `register.blade.php:39`, `public/assets/js/auth.js:6,95-106` | **Terverifikasi** |
| **Website Publik & Katalog Karir** | `/` query `$jobOpenings` tetapi `welcome.blade.php` tidak merendernya; `/peluang-karir` & `/lowongan/{id}` membaca `job_openings` via `KarirController` + fetch fragment. | `routes/web.php:29-40`, `resources/views/welcome.blade.php`, `app/Http/Controllers/KarirController.php`, `public/js/career-catalog.js` | **Terverifikasi** |
| **Portal Pelamar (Dual Mode)** | `/pelamar/*` full backend + enkripsi `Profile` + disk `local` privat; `/profil*`, `/riwayat-lamaran`, `/ubah-sandi`, tombol lamar `/lowongan/{id}` memakai `localStorage` mock (`career-mock.js`), kecuali `/pilih-jalur` (`POST /pelamar/jalur`). | `app/Http/Controllers/Applicant/*`, `resources/views/applicant/*`, `routes/karir.php`, `public/js/career-mock.js`, `career-applications.js`, `CATATAN_BACKEND.md` | **Terverifikasi** |
| **Panel Admin (Dual UI & Bug Log)** | `admin/jobs/*`, `admin/applications/*`, `admin/interns/*`, `admin/employees/*` fungsional; `admin/dashboard`, `pendaftar`, `calon-nasabah`, `sertifikat`, `pengaturan` memiliki tombol `alert(...)`, fallback dummy, dan bug penulisan `ActivityLog`/`ApplicationStatusHistory`. | `app/Http/Controllers/Admin/*`, `resources/views/admin/**`, `resources/views/layouts/admin.blade.php` | **Terverifikasi** |
| **Portal Operator** | Dashboard real-time (termasuk `etl_runs`), manajemen user/admin (tanpa delete permanen, revoke DB session), audit trail + ekspor CSV anti-formula-injection. | `app/Http/Controllers/Operator/{Dashboard,User,AuditTrail}Controller.php`, `resources/views/operator/*`, `docs/backend-contract.md` | **Terverifikasi** |
| **SIE (Dashboard, ETL, Drilldown, What-if)** | Grafik tren & donat `admin/dashboard` SVG statis; `dashboard_daily_stats`, `etl_runs`, *views*, `mv_monthly_applications`, dan `DashboardStatsSeeder` tersedia di DB tetapi belum dipakai dashboard; Drilldown & What-if tidak ada. | `resources/views/admin/dashboard.blade.php:248-354`, `Admin\DashboardController.php`, `database/migrations/*100013*`, `*100015*`, `DashboardStatsSeeder.php` | **Terverifikasi** |
| **Keamanan & Enkripsi Database** | Enkripsi AES-256 NIK/HP + HMAC blind index, `SecurityHeaders`, RLS Supabase pada tabel `public` awal (`calon_nasabahs` menyusul setelah migrasi RLS). | `app/Models/Profile.php`, `app/Http/Middleware/SecurityHeaders.php`, `database/migrations/*100016*`, `2026_11_24_000001` | **Terverifikasi** |
| **Eksekusi Pengujian Otomatis** | 24 file tes ada di `tests/`; eksekusi PHPUnit di sandbox gagal membuka `vendor/autoload.php` (`exit code 1`). Pengujian manual tidak terdokumentasi di repo. | `tests/**`, `phpunit.xml`, output eksekusi perintah `php artisan test` & `phpunit` | **Ada di Repo; Eksekusi Gagal di Lingkungan Audit** |
| **Workflow AI & Riwayat Pengembangan** | Konfigurasi `boost.json`, `.mcp.json`, `AGENTS.md`, `CLAUDE.md`, `.agents/skills/*`, dan 81 commit Git; pembagian detail peran manusia vs AI per fitur belum dapat dipastikan dari kode saja. | `boost.json`, `.mcp.json`, `AGENTS.md`, `CLAUDE.md`, `git log` | **Terverifikasi Sebagian (Perlu Konfirmasi Developer)** |

### 20.2 Daftar Pertanyaan yang Masih Memerlukan Konfirmasi Pengembang

1. **Integrasi Lanjutan Jalur Karir:** Kapan modul `/profil*`, `/riwayat-lamaran`, dan aksi *"Lamar Posisi Ini"* di `/lowongan/{id}` akan dimigrasikan dari `career-mock.js` (`localStorage`) ke endpoint backend `/pelamar/*`, serta apakah tabel tambahan (riwayat pendidikan berulang, keahlian, pengalaman kerja, sosial media) akan ditambahkan?
2. **Konsolidasi Antarmuka Admin:** Mengapa modul fungsional `admin/applications/*`, `admin/interns/*`, dan `admin/employees/*` (`layouts/app`) belum ditautkan ke navbar `layouts/admin.blade.php`, dan bagaimana rencana penyatuan dengan `admin/pendaftar.blade.php`?
3. **Penyelesaian SIE & ETL:** Apakah grafik SVG statis di `admin/dashboard.blade.php` akan dihubungkan ke `dashboard_daily_stats` / `mv_monthly_applications`, dan apakah *Artisan command* `php artisan etl:run` serta fitur Drilldown / What-if Analysis direncanakan masuk dalam lingkup PKL?
4. **Kredensial Demo vs Produksi & Data Cabang:** Manakah informasi resmi jumlah cabang PT Equityworld Futures yang valid (Beranda tertulis 6 kantor di 4 kota, Tentang Kami tertulis 7 cabang di 5 kota), serta kapan `window.EWF_DEMO_ENABLED = true` dan data fallback dummy di controller admin akan dinonaktifkan?
5. **Hasil Eksekusi Pengujian:** Bagaimana hasil pengujian PHPUnit (baik suite SQLite maupun suite `PostgresFeatureTestCase` terhadap database PostgreSQL lokal/staging) serta bukti pengujian manual/UAT oleh tim pengembang?
6. **Detail Alur Kerja AI:** Peran spesifik apa saja yang dikerjakan langsung oleh masing-masing anggota tim pengembang vs asisten AI (Claude Code / Cursor / Antigravity) selama proses analisis, implementasi *backend*, perancangan UI, dan *debugging*?
