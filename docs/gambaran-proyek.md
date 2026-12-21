# Gambaran Proyek

Dokumen ini menjelaskan produk dan perilakunya berdasarkan source code yang
tersedia saat audit. Frontend adalah antarmuka yang digunakan di browser;
backend adalah kode server yang memproses permintaan dan menyimpan data.
`localStorage` adalah penyimpanan lokal browser, bukan database server. Route
memetakan URL dan metode HTTP ke handler; middleware memeriksa permintaan
sebelum handler dijalankan; policy menentukan izin terhadap record tertentu.
Label `[JALAN]` berarti halaman/aksi terhubung ke backend aplikasi;
`[SEBAGIAN]` berarti hanya sebagian alur yang terhubung; `[SIMULASI]` berarti
perilaku utamanya dijalankan atau disimpan di browser; `[BELUM ADA]` berarti
implementasi aktifnya tidak ditemukan. Jumlah tabel berasal dari migrasi
repository, bukan pemeriksaan database produksi. Nilai rahasia, nilai
konfigurasi, alamat email, serta data pribadi nyata tidak dicantumkan.

## 0. Fakta kunci

| Fakta | Hasil yang dapat dibuktikan | Bukti |
|---|---|---|
| Nama/identitas produk | Website informasi dan rekrutmen PT Equityworld Futures (EWF) Praxis Surabaya; nama produk formal tersendiri tidak ditemukan. | `resources/views/karir/pilih-jalur.blade.php`, `resources/views/layouts/public.blade.php` |
| Jenis aplikasi | Website publik dengan katalog karir, autentikasi, panel admin, portal operator, dan portal pelamar berbasis Laravel. | `routes/web.php`, `routes/karir.php`, `resources/views/` |
| Bahasa dan framework | PHP minimum manifest `^8.3`; Laravel `^13.17`. Runtime lokal yang diperiksa: PHP 8.5.6 dan Laravel Framework 13.35.0. Versi server produksi tidak diketahui. | `composer.json`; keluaran `php -v`, `php artisan --version` |
| Frontend | Blade, JavaScript browser, Tailwind CSS `^4.0.0`, Vite `^8.0.0`; sejumlah layout memuat Tailwind melalui CDN. | `package.json`, `vite.config.js`, `resources/views/layouts/`, `public/js/` |
| Basis data | Migrasi mendefinisikan tabel dan objek khusus PostgreSQL, termasuk `jsonb`, fungsi PL/pgSQL, trigger, dan RLS bersyarat. Koneksi Supabase aktif tidak bisa dipastikan dari source. | `config/database.php`, `database/migrations/2026_11_16_100015_create_postgres_objects.php`, `database/migrations/2026_11_16_100016_enable_rls_on_public_tables.php` |
| Tabel | 25 tabel dibuat oleh migrasi: 18 tabel aplikasi termasuk `users`, dan 7 tabel pendukung Laravel. Ini bukan hitungan keadaan database produksi. | 24 file dalam `database/migrations/`; 25 pemanggilan `Schema::create` |
| Route | 89 route aplikasi dengan `php artisan route:list --except-vendor`; 93 route jika route pendukung framework juga dihitung. | `routes/web.php`, `routes/karir.php`, hasil `php artisan route:list` |
| Halaman | 60 file Blade keseluruhan. 50 template dihitung sebagai halaman dengan mengecualikan folder `layouts/`, `partials/`, `emails/`, dan file bernama diawali `_`; ini bukan jumlah URL unik. | `resources/views/` |
| Peran | Pengunjung, akun terdaftar yang belum memilih jalur, Pemagang (`magang`), Pekerja (`karyawan`), admin, dan operator. | `app/Models/User.php`, migrasi role pengguna, `routes/web.php` |
| Status keseluruhan | **[SEBAGIAN]**: katalog, autentikasi, beberapa portal, dan proses lamaran server aktif; sebagian besar pengalaman karir publik masih menggunakan data mock/localStorage dan tidak menyatu dengan portal pelamar backend. | `public/js/career-mock.js`, `public/js/career-wizard.js`, `public/js/career-applications.js`, `app/Http/Controllers/Applicant/` |

## 1. Ringkasan

Proyek ini adalah website informasi dan rekrutmen EWF Praxis Surabaya. Pengunjung
dapat membaca informasi perusahaan dan lowongan, sedangkan pelamar dapat
mendaftar dan mengisi data melalui tampilan karir publik. Di samping tampilan
tersebut, tersedia portal pelamar backend yang dapat menyimpan profil, membuat
draft lamaran, menerima dokumen, dan mencatat status. Panel admin mengelola
lowongan, lamaran, penempatan, serta penerbitan dan pencetakan sertifikat;
operator mengelola akun admin dan audit. Kedua pengalaman karir—halaman publik
yang banyak memakai localStorage dan portal pelamar yang memakai database—
belum tersambung utuh. Bukti: `routes/web.php`, `routes/karir.php`,
`app/Http/Controllers/Applicant/`, `app/Http/Controllers/Admin/`,
`app/Http/Controllers/Operator/`, `public/js/career-mock.js`.

Fitur utama:

- Halaman publik Beranda, Tentang Kami, dan Peluang Karir dengan data katalog
  lowongan dari server. (`routes/web.php`, `app/Http/Controllers/KarirController.php`)
- Pendaftaran akun, verifikasi email dengan OTP (kode sekali pakai), login,
  OTP login opsional, serta reset sandi. (`app/Http/Controllers/Auth/`,
  `app/Services/OtpService.php`)
- Wizard resume dan menu karir untuk Pemagang/Pekerja; sebagian besar
  penyimpanan layar ini masih simulasi browser. (`public/js/career-wizard.js`,
  `public/js/career-profile.js`, `public/js/career-mock.js`)
- Portal pelamar backend untuk profil, lowongan sesuai jalur, unggah dokumen,
  pengiriman lamaran, dan riwayat database. (`app/Http/Controllers/Applicant/`)
- Panel admin untuk lowongan, review lamaran, penempatan magang dan sertifikat,
  termasuk halaman cetak sertifikat. (`app/Http/Controllers/Admin/`,
  `resources/views/admin/sertifikat-print.blade.php`)
- Portal operator untuk akun admin, dashboard, audit log dan CSV (berkas tabel
  teks yang dipisahkan koma).
  (`app/Http/Controllers/Operator/`)
- Perlindungan tertentu pada profil, dokumen privat, akses berbasis role dan
  pencatatan aktivitas. (`app/Models/Profile.php`,
  `app/Policies/ApplicationPolicy.php`, `app/Models/ActivityLog.php`)

## 2. Latar belakang dan tujuan

Fitur yang ada menunjukkan bahwa aplikasi dimaksudkan untuk mempublikasikan
informasi dan lowongan, menerima data calon pelamar, serta membantu admin meninjau
lamaran dan mengelola peserta magang. Operator memiliki fungsi terpisah untuk
mengelola akun admin dan memeriksa aktivitas. Manfaat yang tampak dari kode:
lowongan bisa ditampilkan dari database, dokumen lamaran dapat disimpan di disk
privat, dan status lamaran dapat ditinjau melalui panel.

Tujuan bisnis resmi, masalah organisasi yang mendasari aplikasi, ukuran
keberhasilan, dan kebijakan proses rekrutmen: **[DATA KURANG]**. Source yang
diperiksa menjelaskan fungsi aplikasi, tetapi tidak menetapkan rumusan tujuan
bisnis. Bukti fungsi: `app/Http/Controllers/KarirController.php`,
`app/Http/Controllers/Applicant/`, `app/Http/Controllers/Admin/`,
`app/Http/Controllers/Operator/`.

## 3. Pengguna dan peran

| Peran | Dapat dilakukan | Batas/ketentuan | Mekanisme pembeda | Status |
|---|---|---|---|---|
| Pengunjung | Membuka Beranda, Tentang Kami, katalog dan detail lowongan. | Tidak dapat menggunakan route pelamar yang mensyaratkan login. | Tidak memiliki sesi autentikasi. | [JALAN] |
| Akun baru/belum memilih jalur | Mendaftar, memverifikasi email, lalu memilih jalur. | Kolom role dapat kosong; belum memenuhi middleware role pelamar. | `users.role` nullable sampai jalur disimpan. | [SEBAGIAN] |
| Pemagang | Melihat lowongan magang dan mengirim lamaran lewat portal pelamar. | Profil server mensyaratkan data magang; dokumen backend wajib CV, KTP, dan transkrip. | `role = magang`; route pelamar memakai `role:magang,karyawan`. | [JALAN] pada portal backend; wizard publik [SEBAGIAN]. |
| Pekerja | Melihat lowongan kerja dan mengirim lamaran lewat portal pelamar. | Profil server memakai field umum; dokumen backend wajib CV dan KTP. | `role = karyawan`; tipe lowongan diperiksa server. | [JALAN] pada portal backend; wizard publik [SEBAGIAN]. |
| Admin | Mengelola lowongan, meninjau lamaran, mengelola penempatan, melihat dashboard/pengaturan, dan mengurus sertifikat. | Penghapusan lowongan tidak dilakukan oleh controller; beberapa halaman admin lama memiliki fallback/demo. | `RoleMiddleware`, pemeriksaan controller, dan grup route. | [SEBAGIAN] |
| Operator | Mengelola akun admin, dashboard, audit log dan ekspor; beberapa route panel admin juga memperbolehkan operator. | Route lowongan efektif admin-only; tidak semua halaman lama operator memiliki route aktif. | Grup route `role:operator`, `RoleMiddleware`, serta pemeriksaan controller. | [JALAN] untuk route operator aktif. |

