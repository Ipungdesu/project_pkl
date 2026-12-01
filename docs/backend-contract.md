# Backend Contract

## Autentikasi dan OTP

Semua form yang mengubah state menggunakan `POST` dan CSRF Laravel. Kode OTP dikirim melalui email dan tidak pernah menjadi bagian dari activity log.

| Alur | Method dan route | Field request | View |
| --- | --- | --- | --- |
| Registrasi | `POST /register` (`register.store`) | `name`, `email`, `role` (`magang` atau `karyawan`), `password`, `password_confirmation` | `auth.register`; setelah berhasil menuju `auth.otp` melalui route `verifikasi` |
| Verifikasi email | `GET /verifikasi`, `POST /verifikasi` (`email.verification.verify`), `POST /verifikasi/kirim-ulang` (`email.verification.resend`) | `code` (6 digit) | `auth.otp` |
| Login | `GET /login`, `POST /login` (`login.store`) | `email`, `password`, opsional `remember` | `auth.login` |
| OTP login | `GET /login/verify-otp` (`login.otp.form`), `POST /login/verify-otp` (`login.otp.verify`), `POST /login/verify-otp/resend` (`login.otp.resend`) | `code` (6 digit) | `auth.otp` |
| Meminta OTP reset password | `POST /lupa-password` (`password.otp.send`) | `email` | `auth.forgot` |
| Verifikasi OTP reset | `GET /verify-password-otp` (`password.otp.form`), `POST /verify-password-otp` (`password.otp.verify`), `POST /verify-password-otp/resend` (`password.otp.resend`) | `code` (6 digit) | `auth.otp` |
| Reset password | `GET /reset-password`, `POST /reset-password` (`password.update`) | `password`, `password_confirmation`, `reset_token` dari sesi/view | `auth.password-reset` |

### Perilaku

- Registrasi mengunci role di server ke `magang` atau `karyawan` dan mengarahkan pengguna ke verifikasi email. Pengguna belum login sampai OTP benar.
- OTP login bersifat opsional dan default nonaktif (`OTP_LOGIN_ENABLED=false`, `OTP_LOGIN_ROLES` kosong), sehingga semua role login langsung setelah kredensial valid.
- Jika diaktifkan dengan `OTP_LOGIN_ENABLED=true` dan role yang diisi pada `OTP_LOGIN_ROLES`, login untuk role tersebut tetap sebagai sesi tantangan, bukan sesi autentikasi, sampai kode valid. Sesi tantangan berakhir dalam 10 menit.
- Pengguna lama yang belum memiliki `email_verified_at` tidak diubah massal; login berikutnya mengarahkan mereka ke verifikasi email.
- Form verifikasi OTP bersama menggunakan field `code`. Kode berumur 10 menit, berlaku sekali, dan maksimal 5 percobaan.
- Permintaan ulang dibatasi 60 detik dan maksimal 5 kali per jam per user/purpose. Endpoint publik dibatasi per IP.
- Reset password tidak mengungkap apakah email terdaftar; setelah OTP benar, token reset hanya berlaku dalam sesi selama 10 menit.

Rincian ancaman, mitigasi, limit, serta keterbatasan tersedia di [otp-security-design.md](./otp-security-design.md).
