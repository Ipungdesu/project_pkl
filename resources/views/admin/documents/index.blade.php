{{-- tampilan sementara, frontend boleh mengganti --}}
@extends('layouts.admin')

@section('title', 'Dokumen Magang (LoA)')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dokumen Resmi Magang</h1>
            <p class="mt-1 text-sm text-gray-600">Kelola draft, penerbitan, jadwal rilis, dan pencabutan dokumen peserta magang.</p>
        </div>
        <a href="{{ route('admin.documents.create') }}" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">
            Buat Draft Dokumen
        </a>
    </div>

    @if (! $companyComplete)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Profil perusahaan untuk kop surat belum lengkap ({{ implode(', ', $missingCompanyFields) }}). Draft tetap dapat dibuat, tetapi penerbitan ditolak sampai konfigurasi <code>COMPANY_*</code> dilengkapi.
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

    <form method="GET" action="{{ route('admin.documents.index') }}" class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 sm:grid-cols-4">
        <div>
            <label for="filter-search" class="block text-xs font-semibold text-gray-700">Cari Nama / Nomor Surat</label>
            <input id="filter-search" type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nama peserta atau nomor..." class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="filter-type" class="block text-xs font-semibold text-gray-700">Tipe Dokumen</label>
            <select id="filter-type" name="type" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">Semua Tipe</option>
                <option value="loa" @selected($filters['type'] === 'loa')>Letter of Acceptance (LoA)</option>
                <option value="form_penerimaan" @selected($filters['type'] === 'form_penerimaan')>Form Penerimaan Magang</option>
            </select>
        </div>
        <div>
            <label for="filter-status" class="block text-xs font-semibold text-gray-700">Status</label>
            <select id="filter-status" name="status" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="requested" @selected($filters['status'] === 'requested')>Draft (Menunggu Terbit)</option>
                <option value="scheduled" @selected($filters['status'] === 'scheduled')>Terjadwal Rilis</option>
                <option value="issued" @selected($filters['status'] === 'issued')>Terbit</option>
                <option value="revoked" @selected($filters['status'] === 'revoked')>Dicabut</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Filter</button>
            <a href="{{ route('admin.documents.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                <tr>
                    <th class="px-4 py-3">Nomor / Tipe</th>
                    <th class="px-4 py-3">Peserta & Divisi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Jadwal Rilis</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($documents as $doc)
                    @php
                        $snap = is_array($doc->data_snapshot) ? $doc->data_snapshot : [];
                        $recipientName = $snap['nama_tampil'] ?? $doc->placement?->application?->applicant?->profile?->full_name ?? '-';
                        $displayStatus = $doc->display_status;
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900">{{ $doc->doc_number ?? 'Draft #'.$doc->id }}</div>
                            <div class="text-xs text-gray-500">{{ $typeLabels[$doc->type] ?? $doc->type }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $recipientName }}</div>
                            <div class="text-xs text-gray-500">{{ $snap['kampus'] ?? '-' }} &bull; {{ $snap['divisi'] ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @if ($displayStatus === 'issued')
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Terbit</span>
                            @elseif ($displayStatus === 'scheduled')
                                <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Terjadwal</span>
                            @elseif ($displayStatus === 'revoked')
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">Dicabut</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Draft</span>
                            @endif
                            @if ($doc->revocation_reason)
                                <div class="mt-1 text-xs text-red-600">Alasan: {{ $doc->revocation_reason }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600">
                            {{ $doc->release_at ? $doc->release_at->format('d M Y H:i') : ($doc->issued_at ? 'Langsung' : '-') }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.documents.preview', $doc) }}" target="_blank" rel="noopener noreferrer" class="rounded border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                    Pratinjau
                                </a>

                                @if ($doc->isEditable())
                                    <a href="{{ route('admin.documents.edit', $doc) }}" class="rounded border border-orange-300 px-2.5 py-1 text-xs font-medium text-orange-700 hover:bg-orange-50">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.documents.issue', $doc) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700">
                                            Terbitkan
                                        </button>
                                    </form>
                                @endif

                                @if ($doc->status === 'issued' && $doc->revoked_at === null)
                                    <a href="{{ route('admin.documents.print', $doc) }}" target="_blank" rel="noopener noreferrer" class="rounded bg-gray-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-gray-800">
                                        Cetak
                                    </a>
                                    <form method="POST" action="{{ route('admin.documents.schedule', $doc) }}" class="inline-flex items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="datetime-local" name="release_at" value="{{ $doc->release_at?->format('Y-m-d\TH:i') }}" aria-label="Jadwal rilis" class="rounded border border-gray-300 px-2 py-1 text-xs">
                                        <button type="submit" class="rounded border border-blue-300 px-2 py-1 text-xs font-medium text-blue-700 hover:bg-blue-50">
                                            Jadwal
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.documents.revoke', $doc) }}" class="inline-flex items-center gap-1">
                                        @csrf
                                        <input type="text" name="revocation_reason" required placeholder="Alasan cabut..." aria-label="Alasan pencabutan" class="w-36 rounded border border-gray-300 px-2 py-1 text-xs">
                                        <button type="submit" class="rounded bg-red-600 px-2 py-1 text-xs font-semibold text-white hover:bg-red-700">
                                            Cabut
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">
                            Belum ada dokumen resmi magang.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $documents->links() }}
    </div>
</div>
@endsection