Bukti: `app/Models/User.php`, `app/Http/Middleware/RoleMiddleware.php`,
`app/Http/Middleware/EnsureEmailIsVerified.php`,
`app/Policies/ApplicationPolicy.php`, `routes/web.php`,
`app/Http/Controllers/Admin/`, `app/Http/Controllers/Operator/`.

## 4. Fitur per area

### 4.a. Landing page publik

- **Beranda (`/`) — [JALAN].** Menampilkan landing page dan mengambil lowongan
  yang memenuhi scope `JobOpening::open()`, termasuk pemeriksaan aktif dan
  tenggat. Jika query melempar error, controller mengembalikan daftar kosong.
  Bukti: `routes/web.php`, `app/Models/JobOpening.php`,
  `resources/views/welcome.blade.php`.
- **Tentang Kami (`/tentang`) — [JALAN].** Route menampilkan konten Blade
  (template HTML Laravel) yang statis. Tidak ditemukan pengelolaan konten
  halaman ini dari panel admin.
  Bukti: `routes/web.php`, `resources/views/about.blade.php`.
- **Peluang Karir (`/peluang-karir`) — [JALAN] untuk katalog; [SEBAGIAN] untuk
  pengalaman melamar.** Katalog mengambil lowongan aktif dari database,
  mendukung pencarian, filter tipe, paginasi enam hasil, dan pemuatan fragmen
  HTML via `fetch`. Jika permintaan fragmen gagal, browser kembali ke navigasi
  normal. Controller katalog hanya menyaring `is_active`, bukan tenggat.
  Bukti: `app/Http/Controllers/KarirController.php`,
  `app/Support/KarirJobPresenter.php`, `public/js/career-catalog.js`.
- **Detail lowongan (`/lowongan/{id}`) — [JALAN] untuk konten; [SIMULASI] untuk
  tombol Lamar publik.** Detail menampilkan data yang disiapkan presenter.
  Query detail hanya menyaring lowongan aktif; tombol Lamar menggunakan mock
  browser, bukan endpoint apply server. Bukti:
  `app/Http/Controllers/KarirController.php`,
  `resources/views/karir/lowongan-detail.blade.php`,
  `public/js/career-applications.js`.

### 4.b. Akun dan autentikasi

- **Daftar akun — [JALAN].** Form meminta nama, email dan sandi; backend
  memvalidasi nama, email unik/valid, dan kebijakan sandi. User dibuat aktif
  dengan role kosong, profil awal dibuat, lalu verifikasi email dimulai.
  Checkbox persetujuan pada UI tidak tampak divalidasi atau disimpan server.
  Bukti: `resources/views/auth/register.blade.php`,
  `app/Http/Controllers/Auth/RegisteredUserController.php`.
- **Verifikasi email — [JALAN].** Pengguna memasukkan OTP (kata sandi sekali
  pakai); kode diverifikasi
  server dan status email ditandai terverifikasi. Jika pengiriman gagal,
  controller menampilkan pesan agar pengguna mencoba lagi.
  Bukti: `app/Http/Controllers/Auth/EmailVerificationController.php`,
  `app/Services/OtpService.php`, `app/Services/OtpDeliveryService.php`.
- **Login — [JALAN].** Backend mengautentikasi sandi dan memeriksa status akun.
  Lima kegagalan sandi berturut-turut mengunci akun selama 15 menit. Jika
  diaktifkan untuk role tertentu, login menambahkan OTP email sebelum sesi
  autentikasi dibuat. Bukti:
  `app/Http/Controllers/Auth/AuthenticatedSessionController.php`,
  `app/Http/Controllers/Auth/LoginOtpController.php`, `config/otp.php`.
- **Lupa/reset sandi — [JALAN].** Permintaan mengembalikan pesan generik untuk
  alamat yang terdaftar maupun tidak. OTP enam digit kedaluwarsa setelah 10
  menit, maksimal lima percobaan; layanan juga membatasi kirim ulang. Setelah
  OTP benar, tantangan reset terikat sesi dan berlaku 10 menit. Bukti:
  `app/Http/Controllers/Auth/PasswordOtpController.php`,
  `app/Services/OtpService.php`, `routes/web.php`.
- **Ubah sandi pada menu karir — [SIMULASI].** UI `/ubah-sandi` berjalan di
  browser; tidak ditemukan request dari halaman itu ke endpoint perubahan sandi.
  Ini berbeda dari reset sandi OTP di atas. Bukti: `routes/karir.php`,
  `resources/views/karir/ubah-sandi.blade.php`,
  `public/js/career-password.js`.

### 4.c. Fitur karir pelamar

#### Katalog, pencarian, filter, dan detail

Katalog publik memakai database, mencari kata pada judul/deskripsi, memfilter
tipe `magang` atau `kerja`, dan menampilkan enam hasil per halaman. JavaScript
dapat meminta fragmen hasil tanpa memuat ulang seluruh halaman. Ada cache file
yang masa berlakunya ditentukan oleh konfigurasi karir. Daftar server
`/pelamar/lowongan` merupakan halaman terpisah yang membatasi tipe lowongan
berdasarkan role dan scope lowongan terbuka. **Status katalog: [JALAN];
penyatuan tombol Lamar publik dengan backend: [SEBAGIAN].**

Bukti: `app/Http/Controllers/KarirController.php`,
`app/Http/Controllers/Applicant/JobOpeningController.php`,
`app/Support/KarirJobPresenter.php`, `public/js/career-catalog.js`.

#### Pilih jalur dan wizard Profil Resume

Pengguna terdaftar dapat memilih Pemagang atau Pekerja. Pilihan dikirim dari
JavaScript ke `POST /pelamar/jalur`, dan backend menolak role istimewa serta
perubahan jalur jika profil telah lengkap atau lamaran sudah ada. **Penyimpanan
jalur: [JALAN]; keseluruhan wizard: [SEBAGIAN].**

Wizard publik memiliki enam langkah untuk Pemagang (Biodata, Pendidikan,
Keahlian/Organisasi, Media Sosial, Dokumen, Tinjau Data) dan tujuh untuk Pekerja
dengan tambahan Riwayat Kerja. Aturan validasi browser mencakup:

- **Biodata:** nama, NIK 16 digit, jenis kelamin, tempat/tanggal lahir, nomor
  HP format `08` diikuti 7–12 digit, alamat, kota, nama dan nomor kontak darurat.
- **Pendidikan:** minimal satu dan maksimal tiga entri, jenjang, institusi,
  jurusan, kota, IPK skala 0–4, tahun mulai/lulus; tahun lulus tidak boleh
  sebelum tahun mulai. Untuk Pemagang yang masih aktif, NIM dan semester 1–14.
- **Keahlian/organisasi:** minimal satu dan maksimal sepuluh keahlian; organisasi
  opsional, dibatasi maksimal tiga entri.
- **Riwayat kerja (Pekerja):** maksimal tiga entri, atau pengguna dapat
  menandai belum memiliki pengalaman; tanggal selesai tidak boleh sebelum
  tanggal mulai.
- **Media sosial:** tautan opsional yang diperiksa dengan pola URL.
- **Dokumen:** Pekerja meminta CV PDF, surat lamaran PDF, KTP PDF/JPG/JPEG/PNG,
  dan pas foto JPG/PNG. Pemagang meminta CV PDF, surat lamaran PDF, KTP,
  surat pengantar kampus PDF, dan proposal PDF. Batas UI 2 MB per berkas.
- **Tinjau dan persetujuan:** ringkasan data ditampilkan; checkbox pernyataan
  kebenaran wajib pada UI, checkbox persetujuan lain opsional. Ada tampilan
  captcha sisi browser.

Draft, langkah, dan metadata berkas disimpan di localStorage; konten berkas
wizard tidak dikirim ke backend. Avatar diproses di browser. Backend mempunyai
form profil tersendiri, dengan field yang lebih ringkas. Karena itu, isian dan
file wizard tidak otomatis menjadi profil/berkas lamaran server.

Bukti: `public/js/career-wizard.js`, `public/js/career-mock.js`,
`app/Http/Controllers/Applicant/ProfileController.php`,
`app/Models/Profile.php`, `app/Models/InternDetail.php`.

#### Profil backend dan dokumen lamaran

Form `/pelamar/profil` menyimpan nama, NIK, telepon, tempat/tanggal lahir,
alamat, pendidikan terakhir, dan untuk Pemagang data universitas/jurusan/NIM/
semester. Server memvalidasi field tersebut, tanggal lahir bukan tanggal masa
depan, batas teks, NIK 16 digit dan keunikan NIK; NIK dienkripsi dan memiliki
hash untuk pemeriksaan duplikasi. Kota domisili/kontak darurat, riwayat
pendidikan lengkap, IPK, keahlian, organisasi, riwayat kerja, tautan sosial,
foto profil dan persetujuan wizard tidak semuanya memiliki penyimpanan pada
model profil saat ini.
**Profil backend: [JALAN] untuk field yang tersedia; cakupan resume penuh:
[SEBAGIAN].**

