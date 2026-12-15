{{-- tampilan sementara, frontend boleh mengganti --}}
@extends('layouts.admin')

@section('title', 'Edit Draft Dokumen')

@section('content')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Edit Draft #{{ $document->id }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ $typeLabels[$document->type] ?? $document->type }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.documents.preview', $document) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Pratinjau Surat
            </a>
            <a href="{{ route('admin.documents.index') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Kembali
            </a>
        </div>
    </div>

    @if (! $companyComplete)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Profil perusahaan untuk kop surat belum lengkap ({{ implode(', ', $missingCompanyFields) }}). Penerbitan akan ditolak sampai konfigurasi <code>COMPANY_*</code> dilengkapi.
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.documents.update', $document) }}" class="space-y-4 rounded-xl border border-gray-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="nama_tampil" class="block text-sm font-semibold text-gray-700">Nama Tampil</label>
                <input id="nama_tampil" type="text" name="nama_tampil" value="{{ old('nama_tampil', $snapshot['nama_tampil'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="nim" class="block text-sm font-semibold text-gray-700">NIM</label>
                <input id="nim" type="text" name="nim" value="{{ old('nim', $snapshot['nim'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="kampus" class="block text-sm font-semibold text-gray-700">Perguruan Tinggi</label>
                <input id="kampus" type="text" name="kampus" value="{{ old('kampus', $snapshot['kampus'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="jurusan" class="block text-sm font-semibold text-gray-700">Jurusan / Prodi</label>
                <input id="jurusan" type="text" name="jurusan" value="{{ old('jurusan', $snapshot['jurusan'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="divisi" class="block text-sm font-semibold text-gray-700">Divisi Penempatan</label>
                <input id="divisi" type="text" name="divisi" value="{{ old('divisi', $snapshot['divisi'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="mentor" class="block text-sm font-semibold text-gray-700">Mentor / Pembimbing</label>
                <input id="mentor" type="text" name="mentor" value="{{ old('mentor', $snapshot['mentor'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tanggal_mulai" class="block text-sm font-semibold text-gray-700">Tanggal Mulai Magang</label>
                <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $snapshot['tanggal_mulai'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tanggal_selesai" class="block text-sm font-semibold text-gray-700">Tanggal Selesai Magang</label>
                <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $snapshot['tanggal_selesai'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tanggal_surat" class="block text-sm font-semibold text-gray-700">Tanggal Surat</label>
                <input id="tanggal_surat" type="date" name="tanggal_surat" value="{{ old('tanggal_surat', $snapshot['tanggal_surat'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="penandatangan_nama" class="block text-sm font-semibold text-gray-700">Nama Penandatangan</label>
                <input id="penandatangan_nama" type="text" name="penandatangan_nama" value="{{ old('penandatangan_nama', $snapshot['penandatangan_nama'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="penandatangan_jabatan" class="block text-sm font-semibold text-gray-700">Jabatan Penandatangan</label>
                <input id="penandatangan_jabatan" type="text" name="penandatangan_jabatan" value="{{ old('penandatangan_jabatan', $snapshot['penandatangan_jabatan'] ?? '') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="catatan" class="block text-sm font-semibold text-gray-700">Catatan Tambahan</label>
                <textarea id="catatan" name="catatan" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('catatan', $snapshot['catatan'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Simpan Perubahan Draft</button>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.documents.issue', $document) }}" class="space-y-4 rounded-xl border border-emerald-200 bg-emerald-50/40 p-6">
        @csrf
        <h2 class="text-base font-bold text-gray-900">Terbitkan Dokumen</h2>
        <p class="text-sm text-gray-600">Kosongkan jadwal rilis agar langsung tampil di akun peserta magang, atau tentukan waktu rilis (maksimal 1 tahun ke depan).</p>
        <div>
            <label for="release_at" class="block text-sm font-semibold text-gray-700">Jadwal Rilis (opsional)</label>
            <input id="release_at" type="datetime-local" name="release_at" value="{{ old('release_at') }}" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm sm:w-72">
        </div>
        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
            Terbitkan &amp; Buat Nomor Surat
        </button>
    </form>
</div>
@endsection
