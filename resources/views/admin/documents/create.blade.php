{{-- tampilan sementara, frontend boleh mengganti --}}
@extends('layouts.admin')

@section('title', 'Buat Draft Dokumen Magang')

@section('content')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Buat Draft Dokumen Magang</h1>
            <p class="mt-1 text-sm text-gray-600">Field yang dikosongkan akan otomatis diambil dari data penempatan dan profil peserta magang.</p>
        </div>
        <a href="{{ route('admin.documents.index') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
            Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.documents.store') }}" class="space-y-4 rounded-xl border border-gray-200 bg-white p-6">
        @csrf

        <div>
            <label for="placement_id" class="block text-sm font-semibold text-gray-700">Penempatan Magang (Lamaran Diterima)</label>
            <select id="placement_id" name="placement_id" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Peserta Magang --</option>
                @foreach ($placements as $placement)
                    @php
                        $applicant = $placement->application?->applicant;
                        $name = $applicant?->profile?->full_name ?? $applicant?->name ?? 'Peserta';
                        $campus = $applicant?->internDetail?->university ?? '-';
                    @endphp
                    <option value="{{ $placement->id }}" @selected((string) old('placement_id') === (string) $placement->id)>
                        {{ $name }} — {{ $campus }} ({{ $placement->division ?: ($placement->application?->jobOpening?->title ?: 'Divisi belum diisi') }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="type" class="block text-sm font-semibold text-gray-700">Tipe Dokumen</label>
            <select id="type" name="type" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                @foreach ($typeLabels as $typeKey => $label)
                    <option value="{{ $typeKey }}" @selected(old('type', 'loa') === $typeKey)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="nama_tampil" class="block text-sm font-semibold text-gray-700">Nama Tampil (opsional)</label>
                <input id="nama_tampil" type="text" name="nama_tampil" value="{{ old('nama_tampil') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="nim" class="block text-sm font-semibold text-gray-700">NIM (opsional)</label>
                <input id="nim" type="text" name="nim" value="{{ old('nim') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="kampus" class="block text-sm font-semibold text-gray-700">Perguruan Tinggi (opsional)</label>
                <input id="kampus" type="text" name="kampus" value="{{ old('kampus') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="jurusan" class="block text-sm font-semibold text-gray-700">Jurusan / Prodi (opsional)</label>
                <input id="jurusan" type="text" name="jurusan" value="{{ old('jurusan') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="divisi" class="block text-sm font-semibold text-gray-700">Divisi Penempatan (opsional)</label>
                <input id="divisi" type="text" name="divisi" value="{{ old('divisi') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="mentor" class="block text-sm font-semibold text-gray-700">Mentor / Pembimbing (opsional)</label>
                <input id="mentor" type="text" name="mentor" value="{{ old('mentor') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tanggal_mulai" class="block text-sm font-semibold text-gray-700">Tanggal Mulai Magang</label>
                <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tanggal_selesai" class="block text-sm font-semibold text-gray-700">Tanggal Selesai Magang</label>
                <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tanggal_surat" class="block text-sm font-semibold text-gray-700">Tanggal Surat</label>
                <input id="tanggal_surat" type="date" name="tanggal_surat" value="{{ old('tanggal_surat', now()->toDateString()) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="penandatangan_nama" class="block text-sm font-semibold text-gray-700">Nama Penandatangan</label>
                <input id="penandatangan_nama" type="text" name="penandatangan_nama" value="{{ old('penandatangan_nama', $company['signatory_name']) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="penandatangan_jabatan" class="block text-sm font-semibold text-gray-700">Jabatan Penandatangan</label>
                <input id="penandatangan_jabatan" type="text" name="penandatangan_jabatan" value="{{ old('penandatangan_jabatan', $company['signatory_title']) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="catatan" class="block text-sm font-semibold text-gray-700">Catatan Tambahan (opsional)</label>
                <textarea id="catatan" name="catatan" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('catatan') }}</textarea>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.documents.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Draft</button>
        </div>
    </form>
</div>
@endsection