Alur backend terpisah: pelamar membuka daftar lowongan role-nya, membuat draft,
mengunggah dokumen, lalu mengirim draft. Server memeriksa profil lengkap,
kecocokan tipe lowongan, status/tenggat lowongan dan duplikasi lamaran. Upload
dibatasi 2 MB, PDF/JPG/JPEG/PNG, diberi nama UUID dan disimpan pada disk privat.
Dokumen wajib: Pemagang CV/KTP/transkrip; Pekerja CV/KTP. Setelah dikirim, draft
tidak dapat diubah. **Status portal lamaran backend: [JALAN].**

Bukti: `app/Http/Controllers/Applicant/ProfileController.php`,
`app/Http/Controllers/Applicant/JobOpeningController.php`,
`app/Http/Controllers/Applicant/ApplicationController.php`,
`app/Policies/ApplicationPolicy.php`, `config/filesystems.php`.

#### Tombol Lamar publik, “sudah dilamar”, dan Riwayat Lamaran

Popup konfirmasi, cek profil, mismatch jalur, penanda sudah melamar dan daftar
riwayat publik memakai `EwfCareerMock`/localStorage. Riwayat meminta endpoint
server hanya untuk mengecek ID lowongan aktif, bukan mengambil lamaran
pengguna. Route `/pelamar/lamaran` dan detailnya menampilkan data lamaran serta
riwayat status dari database, tetapi merupakan layar backend tersendiri.
**Tampilan apply/riwayat publik: [SIMULASI]; route backend: [JALAN];
pengalaman terpadu: [SEBAGIAN].**

Bukti: `public/js/career-applications.js`, `public/js/career-mock.js`,
`app/Http/Controllers/Applicant/ApplicationController.php`,
`app/Http/Controllers/KarirController.php`, `routes/web.php`.

#### Profil, sandi, LoA, sertifikat, dan navbar pengguna

- **Profil publik — [SIMULASI].** Menu biodata, pendidikan, keahlian,
  pengalaman, sosial dan dokumen menyimpan data mock. Profil backend berada di
  halaman terpisah `/pelamar/profil`. Bukti: `public/js/career-profile.js`,
  `public/js/career-mock.js`, `app/Http/Controllers/Applicant/ProfileController.php`.
- **Ubah sandi karir — [SIMULASI].** Pemeriksaan dilakukan di browser dan tidak
  mengubah sandi backend. Bukti: `public/js/career-password.js`,
  `routes/karir.php`.
- **LoA — [SIMULASI].** Mock dapat memperagakan LoA setelah status demo berubah;
  tidak ditemukan alur route pelamar untuk membuat atau mengambil LoA server.
  Bukti: `public/js/career-mock.js`, `public/js/career-profile.js`,
  `app/Models/IssuedDocument.php`, `routes/web.php`.
- **Sertifikat — [SEBAGIAN].** Panel admin kini dapat membuat record pengajuan,
  menerbitkan sertifikat, mengekspor rekap, dan membuka halaman cetak berbasis
  data. Tombol cetak memakai dialog cetak browser (`window.print()`), bukan
  route unduh berkas PDF untuk pelamar. Menu dokumen pada profil publik masih
  menampilkan data demo. Bukti:
  `app/Http/Controllers/Admin/CertificateController.php`,
  `resources/views/admin/sertifikat.blade.php`,
  `resources/views/admin/sertifikat-print.blade.php`,
  `public/js/career-profile.js`.
- **Navbar karir — [SEBAGIAN].** Identitas login server dapat diberikan ke
  bridge dan logout memakai form Laravel. Data profil/lamaran yang dipakai
  sejumlah komponen tetap berasal dari mock; panel demo juga diaktifkan pada
  layout publik. Bukti: `resources/views/layouts/public.blade.php`,
  `public/js/career-auth-bridge.js`, `public/js/career-ui.js`,
  `public/js/career-mock.js`.

### 4.d. Panel admin

- **Lowongan — [JALAN] untuk admin.** Membuat, melihat, mengubah, mengaktifkan/
  menonaktifkan lowongan dan mengunggah gambar. Server memvalidasi judul maks.
  255 karakter, tipe `magang|kerja`, tenggat tidak di masa lalu, posisi 1–65.535,
  dan gambar JPG/JPEG/PNG/WebP maks. 5 MB dengan dimensi maksimal 4.000 × 4.000.
  `destroy()` menolak penghapusan dan meminta lowongan
  dinonaktifkan. Route/controller efektif admin-only meskipun beberapa route
  berada di grup admin/operator. Bukti:
  `app/Http/Controllers/Admin/JobOpeningController.php`,
  `app/Http/Requests/Admin/StoreJobOpeningRequest.php`,
  `app/Http/Requests/Admin/UpdateJobOpeningRequest.php`, `routes/web.php`.
- **Review lamaran — [JALAN].** Halaman aplikasi admin memfilter dan
  memaginasi lamaran bukan draft; detail menampilkan profil, dokumen dan
  riwayat. Transisi status dibatasi: `submitted` dapat menjadi `in_review`,
  `interview`, `accepted`, atau `rejected`; `in_review` dapat menjadi
  `interview`, `accepted`, atau `rejected`; `interview` dapat menjadi `accepted`
  atau `rejected`. Penerimaan memakai fungsi PostgreSQL
  untuk mengubah status serta membuat penempatan magang. Aksi reveal NIK dan
  kontak WhatsApp dicatat. Bukti:
  `app/Http/Controllers/Admin/ApplicationController.php`,
  `app/Models/Application.php`, migrasi objek PostgreSQL.
- **Halaman pendaftar lama — [SEBAGIAN].** Halaman mencoba membaca lamaran
  database tetapi dapat memakai fallback/preview. Handler status legacy berbeda
  dari halaman aplikasi utama; alur utama yang lebih terhubung adalah
  `/admin/applications`. Bukti:
  `app/Http/Controllers/Admin/ApplicantManagementController.php`,
  `resources/views/admin/pendaftar.blade.php`,
  `app/Http/Controllers/Admin/ApplicationController.php`.
- **Penempatan magang dan karyawan — [JALAN].** Daftar berasal dari data user/
  placement dan route memperbarui detail penempatan dengan validasi. Bukti:
  `app/Http/Controllers/Admin/InternController.php`,
  `app/Http/Controllers/Admin/EmployeeController.php`,
  `app/Http/Requests/Admin/UpdateInternPlacementRequest.php`.
- **Penerbitan sertifikat — [JALAN] untuk record dan tampilan cetak admin.**
  Admin dapat membuat pengajuan dari placement aktif/selesai, menerbitkan satu
  atau semua record yang menunggu, memfilter/mencari, dan mengekspor CSV.
  Controller menghasilkan nomor dokumen dan mencatat aktivitas. Route cetak
  merender Blade berisi data peserta/placement dan template gambar; tombol
  memanggil fungsi print browser. Tidak ditemukan unduhan PDF server atau
  route dokumen pelamar. Bukti:
  `app/Http/Controllers/Admin/CertificateController.php`,
  `resources/views/admin/sertifikat.blade.php`,
  `resources/views/admin/sertifikat-print.blade.php`,
  `app/Models/IssuedDocument.php`, `routes/web.php`.
- **Dashboard/pengaturan — [SEBAGIAN].** Sebagian metrik dashboard mengambil
  database, sementara fallback/preview masih ada pada sejumlah panel.
  Pengaturan admin mempunyai route perubahan profil dan sandi. Bukti:
  `app/Http/Controllers/Admin/DashboardController.php`,
  `app/Http/Controllers/Admin/SettingController.php`,
  `resources/views/admin/dashboard.blade.php`,
  `resources/views/admin/pengaturan.blade.php`.
- **Calon nasabah — [SEBAGIAN].** Ada route penyimpanan dan daftar dengan filter,
  tetapi fallback preview/demonstrasi juga ditemukan. Telepon tabel ini tidak
  memakai cast enkripsi profil. Bukti:
  `app/Http/Controllers/Admin/CalonNasabahController.php`,
  `app/Models/CalonNasabah.php`,
  `database/migrations/2026_11_24_000001_create_calon_nasabahs_table.php`.

### 4.e. Portal operator

- **Akun admin — [JALAN].** Route aktif di `/operator/users` mendukung daftar,
  buat admin, edit, aktif/nonaktif, dan reset sandi sementara. Tidak ada route
  penghapusan admin pada grup aktif. Bukti:
  `routes/web.php`, `app/Http/Controllers/Operator/UserController.php`,
  `resources/views/operator/users/`.
- **Audit log — [JALAN].** Operator dapat meninjau log dengan filter waktu,
  kategori dan pencarian serta paginasi 15 baris. Bukti:
  `app/Http/Controllers/Operator/AuditTrailController.php`,
  `app/Models/ActivityLog.php`, `resources/views/operator/audit/index.blade.php`.
- **Ekspor CSV — [JALAN].** Route ekspor menghasilkan CSV hasil filter,
  membatasi hasil hingga 10.000 baris, dan mencatat aksi ekspor. Bukti:
  `app/Http/Controllers/Operator/AuditTrailController.php`,
  `resources/views/operator/audit/index.blade.php`.
- **Dashboard — [JALAN] untuk metrik yang dihitung backend saat halaman
  diminta.** Dashboard membaca hitungan pengguna, aktivitas, lamaran, lowongan
  dan data ETL (extract-transform-load, proses pemindahan/pengolahan data) jika
  tersedia. Bukti:
  `app/Http/Controllers/Operator/DashboardController.php`,
  `resources/views/operator/dashboard.blade.php`.

