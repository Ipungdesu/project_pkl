# Penyimpanan File Bersama (Supabase Storage via S3-Compatible)

Aplikasi ini memisahkan penyimpanan file menjadi dua disk logis yang dikelola melalui `App\Support\FileStorage`:

- **Disk publik** (`APP_PUBLIC_DISK`, default `public`): gambar lowongan, gambar latar & tanda tangan template sertifikat, carousel, galeri kegiatan, dan foto profil.
- **Disk privat** (`APP_PRIVATE_DISK`, default `local`): berkas pelamar (CV, KTP, proposal magang, surat pengantar) dan dokumen terbit. Berkas privat **tidak** memiliki URL publik dan hanya disajikan melalui route aplikasi yang memeriksa policy.

Secara default (jika `APP_PUBLIC_DISK` dan `APP_PRIVATE_DISK` dikosongkan), aplikasi tetap berjalan memakai disk lokal (`public` dan `local`) sehingga pengembangan tanpa kunci Supabase tetap berfungsi.

---

## 1. Membuat Dua Bucket di Supabase

1. Buka proyek di **Supabase Dashboard** → menu **Storage**.
2. Klik **New bucket** untuk membuat bucket publik:
   - Nama bucket contoh: `ewf-public`
   - Centang **Public bucket** (`ON`) agar gambar dapat diakses browser secara langsung melalui URL publik.
3. Klik **New bucket** untuk membuat bucket privat:
   - Nama bucket contoh: `ewf-private`
   - Pastikan **Public bucket** tetap `OFF` (privat).

---

## 2. Mengambil Endpoint, Region, dan Access Key S3

1. Di **Supabase Dashboard**, buka **Project Settings** → **Storage** (atau **Storage** → **Settings** → bagian **S3 Connection**).
2. Catat:
   - **Endpoint**: format `https://<project-ref>.storage.supabase.co/storage/v1/s3`
   - **Region**: contoh `ap-southeast-1` atau `ap-southeast-2` (harus persis sama dengan yang tertera di dashboard).
3. Pada bagian **S3 Access Keys**, klik **New access key** dan simpan:
   - **Access Key ID** → untuk `SUPABASE_S3_KEY`
   - **Secret Access Key** → untuk `SUPABASE_S3_SECRET` (hanya ditampilkan sekali saat dibuat).
4. Bentuk URL publik bucket publik (`SUPABASE_PUBLIC_URL`):
   - Format: `https://<project-ref>.supabase.co/storage/v1/object/public/<nama-bucket-publik>`
   - Contoh: `https://abcdefghijklmno.supabase.co/storage/v1/object/public/ewf-public` (tanpa garis miring `/` di akhir).

> **Peringatan Keamanan:** S3 Access Key Supabase memiliki akses penuh ke seluruh bucket pada proyek Supabase tersebut. **Jangan pernah** men-commit nilai kunci ke Git, `.env.example`, dokumentasi, atau membagikannya melalui kanal yang tidak aman.

---

## 3. Konfigurasi `.env`

Salin variabel berikut ke file `.env` lokal Anda lalu isi nilainya sesuai proyek Supabase:

```dotenv
APP_PUBLIC_DISK=app_public
APP_PRIVATE_DISK=app_private

SUPABASE_S3_ENDPOINT=https://<project-ref>.storage.supabase.co/storage/v1/s3
SUPABASE_S3_REGION=<region-supabase>
SUPABASE_S3_KEY=<access-key-id>
SUPABASE_S3_SECRET=<secret-access-key>
SUPABASE_BUCKET_PUBLIC=ewf-public
SUPABASE_BUCKET_PRIVATE=ewf-private
SUPABASE_PUBLIC_URL=https://<project-ref>.supabase.co/storage/v1/object/public/ewf-public
```

Setelah mengubah `.env`, bersihkan cache konfigurasi jika sebelumnya pernah di-cache:

```powershell
php artisan config:clear
```

---

## 4. Cara Rekan Tim Menyiapkan Lingkungan Lokal

1. Tarik perubahan terbaru lalu pasang dependency PHP:
   ```powershell
   composer install
   ```
2. **Jika ingin memakai penyimpanan bersama Supabase:** isi variabel `APP_PUBLIC_DISK`, `APP_PRIVATE_DISK`, dan `SUPABASE_*` di `.env` lokal menggunakan kredensial yang dibagikan secara privat oleh pemilik proyek.
3. **Jika hanya mengembangkan secara lokal tanpa kunci Supabase:** biarkan `APP_PUBLIC_DISK=` dan `APP_PRIVATE_DISK=` kosong di `.env`, lalu pastikan symlink lokal ada (`php artisan storage:link`).

---

## 5. Migrasi File Lokal ke Penyimpanan Bersama

Jalankan perintah berikut **dari komputer yang masih menyimpan file unggahan asli** di `storage/app/public` dan `storage/app/private` (setelah `.env` diarahkan ke `app_public` dan `app_private`):

1. Jalankan simulasi terlebih dahulu (tidak menulis file apa pun):
   ```powershell
   php artisan storage:sync-to-shared --dry-run
   ```
2. Periksa ringkasan jumlah file yang akan disalin, dilewati, dan daftar path yang hilang di lokal.
3. Jika sudah sesuai, jalankan sinkronisasi sebenarnya:
   ```powershell
   php artisan storage:sync-to-shared
   ```

Catatan perilaku perintah:
- Menyalin file ke path yang **sama persis** dengan yang tersimpan di database.
- **Idempoten:** file yang sudah ada di bucket tujuan otomatis dilewati pada eksekusi berikutnya.
- **Tidak menghapus file lokal:** file asli di `storage/app/public` dan `storage/app/private` tetap dipertahankan.
- Output tidak pernah menampilkan kunci atau kredensial S3.

---

## 6. Pemecahan Masalah

| Gejala / Error | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| `SignatureDoesNotMatch` | `SUPABASE_S3_REGION`, `SUPABASE_S3_ENDPOINT`, `SUPABASE_S3_KEY`, atau `SUPABASE_S3_SECRET` tidak cocok. | Cocokkan ulang Region & Endpoint persis seperti di menu S3 Connection Supabase, pastikan tidak ada spasi di akhir nilai `.env`, lalu jalankan `php artisan config:clear`. |
| Gambar rusak / 404 di browser | Bucket publik belum disetel ke **Public**, atau format `SUPABASE_PUBLIC_URL` salah. | Pastikan bucket `SUPABASE_BUCKET_PUBLIC` berstatus **Public** di Supabase Storage dan `SUPABASE_PUBLIC_URL` menggunakan format `https://<project-ref>.supabase.co/storage/v1/object/public/<nama-bucket-publik>`. |
| `403 Forbidden` saat unggah | Access key tidak memiliki izin, sudah dicabut, atau nama bucket di `.env` salah ketik. | Periksa kembali nama `SUPABASE_BUCKET_PUBLIC` dan `SUPABASE_BUCKET_PRIVATE`, serta pastikan S3 Access Key masih aktif di dashboard Supabase. |
