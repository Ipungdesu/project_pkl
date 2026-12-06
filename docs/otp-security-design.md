# Desain Keamanan OTP

## Alur

```mermaid
flowchart TD
    A[Registrasi] --> B[User dibuat belum terverifikasi]
    B --> C[OTP email_verify dikirim]
    C --> D{OTP valid?}
    D -- Ya --> E[email_verified_at diisi dan sesi login dibuat]
    D -- Tidak --> C

    F[Login email dan password] --> G{Kredensial valid dan akun aktif?}
    G -- Tidak --> H[Login ditolak dan kegagalan dicatat]
    G -- Ya --> I{Email sudah terverifikasi?}
    I -- Tidak --> C
    I -- Ya --> J{Role perlu OTP?}
    J -- Tidak --> K[Login selesai]
    J -- Ya --> L[Login tertunda di sesi dan OTP login_2fa dikirim]
    L --> M{OTP valid?}
    M -- Ya --> K
    M -- Tidak --> N[Percobaan login gagal dihitung]

    O[Lupa password] --> P[Respons generik dan OTP forgot_password bila akun aktif]
    P --> Q{OTP valid?}
    Q -- Ya --> R[Token reset sekali pakai di sesi]
    R --> S[Password diubah dan semua OTP user dibatalkan]
    Q -- Tidak --> P
```

## Parameter dan implementasi

- Kode OTP berupa 6 digit yang dibuat dengan `random_int`.
- Kode berlaku 10 menit, sekali pakai, dan dibatalkan setelah 5 percobaan salah.
- Penyimpanan memakai HMAC-SHA256 atas gabungan kode, ID user, dan purpose dengan `APP_KEY`; verifikasi menggunakan perbandingan waktu-konstan.
- Penerbitan kode baru membatalkan kode aktif sebelumnya. Batas penerbitan per user dan purpose adalah satu kode per 60 detik dan maksimal 5 permintaan per jam.
- Endpoint publik dibatasi 10 permintaan per menit per IP. Permintaan OTP lupa password memiliki tambahan batas 3 permintaan per 15 menit per email dan IP.
- OTP dikirim melalui email sinkron. Kode hanya berada di email/pesan runtime; kode tidak disimpan dalam log maupun `activity_logs`.
- OTP salah saat login menaikkan penghitung kegagalan login. Lima kegagalan mengunci akun selama 15 menit mengikuti lockout login yang ada.
- Login OTP bersifat opsional dan nonaktif secara default (`OTP_LOGIN_ENABLED=false`, `OTP_LOGIN_ROLES` kosong). Untuk mengaktifkannya, set `OTP_LOGIN_ENABLED=true` dan isi `OTP_LOGIN_ROLES`, misalnya `operator,admin`.
- Login tertunda disimpan di sesi maksimal 10 menit. Pengguna belum terautentikasi sebelum OTP benar.
- User lama dengan `email_verified_at` kosong tidak di-backfill. Saat mencoba masuk, mereka harus menyelesaikan verifikasi email.

## Ancaman yang dimitigasi

- **Brute force:** kode 6 digit, limit percobaan, lockout, cooldown, batas permintaan per user, dan rate limit IP.
- **Replay:** setiap kode hanya dapat digunakan sekali dan OTP baru menginvalidasi OTP sebelumnya.
- **Kebocoran kode melalui penyimpanan aplikasi:** hanya HMAC yang tersimpan; activity log dan log teknis tidak memasukkan kode.
- **User enumeration saat reset password:** respons lupa password generik sama untuk email yang ada maupun tidak ada, dan pengiriman email dijalankan setelah respons.
- **Session fixation:** sesi diregenerasi setelah OTP valid dan setelah sesi tantangan dimulai.
- **Akses akun belum terverifikasi:** middleware membatasi akses halaman terlindungi sampai verifikasi email selesai.

## Batasan dan operasi

- Keamanan pengiriman bergantung pada keamanan mailbox pengguna dan transport email; OTP email bukan perlindungan terhadap mailbox yang sudah diambil alih.
- Batas IP dapat menggabungkan pengguna di jaringan bersama dan tidak menggantikan perlindungan denial-of-service pada infrastruktur.
- Kesamaan waktu respons reset password tidak dapat dijamin absolut karena perbedaan query, beban, dan jaringan; pesan dan redirect tetap generik.
- Logout seluruh sesi setelah reset password bergantung pada konfigurasi session store aplikasi; sesi database/shared store dapat dikelola terpusat, sedangkan sesi client-side atau store lokal tidak dapat dicabut lintas perangkat secara andal tanpa mekanisme tambahan.
- Jika layanan email bermasalah saat fitur ini diaktifkan, set `OTP_LOGIN_ENABLED=false` melalui konfigurasi deployment. Login OTP tetap dapat diaktifkan kembali setelah email pulih.

## Setup email (Brevo)

1. Daftarkan sender dan pastikan statusnya sudah terverifikasi di Brevo.
2. Buka **Settings > SMTP & API > SMTP** untuk mengambil login SMTP, lalu buat SMTP key. Gunakan login SMTP sebagai `MAIL_USERNAME` dan SMTP key sebagai `MAIL_PASSWORD` (bukan API key).
3. Isi `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS` di `.env`. Gunakan host `smtp-relay.brevo.com` dan port `587`; `MAIL_FROM_ADDRESS` harus sama dengan sender yang diverifikasi. Jangan menaruh kredensial dalam dokumentasi atau commit `.env`.
4. Jalankan `php artisan config:clear`, lalu uji dengan `php artisan mail:check alamat-penerima`. Periksa hasil pengiriman di **Transactional > Logs** pada Brevo.

Troubleshooting:

- **535:** pastikan login SMTP dan SMTP key benar; jangan gunakan API key.
- **Timeout:** koneksi keluar pada port 587 mungkin diblokir jaringan atau hosting.
- **Email masuk spam:** hindari sender dari alamat Gmail/Yahoo gratis; gunakan sender domain yang sudah diverifikasi.

Jangan commit `.env`. Bagikan kredensial kepada rekan hanya melalui jalur privat yang disetujui, bukan repository, issue, atau chat publik.