## 5. Alur utama

Diagram memisahkan portal publik karir yang sebagian masih mock dari alur
pelamar backend. Panah putus-putus menandai simulasi browser.

### 5.a. Pengunjung sampai melamar

```mermaid
flowchart TD
    Visitor["Pengunjung"] --> Public["Beranda / Tentang / Peluang Karir"]
    Public --> Register["Daftar akun"]
    Register --> Verify["Verifikasi email OTP"]
    Verify --> Track["Pilih jalur"]
    Track --> TrackServer["POST /pelamar/jalur"]
    TrackServer --> Wizard["Wizard profil publik"]
    Wizard -. "profil dan metadata dokumen di localStorage" .-> MockApply["Tombol Lamar publik (simulasi)"]
    TrackServer --> ServerProfile["Form profil backend /pelamar/profil"]
    ServerProfile --> ServerJobs["Lowongan backend /pelamar/lowongan"]
    ServerJobs --> Draft["Buat draft lamaran"]
    Draft --> Upload["Unggah dokumen ke disk privat"]
    Upload --> Submit["Kirim lamaran backend"]
```

Bukti: `routes/web.php`, `routes/karir.php`,
`app/Http/Controllers/Auth/RegisteredUserController.php`,
`app/Http/Controllers/Auth/EmailVerificationController.php`,
`app/Http/Controllers/Applicant/`, `public/js/career-wizard.js`,
`public/js/career-applications.js`.

### 5.b. Lamaran diproses admin hingga diterima

```mermaid
flowchart TD
    Submit["Pelamar mengirim lamaran backend"] --> Submitted["Status submitted"]
    Submitted --> Review["Admin meninjau dan mengubah status"]
    Review --> Accepted{"Diterima?"}
    Accepted -->|Tidak| Other["in_review / interview / rejected"]
    Accepted -->|Ya, magang| Placement["Fungsi PostgreSQL membuat placement"]
    Accepted -->|Ya, kerja| Worker["Lamaran kerja accepted"]
    Placement --> CertRecord["Admin membuat record sertifikat"]
    CertRecord --> Issue["Terbitkan nomor dan status sertifikat"]
    Issue --> Print["Halaman cetak browser untuk admin"]
    Print -. "belum ada route dokumen pelamar" .-> ApplicantDocs["Menu sertifikat publik masih demo"]
```

Penerimaan tidak otomatis membuat LoA atau PDF. Bukti:
`app/Models/Application.php`, `app/Http/Controllers/Admin/ApplicationController.php`,
`database/migrations/2026_11_16_100015_create_postgres_objects.php`,
`app/Http/Controllers/Admin/CertificateController.php`,
`resources/views/admin/sertifikat-print.blade.php`, `public/js/career-mock.js`.

### 5.c. Admin mengelola lowongan sampai tampil di katalog

```mermaid
flowchart LR
    Admin["Admin mengisi form lowongan"] --> Validate["Kelas validasi server memeriksa input"]
    Validate --> Persist["Controller menyimpan job_openings"]
    Persist --> Catalog["KarirController membaca lowongan aktif"]
    Catalog --> Blade["Katalog/detail Blade"]
    Blade --> Async["Pencarian/filter memuat fragmen via fetch"]
```

Bukti: `app/Http/Controllers/Admin/JobOpeningController.php`,
`app/Http/Requests/Admin/StoreJobOpeningRequest.php`,
`app/Http/Controllers/KarirController.php`,
`app/Support/KarirJobPresenter.php`, `public/js/career-catalog.js`.

## 6. Teknologi

| Lapisan | Teknologi/versi yang dinyatakan atau terukur | Pemakaian | Bukti |
|---|---|---|---|
| Backend | PHP `^8.3`, Laravel `^13.17`; runtime lokal PHP 8.5.6/Laravel 13.35.0. | Laravel menyediakan komponen umum aplikasi; Eloquent adalah ORM (pemetaan objek aplikasi ke record database) untuk membaca/menyimpan model. | `composer.json`, `app/`, `routes/`, versi CLI |
| Database | PostgreSQL dan PL/pgSQL (bahasa prosedural untuk fungsi database); versi server tidak dinyatakan. | Tabel, constraint, `jsonb` (kolom untuk data JSON terstruktur), fungsi, trigger (aturan database yang berjalan otomatis pada perubahan data), view, materialized view (hasil query tersimpan untuk dibaca ulang), dan RLS (Row-Level Security, pembatasan akses per baris). | `config/database.php`, migrasi PostgreSQL |
| Template | Blade. | Template HTML Laravel untuk halaman server-rendered, form, token CSRF (perlindungan dari pemalsuan permintaan lintas situs), dan escaping. | `resources/views/` |
| Styling/build | Tailwind CSS `^4.0.0`, Vite `^8.0.0`, `laravel-vite-plugin ^3.1`, `@tailwindcss/vite ^4.0.0`. | Tailwind menyediakan kelas utility untuk styling; Vite membangun/melayani aset frontend. | `package.json`, `vite.config.js`, `resources/css/app.css` |
| JavaScript | JavaScript browser; tidak ada framework SPA yang dideklarasikan di `package.json`. | Katalog async, wizard, modal, navigasi, mock localStorage. | `public/js/`, `resources/js/`, `package.json` |
| Frontend runtime lokal | Node v24.16.0 dan npm 12.2.1 pada mesin audit; batas versi Node tidak ditetapkan manifest. | Menjalankan Vite/concurrently. | `package.json`, keluaran CLI |
| Font/ikon | Plus Jakarta Sans, Inter, Instrument Sans, JetBrains Mono dan Material Symbols; sebagian dimuat dari CDN. | Tipografi dan ikon layout publik/internal. | `resources/views/layouts/`, `resources/css/app.css` |
| Mail | Mail Laravel; `OtpDeliveryService` mengirim mailable OTP. | Verifikasi email, OTP login dan reset sandi. | `app/Services/OtpDeliveryService.php`, `app/Mail/`, `config/mail.php` |
| Penyimpanan | Disk `local` privat, disk `public`, serta konfigurasi S3. Controller upload lamaran menggunakan `local`, gambar lowongan menggunakan `public`. | Dokumen aplikasi dan gambar lowongan. | `config/filesystems.php`, controller applicant/admin |
| Paket penting | Laravel Framework `^13.17`, Tinker `^3.0`; frontend Tailwind/Vite; PHPUnit `^12.5.12` (runtime lokal 12.5.39). | Framework aplikasi, aset, dan test repository. | `composer.json`, `package.json`, `tests/` |

Versi PostgreSQL produksi, layanan hosting, dan storage produksi: **[DATA
KURANG]**. Source berisi sintaks PostgreSQL, tetapi tidak membuktikan server
produksi yang dipakai. Bukti: `composer.json`, `package.json`,
`config/database.php`, `config/filesystems.php`, migrasi.

## 7. Arsitektur dan struktur kode

Pola utama adalah MVC (Model–View–Controller): route memilih controller,
controller memvalidasi permintaan dan memanggil model/service, lalu menghasilkan
Blade, redirect, JSON, atau unduhan. Middleware memeriksa sesi, email dan role;
policy membatasi akses record. Presenter menyiapkan data lowongan untuk view.
JavaScript menambahkan interaksi browser dan beberapa modul karir menyimpan data
mock lokal.

| Folder/file produk | Fungsi |
|---|---|
| `routes/web.php` | Route publik, autentikasi, applicant backend, admin, operator dan dashboard. |
| `routes/karir.php` | Route halaman karir publik dan halaman mock. |
| `app/Http/Controllers/Auth/` | Pendaftaran, verifikasi email, login, OTP dan reset sandi. |
| `app/Http/Controllers/Applicant/` | Profil server, lowongan, draft, dokumen dan riwayat lamaran. |
| `app/Http/Controllers/Admin/` | Lowongan, lamaran, placement, sertifikat dan halaman admin lain. |
| `app/Http/Controllers/Operator/` | Dashboard operator, akun dan audit. |
| `app/Http/Requests/` | Validasi/otorisasi request khusus. |
| `app/Models/` | Model Eloquent dan relasi data. |
| `app/Services/` | OTP, delivery OTP dan logging autentikasi. |
| `app/Policies/` | Otorisasi aplikasi dan dokumen. |
| `app/Http/Middleware/` | Pemeriksaan role/status/email dan header keamanan. |
| `app/Support/KarirJobPresenter.php` | Menyusun data lowongan untuk view. |
| `resources/views/` | Halaman Blade publik dan portal. |
| `resources/css/`, `resources/js/` | Aset yang diproses Vite. |
| `public/js/` | JavaScript UI, termasuk modul mock karir. |
| `database/migrations/` | Tabel dan objek database. |
| `config/` | Konfigurasi aplikasi, mail, storage, OTP, database dan session. |
| `tests/` | Test PHPUnit yang tersedia; tidak dijalankan untuk dokumen ini. |

Alur request:

```mermaid
flowchart LR
    Browser["Browser / form / fetch"] --> Route["Route web"]
    Route -->     Middleware["Token anti-CSRF, auth, verifikasi email, role"]
    Middleware --> Controller["Controller / kelas validasi request"]
    Controller --> Service["Service atau presenter"]
    Service --> Model["Model Eloquent"]
    Model --> DB["PostgreSQL"]
    Controller --> Storage["Disk privat/publik bila perlu"]
    Controller --> Response["Blade / JSON / redirect / unduhan"]
    Response --> Browser
    Browser --> JS["JavaScript UI; localStorage pada modul karir mock"]
```

