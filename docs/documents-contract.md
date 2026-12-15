# Kontrak Dokumen Resmi Magang (LoA & Form Penerimaan)

Dokumen ini menjelaskan kontrak backend untuk pengelolaan dan tampilan dokumen resmi magang (dimulai dengan `loa`, siap untuk `form_penerimaan` tanpa perubahan engine). Modul sertifikat (`CertificateController` / `/admin/sertifikat`) tidak diubah.

---

## 1. Aturan Akses

- **Admin (`role = 'admin'`, `status = 'active'`):** satu-satunya role yang boleh mengelola dokumen (`/admin/documents*`).
- **Operator (`role = 'operator'`):** mendapat **403 Forbidden** di semua route admin maupun magang dokumen.
- **Peserta Magang (`/magang/dokumen*`):** akses berdasarkan **kepemilikan baris `intern_placements`** milik user (bukan sekadar nilai kolom `users.role`), dan hanya dapat melihat dokumen miliknya yang lolos scope `visibleToIntern()`.
- **Tamu (belum login):** diarahkan ke halaman `login`.

---

## 2. Arti `display_status`

Accessor `$document->display_status` menghasilkan 4 status tampilan:

| `display_status` | Arti | Tampil ke Magang? |
| :--- | :--- | :--- |
| `requested` | Draft yang masih bisa diedit admin dan belum memiliki nomor surat. | Tidak |
| `scheduled` | Sudah diterbitkan (punya `doc_number`), tetapi `release_at` masih di masa depan. | Tidak (otomatis tampil saat `now() >= release_at`, tanpa scheduler) |
| `issued` | Sudah diterbitkan dan `release_at` kosong atau sudah terlewati. | **Ya** |
| `revoked` | Sudah dicabut (`revoked_at` terisi, `revocation_reason` wajib). Nomor surat tidak dipakai ulang. | Tidak |

---

## 3. Daftar Route

### Portal Admin (`middleware: auth, email.verified, role:admin`)

| Method | URL | Nama Route | Fungsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin/documents` | `admin.documents.index` | Daftar dokumen (`type`, `status`, `search`, pagination 15) |
| `GET` | `/admin/documents/create` | `admin.documents.create` | Form buat draft dari penempatan magang yang diterima |
| `POST` | `/admin/documents` | `admin.documents.store` | Simpan draft baru (`data_snapshot` di-whitelist) |
| `GET` | `/admin/documents/{issuedDocument}/edit` | `admin.documents.edit` | Form edit draft (hanya saat `display_status = requested`) |
| `PUT` | `/admin/documents/{issuedDocument}` | `admin.documents.update` | Simpan perubahan draft |
| `POST` | `/admin/documents/{issuedDocument}/issue` | `admin.documents.issue` | Terbitkan & buat nomor urut atomik (`release_at` opsional) |
| `PATCH` | `/admin/documents/{issuedDocument}/schedule` | `admin.documents.schedule` | Ubah/kosongkan jadwal rilis (`release_at`) |
| `POST` | `/admin/documents/{issuedDocument}/revoke` | `admin.documents.revoke` | Cabut dokumen (`revocation_reason` wajib) |
| `GET` | `/admin/documents/{issuedDocument}/preview` | `admin.documents.preview` | Pratinjau surat A4 (bisa untuk draft) |
| `GET` | `/admin/documents/{issuedDocument}/print` | `admin.documents.print` | Cetak surat A4 resmi (hanya `status = issued` & aktif) |

### Portal Peserta Magang (`middleware: auth, email.verified` + `IssuedDocumentPolicy`)

| Method | URL | Nama Route | Fungsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/magang/dokumen` | `magang.documents.index` | Daftar dokumen milik peserta yang `visibleToIntern()` |
| `GET` | `/magang/dokumen/{issuedDocument}` | `magang.documents.show` | Halaman cetak A4 dokumen milik peserta |

---

## 4. Field Form & Validasi

