{{-- tampilan sementara, frontend boleh mengganti --}}
@extends('layouts.public')

@section('title', 'Dokumen Magang Saya')

@section('content')
<div class="mx-auto max-w-4xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Dokumen Resmi Magang</h1>
        <p class="mt-1 text-sm text-gray-600">Daftar surat resmi program magang yang telah diterbitkan untuk akun Anda.</p>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <ul class="divide-y divide-gray-200">
            @forelse ($documents as $doc)
                @php
                    $snap = is_array($doc->data_snapshot) ? $doc->data_snapshot : [];
                @endphp
                <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                    <div>
                        <div class="font-semibold text-gray-900">{{ $typeLabels[$doc->type] ?? $doc->type }}</div>
                        <div class="text-sm text-gray-600">Nomor: {{ $doc->doc_number }}</div>
                        <div class="text-xs text-gray-500">
                            Divisi: {{ $snap['divisi'] ?? '-' }}
                            @if ($doc->issued_at)
                                &bull; Diterbitkan {{ $doc->issued_at->format('d M Y') }}
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('magang.documents.show', $doc) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">
                        Lihat &amp; Cetak
                    </a>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-gray-500">
                    Belum ada dokumen resmi yang dirilis untuk penempatan magang Anda.
                </li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