Bukti: `bootstrap/app.php`, `routes/`, `app/Http/`, `app/Models/`,
`app/Services/`, `app/Policies/`, `resources/views/`, `public/js/`.

## 8. Basis data

### 8.a. Tabel aplikasi

Migrasi repository terdiri atas 24 file dan 25 pemanggilan `Schema::create`.
Hitungan itu menghasilkan 18 tabel aplikasi termasuk `users`, dan 7 tabel
pendukung framework. Tabel metadata migrasi tidak dihitung karena bukan
pemanggilan `Schema::create` pada file migrasi proyek. Database yang benar-benar
diterapkan tidak diperiksa.

| Tabel | Fungsi/kolom utama | Relasi penting |
|---|---|---|
| `users` | Identitas login, email verifikasi, sandi, role/status, lockout, secret 2FA dan pembuat. | Profil, detail magang, lowongan, lamaran, OTP, log, user bawahan. |
| `profiles` | Nama, NIK terenkripsi/hash, telepon terenkripsi, lahir, alamat, pendidikan terakhir, path foto. | Satu profil per user. |
| `intern_details` | Universitas, jurusan, nomor mahasiswa, semester. | Satu detail per user. |
| `job_openings` | Pembuat, judul, tipe, uraian, syarat, tenggat, aktif, gambar, jumlah posisi. | Memiliki lamaran dan statistik harian. |
| `applications` | Pelamar, lowongan, status, reviewer, catatan dan waktu. | Dokumen, histori status, satu placement opsional. |
| `application_documents` | Jenis, path dan nama asli berkas. | Milik lamaran; jenis dokumen unik per lamaran. |
| `application_status_history` | Status lama/baru, pelaku, catatan dan waktu. | Milik lamaran. |
| `intern_placements` | Divisi, mentor, tanggal dan status magang. | Satu placement per aplikasi; memiliki dokumen terbit. |
| `document_templates` | Tipe, nama, konten template dan status aktif. | Dapat menjadi template dokumen terbit. |
| `issued_documents` | Placement, template, penerbit, tipe/nomor/status dan waktu. | Milik placement; dapat menunjuk penerbit/template. |
| `otp_codes` | User, tujuan, hash kode, percobaan, kadaluarsa dan waktu pakai. | Milik user. |
| `activity_logs` | User, kategori, aksi, entitas, IP, metadata JSONB dan waktu. | Pelaku user; entitas dicatat sebagai tipe/ID. |
| `dashboard_daily_stats` | Tanggal, lowongan/tipe, jumlah status dan rerata review. | Milik lowongan. |
| `etl_runs` | Mulai/selesai, jumlah baris, status dan pesan. | Tidak ada FK yang didefinisikan. |
| `carousel_slides` | Judul/subjudul, gambar, tautan, urutan dan status aktif. | Tidak ada FK. |
| `gallery_items` | Caption, gambar, tanggal dan urutan. | Tidak ada FK. |
| `site_contents` | Key/value konten dan user pengubah. | Pengubah dapat menunjuk user. |
| `calon_nasabahs` | Nama, telepon, tanggal registrasi, status dan pembuat. | Pembuat dapat menunjuk user. |