- **`POST /admin/documents` (`StoreDocumentRequest`):**
  - `placement_id` (wajib, harus penempatan dari lamaran `magang` berstatus `accepted`)
  - `type` (wajib: `loa` atau `form_penerimaan`)
  - Field snapshot opsional (di-whitelist): `nama_tampil`, `kampus`, `jurusan`, `nim`, `divisi`, `mentor`, `tanggal_mulai` (`Y-m-d`), `tanggal_selesai` (`>= tanggal_mulai`), `tanggal_surat` (`Y-m-d`), `penandatangan_nama`, `penandatangan_jabatan`, `catatan`.
  - **Penting:** `doc_number` dan `status` tidak pernah diambil dari input form; NIK dan no. HP tidak pernah masuk ke `data_snapshot`.
- **`PUT /admin/documents/{issuedDocument}` (`UpdateDocumentRequest`):** field snapshot opsional yang sama.
- **`POST .../issue` & `PATCH .../schedule`:** `release_at` (`nullable|date`, maksimal 1 tahun ke depan). Penerbitan ditolak jika profil perusahaan (`COMPANY_*` di `config/company.php`) belum lengkap.
- **`POST .../revoke`:** `revocation_reason` (`required|string|max:1000`).

---

## 5. Variabel View

- **`admin.documents.index`:** `$documents` (LengthAwarePaginator), `$filters` (`type`, `status`, `search`), `$typeLabels`, `$companyComplete`, `$missingCompanyFields`.
- **`admin.documents.create`:** `$placements`, `$typeLabels`, `$company`, `$companyComplete`, `$missingCompanyFields`.
- **`admin.documents.edit`:** `$document`, `$snapshot`, `$typeLabels`, `$companyComplete`, `$missingCompanyFields`.
- **`intern.documents.index`:** `$documents` (Collection tanpa `file_path`), `$typeLabels`.
- **`documents.letters.loa`:** `$document`, `$company`, `$isPreview` (`bool`), `$backUrl`.

---

## 6. Contoh Potongan Blade untuk Daftar Dokumen Magang (mis. Tab LoA di Profil)

```blade
@forelse ($documents as $doc)
    @php($snap = is_array($doc->data_snapshot) ? $doc->data_snapshot : [])
    <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-4">
        <div>
            <p class="font-semibold text-gray-900">{{ $typeLabels[$doc->type] ?? $doc->type }}</p>
            <p class="text-sm text-gray-600">Nomor: {{ $doc->doc_number }}</p>
            <p class="text-xs text-gray-500">Divisi: {{ $snap['divisi'] ?? '-' }}</p>
        </div>
        <a href="{{ route('magang.documents.show', $doc) }}"
           target="_blank" rel="noopener noreferrer"
           class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white">
            Lihat &amp; Cetak
        </a>
    </div>
@empty
    <p class="text-sm text-gray-500">Belum ada surat resmi yang dirilis.</p>
@endforelse
```

---

## 7. Cara Mengganti Tampilan Sementara (Tugas Frontend)

View berikut sengaja dibuat minimal dengan komentar `{{-- tampilan sementara, frontend boleh mengganti --}}`:

- `resources/views/admin/documents/index.blade.php`
- `resources/views/admin/documents/create.blade.php`
- `resources/views/admin/documents/edit.blade.php`
- `resources/views/intern/documents/index.blade.php`

Frontend bebas menata ulang seluruh HTML/CSS pada keempat file tersebut selama tetap mempertahankan nama route, method HTTP (`POST`/`PUT`/`PATCH`), `@csrf`, dan nama field input pada Bagian 4. Untuk navigasi:
1. Tambahkan tautan ke `route('admin.documents.index')` pada sidebar admin (`resources/views/layouts/admin.blade.php`, hanya untuk `role === 'admin'`).
2. Hubungkan menu `?menu=loa` pada profil magang (`public/js/career-profile.js:27`) ke `route('magang.documents.index')` (saat ini masih mengarah ke `biodata`).