Tabel pendukung Laravel: `password_reset_tokens`, `sessions`, `cache`,
`cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

Bukti struktur: `database/migrations/0001_01_01_000000_create_users_table.php`,
`database/migrations/0001_01_01_000001_create_cache_table.php`,
`database/migrations/0001_01_01_000002_create_jobs_table.php`, serta migrasi
domain `2026_11_16_100001` hingga `2026_11_16_100016` dan
`2026_11_24_000001`.

### 8.b. Enum, status, relasi dan objek PostgreSQL

- Role user: `operator`, `admin`, `magang`, `karyawan`; migrasi berikutnya
  mengizinkan role `null` sebelum jalur dipilih. Status user: `active`,
  `suspended`.
- Tipe lowongan: `magang`, `kerja`. Status lamaran: `draft`, `submitted`,
  `in_review`, `interview`, `accepted`, `rejected`.
- Jenis dokumen lamaran yang diterima server: `cv`, `ktp`, `transkrip`,
  `surat_pengantar`; tujuan OTP meliputi `forgot_password`, `login_2fa`,
  `email_verify`.
- Status placement: `active`, `completed`, `cancelled`; dokumen terbit memiliki
  tipe seperti `loa`, `sertifikat`, `form_penerimaan` dan status
  `requested`, `issued`, `revoked`.
- Migrasi PostgreSQL mendefinisikan 3 fungsi (`fn_log_application_status`,
  `fn_log_role_change`, `fn_accept_application`), 2 trigger, 2 view
  (`v_application_funnel`, `v_job_applicant_counts`) dan 1 materialized view
  (`mv_monthly_applications`). Trigger adalah prosedur database yang berjalan
  otomatis ketika perubahan tertentu terjadi; trigger ini mencatat status lamaran dan perubahan
  role; fungsi penerimaan memvalidasi admin/operator aktif dan membuat
  placement untuk lowongan magang.
- Migrasi Row-Level Security (RLS), yaitu pembatasan akses baris di PostgreSQL,
  mencoba mengaktifkannya hanya jika driver
  PostgreSQL dan role koneksi punya `BYPASSRLS` atau superuser. Migrasi ini
  tidak membuat policy; hasil penerapan produksi tidak diverifikasi.

Bukti: migrasi `2026_11_16_100001` sampai `2026_11_16_100016`,
`2026_11_30_182850_extend_otp_codes_purpose_constraint_for_email_verification.php`,
`2026_12_03_033915_make_user_role_nullable.php`,
`app/Models/Application.php`, `app/Models/IssuedDocument.php`.

```mermaid
erDiagram
    USERS ||--o| PROFILES : profile
    USERS ||--o| INTERN_DETAILS : intern_detail
    USERS ||--o{ JOB_OPENINGS : creates
    USERS ||--o{ APPLICATIONS : applies
    USERS ||--o{ APPLICATIONS : reviews
    USERS ||--o{ OTP_CODES : receives
    USERS ||--o{ ACTIVITY_LOGS : acts
    USERS ||--o{ USERS : creates
    JOB_OPENINGS ||--o{ APPLICATIONS : receives
    JOB_OPENINGS ||--o{ DASHBOARD_DAILY_STATS : aggregates
    APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : has
    APPLICATIONS ||--o{ APPLICATION_STATUS_HISTORY : tracks
    APPLICATIONS ||--o| INTERN_PLACEMENTS : may_create
    INTERN_PLACEMENTS ||--o{ ISSUED_DOCUMENTS : has
    DOCUMENT_TEMPLATES ||--o{ ISSUED_DOCUMENTS : formats
    USERS ||--o{ ISSUED_DOCUMENTS : issues
```

ERD merangkum foreign key yang terdefinisi; relasi polimorfik log, carousel,
galeri dan ETL tidak seluruhnya digambarkan. Bukti: migrasi tabel dan relasi
`app/Models/`.

## 9. Keamanan dan privasi

| Aspek | Yang tampak diterapkan | Status dan bukti |
|---|---|---|
| Autentikasi/session | Pemeriksaan password dan status akun, session login/logout. | [JALAN] — `app/Http/Controllers/Auth/AuthenticatedSessionController.php` |
| Verifikasi email | Route terproteksi memakai middleware verifikasi email. | [JALAN] — `app/Http/Middleware/EnsureEmailIsVerified.php`, `routes/web.php` |
| OTP | Kode disimpan sebagai HMAC (hash berkunci untuk memverifikasi pesan), memiliki masa berlaku dan batas percobaan/pengiriman. | [JALAN] — `app/Services/OtpService.php`, `config/otp.php` |
| Password | Model user memakai cast hash untuk sandi. | [JALAN] — `app/Models/User.php` |
| NIK/telepon profil | Nilai profil dienkripsi; NIK juga memiliki HMAC untuk cek unik; tampilan profil menyamarkan nilai. | [JALAN] — `app/Models/Profile.php`, `app/Http/Controllers/Applicant/ProfileController.php` |
| Secret 2FA | Kolom secret memakai cast encrypted; alur login yang terlihat memakai email OTP. | [SEBAGIAN] — `app/Models/User.php`, `app/Http/Controllers/Auth/LoginOtpController.php` |
| Otorisasi | Middleware role/status akun; policy membatasi akses aplikasi/dokumen. | [JALAN] — `app/Http/Middleware/RoleMiddleware.php`, `app/Policies/ApplicationPolicy.php`, `app/Policies/IssuedDocumentPolicy.php` |
| CSRF (pemalsuan permintaan lintas situs) | Form Blade memakai `@csrf`; request browser membawa token bila perlu; route web memakai middleware Laravel. | [JALAN] — `resources/views/`, `bootstrap/app.php`, `public/js/career-wizard.js` |
| Escape output | Blade `{{ }}` melakukan escape pada output biasa; konten HTML yang disengaja harus ditinjau pada view terkait. | [JALAN dengan pengecualian yang perlu diperiksa] — `resources/views/` |
| Upload | Server memvalidasi tipe/ukuran dokumen, menyimpan file aplikasi di disk privat, dan mengotorisasi unduhan. Gambar lowongan memakai disk publik. | [JALAN] — `Applicant/ApplicationController.php`, `Admin/JobOpeningController.php`, `config/filesystems.php` |
| Reveal data sensitif | Aksi reveal NIK pada panel admin dicatat; nilai default disamarkan pada form profil. | [JALAN] — `Admin/ApplicationController.php`, `resources/views/admin/applications/show.blade.php` |
| Audit | Aktivitas tertentu dicatat di activity log; operator dapat melihat/ekspor log. | [JALAN] — `app/Models/ActivityLog.php`, `app/Http/Controllers/Operator/AuditTrailController.php` |
| Header keamanan | Middleware menambahkan beberapa header keamanan. CSP/HSTS tidak terkonfirmasi pada middleware yang diperiksa. | [SEBAGIAN] — `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php` |
| Persetujuan data | Checkbox UI pendaftaran/wizard tidak terbukti dipaksa dan dicatat server. | [BELUM ADA] untuk bukti persetujuan server — `resources/views/auth/register.blade.php`, `public/js/career-wizard.js`, `app/Http/Controllers/Auth/RegisteredUserController.php` |
| Telepon calon nasabah | Kolom `calon_nasabahs.telepon` bertipe biasa dan tidak memakai cast enkripsi profil. | [BELUM ADA] pada field itu — `app/Models/CalonNasabah.php`, `database/migrations/2026_11_24_000001_create_calon_nasabahs_table.php` |
| RLS | Migrasi bersyarat tersedia tetapi tidak membuat policy; status production tidak diketahui. | [SEBAGIAN]/[DATA KURANG] — `database/migrations/2026_11_16_100016_enable_rls_on_public_tables.php` |
| Mock browser | Data mock berada di localStorage, bukan mekanisme otorisasi atau penyimpanan server. | [SIMULASI] — `career-mock.js`, `career-auth-bridge.js` |

Kebijakan privasi resmi, retensi/penghapusan data, kondisi deployment keamanan,
dan konfigurasi RLS produksi: **[DATA KURANG]**.

## 10. Antarmuka dan pengalaman pengguna

- **Warna/font:** entry CSS mendefinisikan oranye EWF `#fa520f`, oranye-hover
  `#e04505`, amber `#ff8b00`, warna gelap/slate/gray serta warna permukaan;
  font token mencakup Instrument Sans, Plus Jakarta Sans dan JetBrains Mono.
  Layout memakai beberapa font/ikon tambahan. Bukti: `resources/css/app.css`,
  `resources/views/layouts/`.
- **Radius/bayangan:** utility Tailwind seperti `rounded-xl`, `rounded-2xl`,
  `shadow-sm`, `shadow-lg` dipakai di view; token radius/shadow khusus tidak
  teridentifikasi di entry CSS. Bukti: `resources/css/app.css`,
  `resources/views/`.
- **Komponen:** navbar/dropdown, kartu lowongan, form auth/OTP, wizard, modal,
  toast, tabel dan panel admin/operator. Bukti: `resources/views/layouts/`,
  `public/js/career-ui.js`, `public/js/career-catalog.js`.
- **Responsivitas:** kelas breakpoint Tailwind `sm`, `md`, `lg`, `xl` dan
  navigasi/layar responsif ditemukan pada layout. Bukti:
  `resources/views/layouts/`, `resources/views/karir/`.
- **Aksesibilitas:** kode memakai label, beberapa atribut ARIA, teks alternatif,
  dialog, dan pengelolaan keyboard/fokus. Hasil audit WCAG atau test aksesibilitas
  otomatis tidak ditemukan. Bukti: `public/js/career-ui.js`,
  `public/js/career-applications.js`, `resources/views/layouts/public.blade.php`.
- **Interaksi:** katalog dapat diperbarui via `fetch` dan fragmen HTML; modal,
  wizard dan sebagian besar status karir berjalan di browser. Tidak ada
  navigasi SPA menyeluruh. Bukti: `public/js/career-catalog.js`,
  `public/js/career-wizard.js`, `public/js/career-applications.js`.

Status aksesibilitas keseluruhan: **[SEBAGIAN]**; terdapat pola pendukung, tetapi
tidak ada hasil pengujian formal di repository.

## 11. Konfigurasi dan cara menjalankan

### Persyaratan yang didukung source

- PHP `^8.3` dari manifest, Composer, Node/npm untuk build frontend. Framework
  meminta ekstensi PHP `ctype`, `filter`, `hash`, `mbstring`, `openssl`,
  `session`, dan `tokenizer`.
- PostgreSQL diperlukan untuk migrasi yang menggunakan PL/pgSQL dan sintaks
  PostgreSQL. Versi server dan layanan produksi tidak dinyatakan.
- Versi Node lokal yang terukur adalah v24.16.0 dan npm 12.2.1; versi minimum
  Node tidak ditetapkan dalam `package.json`.

Bukti: `composer.json`, `package.json`,
`database/migrations/2026_11_16_100015_create_postgres_objects.php`.

### Nama variabel lingkungan

Nama saja; nilai `.env` tidak ditampilkan dan file `.env` tidak menjadi sumber
audit. Variabel yang dibaca konfigurasi meliputi:

- Aplikasi: `APP_ENV`, `APP_KEY`, `APP_URL`.
- Database: `DB_CONNECTION`, `DB_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
  `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`.
- Email: `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
  `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
- OTP login: `OTP_LOGIN_ENABLED`, `OTP_LOGIN_ROLES`.
- Session/cache/antrian: `SESSION_DRIVER`, `SESSION_ENCRYPT`, `SESSION_LIFETIME`,
  `CACHE_STORE`, `QUEUE_CONNECTION`.
- File storage: `FILESYSTEM_DISK`; konfigurasi S3 membaca
  `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`,
  `AWS_BUCKET`, `AWS_URL`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`.

Bukti nama konfigurasi: `config/app.php`, `config/database.php`,
`config/mail.php`, `config/otp.php`, `config/session.php`, `config/cache.php`,
`config/queue.php`, `config/filesystems.php`, `.env.example`. Daftar ini
menyebut nama saja, bukan nilai.

### Langkah lokal

Perintah berikut adalah petunjuk untuk lingkungan lokal. Migrasi tidak
dijalankan dalam audit ini.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
# Atur nama variabel yang diperlukan pada .env lokal tanpa membagikan nilainya.
php artisan migrate
npm install
npm run dev
```

Script `npm run dev` menjalankan server Laravel dan Vite secara bersamaan;
`npm run build` membangun aset. Composer juga mendefinisikan script setup.
Bukti: `composer.json`, `package.json`, `vite.config.js`,
`config/filesystems.php`.

## 12. Pengujian

Inventaris baca-saja menemukan **28 file PHP di bawah `tests/`** dan
**106 metode bernama `test_`**. Tidak ada test yang dijalankan untuk tugas ini.
PHPUnit ditetapkan `^12.5.12` di `composer.json`; versi lokal terpasang 12.5.39.

Cakupan yang terlihat dari nama dan isi test:

- Profil/lamaran: validasi, enkripsi, duplikasi NIK, kecocokan jalur, deadline,
  dokumen, upload privat, submit, dan otorisasi. (`tests/Feature/ApplicantApplicationFlowTest.php`,
  `tests/Feature/Applicant/CareerTrackTest.php`)
- Auth: pendaftaran, verifikasi email, login/lockout, OTP dan reset sandi.
  (`tests/Feature/Auth/`)
- Admin: akses, status lamaran, penerimaan/penolakan, penempatan, reveal NIK dan
  lowongan. (`tests/Feature/Admin/AdminPanelTest.php`)
- Operator: portal, akun, dashboard dan audit. (`tests/Feature/Operator/`)
- Model: profil, user, lowongan, lamaran dan fitur PostgreSQL.
  (`tests/Feature/Models/`)
- Mail: konfigurasi dan command pemeriksaan mail tercakup test; keberhasilan
  delivery produksi tidak dibuktikan oleh inventaris. (`tests/Feature/MailConfigurationTest.php`,
  `tests/Feature/MailCheckCommandTest.php`)

Test repository tidak dengan sendirinya membuktikan semua interaksi JavaScript
mock, alur LoA, maupun integrasi penuh setiap layar publik ke database. Prosedur
QA produk lain: **[DATA KURANG]**. Bukti: `tests/`, `phpunit.xml`,
`composer.json`, `README.md`.

## 13. Keterbatasan dan hal yang belum selesai

1. Wizard, profil publik, tombol Lamar, badge status/riwayat, ubah sandi dan
   dokumen demo masih menggunakan localStorage; backend applicant berada di
   halaman/route tersendiri. Bukti: `public/js/career-mock.js`,
   `career-wizard.js`, `career-applications.js`, `career-profile.js`,
   `career-password.js`, `app/Http/Controllers/Applicant/`.
2. Isian wizard lebih luas daripada field profil server. Berkas wizard hanya
   menyimpan metadata nama/ukuran, sedangkan backend menerima dokumen pada
   draft lamaran dengan daftar jenis berbeda. Bukti: `career-wizard.js`,
   `Applicant/ProfileController.php`, `Applicant/ApplicationController.php`.
3. Persetujuan yang ditampilkan di UI tidak terbukti disimpan/dipaksa di server.
   Bukti: `resources/views/auth/register.blade.php`, `career-wizard.js`,
   `app/Http/Controllers/Auth/RegisteredUserController.php`.
4. Panel admin tertentu masih memiliki fallback/preview; asal data fallback
   bukan data operasional yang dapat dipastikan dari source. Bukti:
   `app/Http/Controllers/Admin/DashboardController.php`,
   `app/Http/Controllers/Admin/ApplicantManagementController.php`,
   `app/Http/Controllers/Admin/CalonNasabahController.php`,
   `resources/views/admin/`.
5. Controller sertifikat sekarang membuat record, menerbitkan status/nomor,
   mencatat aktivitas, mengekspor CSV dan menampilkan template cetak admin.
   Namun tidak ditemukan file PDF server atau endpoint unduh bagi pelamar;
   UI dokumen pelamar tetap demo. Bukti:
   `Admin/CertificateController.php`, `resources/views/admin/sertifikat-print.blade.php`,
   `routes/web.php`, `public/js/career-profile.js`.
6. Route penghapusan lowongan tersedia, tetapi controller selalu menolak dan
   menyarankan nonaktifkan. Bukti: `Admin/JobOpeningController.php`,
   `routes/web.php`.
7. Katalog/detail publik menyaring `is_active` tanpa selalu mengecualikan
   tenggat lewat; alur backend pelamar memeriksa lowongan terbuka. Bukti:
   `app/Http/Controllers/KarirController.php`, `app/Models/JobOpening.php`,
   `Applicant/JobOpeningController.php`.
8. Tabel konten situs tersedia, tetapi halaman publik yang diperiksa tidak
   terbukti membaca konten tersebut dan UI admin aktif untuk mengelolanya tidak
   ditemukan. Bukti: migrasi `2026_11_16_100014_create_site_content_tables.php`,
   `routes/web.php`, `app/Http/Controllers/Admin/`.
9. `calon_nasabahs.telepon` tidak memakai enkripsi profil. Bukti:
   `app/Models/CalonNasabah.php`, migrasi calon nasabah, `app/Models/Profile.php`.
10. Storage upload yang dipakai controller adalah disk lokal; storage,
    backup, dan kebijakan penghapusan di deployment produksi tidak dapat
    dipastikan. Bukti: `config/filesystems.php`,
    `app/Http/Controllers/Applicant/ApplicationController.php`.
11. Migrasi RLS bersyarat tidak membuat policy; status RLS dan role database
    produksi tidak diverifikasi. Bukti:
    `database/migrations/2026_11_16_100016_enable_rls_on_public_tables.php`.
12. Beberapa view/controller operator lama merujuk route `operator.admins.*`,
    sedangkan grup route aktif menggunakan `operator.users.*`; alur lama itu
    tidak termasuk route aktif yang terdaftar. Bukti:
    `app/Http/Controllers/Operator/AdminController.php`,
    `resources/views/operator/admins/`, `routes/web.php`.

## 14. Daftar [DATA KURANG] dan pertanyaan

| No. | Belum dapat dipastikan dari source | Pertanyaan |
|---:|---|---|
| 1 | Nama resmi produk selain branding EWF Praxis Surabaya. | Apakah ada nama produk resmi? |
| 2 | Tujuan bisnis dan masalah organisasi yang hendak diselesaikan. | Apa rumusan tujuan resmi yang boleh dicantumkan? |
| 3 | Database/hosting produksi, versi PostgreSQL, dan migrasi yang sudah diterapkan. | Apakah produksi benar menggunakan PostgreSQL/Supabase dan skema mana yang aktif? |
| 4 | Role koneksi aktual, status RLS dan policy produksi. | Bagaimana konfigurasi RLS/policy produksi? |
| 5 | Role yang diwajibkan OTP login dan keberhasilan mail delivery produksi. | Apakah OTP login diwajibkan untuk role tertentu? |
| 6 | Teks kebijakan privasi, persetujuan resmi, masa retensi dan penghapusan data. | Apa kebijakan privasi/retensi resmi? |
| 7 | Asal data fallback/preview panel admin. | Apakah semua data preview sintetis dan boleh dipertahankan? |
| 8 | Disk file produksi, backup, retensi dan prosedur penghapusan. | Penyimpanan dan masa retensi berkas produksi apa yang digunakan? |
| 9 | Versi Node yang didukung dan hasil QA/aksesibilitas manual. | Adakah batas versi Node atau laporan QA yang perlu dicatat? |
| 10 | Apakah dokumen yang dicetak admin sudah dianggap sertifikat resmi dan bagaimana distribusinya kepada peserta. | Apakah ada proses distribusi/unduh resmi di luar route aplikasi? |

## 15. Lampiran

### 15.a. Semua route aplikasi

Daftar berikut berasal dari `php artisan route:list --except-vendor` (89 route).
`GET|HEAD` menunjukkan route menerima GET dan HEAD. URL ditulis dengan garis
miring awal untuk keterbacaan.

| # | Nama route | Metode | URL | Controller |
|---:|---|---|---|---|
| 1 | `beranda` | GET/HEAD | `/` | Closure `routes/web.php` |
| 2 | `admin.application.index` | GET/HEAD | `/admin/application` | Closure `routes/web.php` |
| 3 | `admin.applications.index` | GET/HEAD | `/admin/applications` | `Admin\ApplicationController@index` |
| 4 | `admin.applications.show` | GET/HEAD | `/admin/applications/{application}` | `Admin\ApplicationController@show` |
| 5 | `admin.applications.reject` | POST | `/admin/applications/{application}/reject` | `Admin\ApplicationController@reject` |
| 6 | `admin.applications.reveal-nik` | POST | `/admin/applications/{application}/reveal-nik` | `Admin\ApplicationController@revealNik` |
| 7 | `admin.applications.status` | POST | `/admin/applications/{application}/status` | `Admin\ApplicationController@transition` |
| 8 | `admin.applications.transition` | POST | `/admin/applications/{application}/transition` | `Admin\ApplicationController@transition` |
| 9 | `admin.applications.whatsapp` | GET/HEAD | `/admin/applications/{application}/whatsapp` | `Admin\ApplicationController@whatsapp` |
| 10 | `admin.calon-nasabah.index` | GET/HEAD | `/admin/calon-nasabah` | `Admin\CalonNasabahController@index` |
| 11 | `admin.calon-nasabah.store` | POST | `/admin/calon-nasabah` | `Admin\CalonNasabahController@store` |
| 12 | `admin.dashboard` | GET/HEAD | `/admin/dashboard` | `Admin\DashboardController@index` |
| 13 | `admin.employees.index` | GET/HEAD | `/admin/employees` | `Admin\EmployeeController@index` |
| 14 | `admin.interns.index` | GET/HEAD | `/admin/interns` | `Admin\InternController@index` |
| 15 | `admin.interns.placements.update` | PUT | `/admin/interns/placements/{placement}` | `Admin\InternController@update` |
| 16 | `admin.interns.placements.edit` | GET/HEAD | `/admin/interns/placements/{placement}/edit` | `Admin\InternController@edit` |
| 17 | `admin.jobs.index` | GET/HEAD | `/admin/jobs` | `Admin\JobOpeningController@index` |
| 18 | `admin.jobs.store` | POST | `/admin/jobs` | `Admin\JobOpeningController@store` |
| 19 | `admin.jobs.create` | GET/HEAD | `/admin/jobs/create` | `Admin\JobOpeningController@create` |
| 20 | `admin.jobs.update` | PUT/PATCH | `/admin/jobs/{jobOpening}` | `Admin\JobOpeningController@update` |
| 21 | `admin.jobs.destroy` | DELETE | `/admin/jobs/{jobOpening}` | `Admin\JobOpeningController@destroy` |
| 22 | `admin.jobs.edit` | GET/HEAD | `/admin/jobs/{jobOpening}/edit` | `Admin\JobOpeningController@edit` |
| 23 | `admin.jobs.toggle` | PATCH | `/admin/jobs/{jobOpening}/toggle` | `Admin\JobOpeningController@toggle` |
| 24 | `admin.employees.karyawan` | GET/HEAD | `/admin/karyawan` | `Admin\EmployeeController@index` |
| 25 | `admin.interns.magang` | GET/HEAD | `/admin/magang` | `Admin\InternController@index` |
| 26 | `admin.interns.update` | PUT | `/admin/magang/{placement}` | `Admin\InternController@update` |
| 27 | `admin.interns.edit` | GET/HEAD | `/admin/magang/{placement}/edit` | `Admin\InternController@edit` |
| 28 | `admin.pendaftar.index` | GET/HEAD | `/admin/pendaftar` | `Admin\ApplicantManagementController@index` |
| 29 | `admin.pendaftar.update-status` | PATCH | `/admin/pendaftar/{application}/status` | `Admin\ApplicantManagementController@updateStatus` |
| 30 | `admin.pengaturan.index` | GET/HEAD | `/admin/pengaturan` | `Admin\SettingController@index` |
| 31 | `admin.pengaturan.password` | PUT | `/admin/pengaturan/password` | `Admin\SettingController@updatePassword` |
| 32 | `admin.pengaturan.profile` | PUT | `/admin/pengaturan/profil` | `Admin\SettingController@updateProfile` |
| 33 | `admin.sertifikat.index` | GET/HEAD | `/admin/sertifikat` | `Admin\CertificateController@index` |
| 34 | `admin.sertifikat.store` | POST | `/admin/sertifikat` | `Admin\CertificateController@store` |
| 35 | `admin.sertifikat.export` | GET/HEAD | `/admin/sertifikat/export` | `Admin\CertificateController@export` |
| 36 | `admin.sertifikat.issue-all` | POST | `/admin/sertifikat/terbitkan-semua` | `Admin\CertificateController@issueAll` |
| 37 | `admin.sertifikat.print` | GET/HEAD | `/admin/sertifikat/{issuedDocument}/cetak` | `Admin\CertificateController@print` |
| 38 | `admin.sertifikat.issue` | POST | `/admin/sertifikat/{issuedDocument}/terbitkan` | `Admin\CertificateController@issue` |
| 39 | `dashboard` | GET/HEAD | `/dashboard` | Closure `routes/web.php` |
| 40 | `application-documents.download` | GET/HEAD | `/dokumen-lamaran/{document}` | `Applicant\ApplicationController@download` |
| 41 | `karir.lowongan.aktif` | GET/HEAD | `/karir/lowongan-aktif` | `KarirController@activeJobIds` |
| 42 | `karyawan.dashboard` | GET/HEAD | `/karyawan/dashboard` | Closure `routes/web.php` |
| 43 | `login` | GET/HEAD | `/login` | `AuthController@login` |
| 44 | `login.store` | POST | `/login` | `Auth\AuthenticatedSessionController@store` |
| 45 | `login.otp.form` | GET/HEAD | `/login/verify-otp` | `Auth\LoginOtpController@show` |
| 46 | `login.otp.verify` | POST | `/login/verify-otp` | `Auth\LoginOtpController@verify` |
| 47 | `login.otp.resend` | POST | `/login/verify-otp/resend` | `Auth\LoginOtpController@resend` |
| 48 | `logout` | POST | `/logout` | `Auth\AuthenticatedSessionController@destroy` |
| 49 | `lowongan.detail` | GET/HEAD | `/lowongan/{id}` | `KarirController@show` |
| 50 | `lupa-password` | GET/HEAD | `/lupa-password` | `AuthController@forgotPassword` |
| 51 | `password.otp.send` | POST | `/lupa-password` | `Auth\PasswordOtpController@send` |
| 52 | `magang.dashboard` | GET/HEAD | `/magang/dashboard` | Closure `routes/web.php` |
| 53 | `operator.audit.index` | GET/HEAD | `/operator/audit` | `Operator\AuditTrailController@index` |
| 54 | `operator.audit.export` | GET/HEAD | `/operator/audit/export` | `Operator\AuditTrailController@export` |
| 55 | `operator.dashboard` | GET/HEAD | `/operator/dashboard` | `Operator\DashboardController@index` |
| 56 | `operator.users.index` | GET/HEAD | `/operator/users` | `Operator\UserController@index` |
| 57 | `operator.users.admins.store` | POST | `/operator/users/admins` | `Operator\UserController@storeAdmin` |
| 58 | `operator.users.update` | PUT | `/operator/users/{user}` | `Operator\UserController@update` |
| 59 | `operator.users.activate` | PATCH | `/operator/users/{user}/activate` | `Operator\UserController@activate` |
| 60 | `operator.users.edit` | GET/HEAD | `/operator/users/{user}/edit` | `Operator\UserController@edit` |
| 61 | `operator.users.reset-password` | POST | `/operator/users/{user}/reset-password` | `Operator\UserController@resetPassword` |
| 62 | `operator.users.suspend` | PATCH | `/operator/users/{user}/suspend` | `Operator\UserController@suspend` |
| 63 | `applicant.track.update` | POST | `/pelamar/jalur` | `Applicant\ProfileController@updateTrack` |
| 64 | `applicant.applications.index` | GET/HEAD | `/pelamar/lamaran` | `Applicant\ApplicationController@index` |
| 65 | `applicant.applications.show` | GET/HEAD | `/pelamar/lamaran/{application}` | `Applicant\ApplicationController@show` |
| 66 | `applicant.applications.documents.store` | POST | `/pelamar/lamaran/{application}/dokumen` | `Applicant\ApplicationController@storeDocument` |
| 67 | `applicant.applications.submit` | POST | `/pelamar/lamaran/{application}/kirim` | `Applicant\ApplicationController@submit` |
| 68 | `applicant.jobs.index` | GET/HEAD | `/pelamar/lowongan` | `Applicant\JobOpeningController@index` |
| 69 | `applicant.jobs.apply` | POST | `/pelamar/lowongan/{jobOpening}/lamar` | `Applicant\JobOpeningController@apply` |
| 70 | `applicant.profile.edit` | GET/HEAD | `/pelamar/profil` | `Applicant\ProfileController@edit` |
| 71 | `applicant.profile.update` | PUT | `/pelamar/profil` | `Applicant\ProfileController@update` |
| 72 | `karir` | GET/HEAD | `/peluang-karir` | `KarirController@index` |
| 73 | `pendaftaran.berhasil` | GET/HEAD | `/pendaftaran-berhasil` | `AuthController@done` |
| 74 | `jalur` | GET/HEAD | `/pilih-jalur` | Closure `routes/karir.php` |
| 75 | `profil` | GET/HEAD | `/profil` | Closure `routes/karir.php` |
| 76 | `profil.lengkapi` | GET/HEAD | `/profil/lengkapi` | Closure `routes/karir.php` |
| 77 | `register` | GET/HEAD | `/register` | `AuthController@register` |
| 78 | `register.store` | POST | `/register` | `Auth\RegisteredUserController@store` |
| 79 | `reset-password` | GET/HEAD | `/reset-password` | `Auth\PasswordOtpController@showReset` |
| 80 | `password.update` | POST | `/reset-password` | `Auth\PasswordOtpController@reset` |
| 81 | `lamaran.riwayat` | GET/HEAD | `/riwayat-lamaran` | `KarirController@history` |
| 82 | `tentang` | GET/HEAD | `/tentang` | Closure `routes/web.php` |
| 83 | `sandi` | GET/HEAD | `/ubah-sandi` | Closure `routes/karir.php` |
| 84 | `verifikasi` | GET/HEAD | `/verifikasi` | `Auth\EmailVerificationController@show` |
| 85 | `email.verification.verify` | POST | `/verifikasi` | `Auth\EmailVerificationController@verify` |
| 86 | `email.verification.resend` | POST | `/verifikasi/kirim-ulang` | `Auth\EmailVerificationController@resend` |
| 87 | `password.otp.form` | GET/HEAD | `/verify-password-otp` | `Auth\PasswordOtpController@showVerify` |
| 88 | `password.otp.verify` | POST | `/verify-password-otp` | `Auth\PasswordOtpController@verify` |
| 89 | `password.otp.resend` | POST | `/verify-password-otp/resend` | `Auth\PasswordOtpController@resend` |

### 15.b. Daftar tabel

| Kelompok | Tabel |
|---|---|
| Aplikasi (18, termasuk `users`) | `users`, `profiles`, `intern_details`, `job_openings`, `applications`, `application_documents`, `application_status_history`, `intern_placements`, `document_templates`, `issued_documents`, `otp_codes`, `activity_logs`, `dashboard_daily_stats`, `etl_runs`, `carousel_slides`, `gallery_items`, `site_contents`, `calon_nasabahs` |
| Pendukung Laravel (7) | `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` |

### 15.c. File penting

| File/folder | Fungsi |
|---|---|
| `routes/web.php` | Route utama dan middleware. |
| `routes/karir.php` | Route layar karir publik. |
| `app/Http/Controllers/KarirController.php` | Katalog/detail, fragmen, ID lowongan aktif dan halaman riwayat publik. |
| `app/Http/Controllers/Applicant/` | Profil, lowongan, aplikasi, upload dan submit backend. |
| `app/Http/Controllers/Auth/` | Akun, verifikasi, OTP dan reset sandi. |
| `app/Http/Controllers/Admin/` | Operasi panel admin. |
| `app/Http/Controllers/Operator/` | Portal operator dan audit. |
| `app/Http/Requests/` | Validasi/otorisasi request. |
| `app/Models/` | Model dan relasi Eloquent. |
| `app/Services/OtpService.php` | Penerbitan/verifikasi OTP dan batas pengiriman. |
| `app/Services/OtpDeliveryService.php` | Mengirim OTP melalui mail. |
| `app/Support/KarirJobPresenter.php` | Menyiapkan data katalog/detail lowongan. |
| `app/Policies/` | Otorisasi aplikasi/dokumen. |
| `app/Http/Middleware/` | Pemeriksaan role, verifikasi dan header keamanan. |
| `database/migrations/` | Skema, constraint, fungsi, trigger, view dan RLS bersyarat. |
| `resources/views/` | Halaman dan layout Blade. |
| `public/js/career-mock.js` | Penyimpanan mock karir di localStorage. |
| `public/js/career-wizard.js` | Pilih jalur dan wizard profil sisi browser. |
| `public/js/career-applications.js` | Aksi lamaran dan riwayat publik berbasis mock. |
| `public/js/career-profile.js` | Menu profil karir sisi browser. |
| `public/js/career-password.js` | UI ubah sandi simulasi. |
| `public/js/career-catalog.js` | Pencarian/filter/paginasi katalog async. |
| `public/js/career-auth-bridge.js` | Jembatan identitas login server dan sesi mock. |
| `public/js/career-ui.js` | Modal, toast, navbar dan panel demo. |
| `resources/css/app.css` | Entry CSS dan token warna/font. |
| `composer.json`, `package.json`, `vite.config.js` | Manifest dependency dan build. |
| `tests/` | Inventaris test PHPUnit; tidak dijalankan untuk dokumen ini. |