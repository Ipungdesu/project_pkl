@extends('layouts.public')

@section('title', 'Detail Lamaran | Peluang Karir EWF')

@section('content')
    @php
        $documentLabels = [
            'cv' => 'CV',
            'ktp' => 'KTP',
            'proposal_magang' => 'Proposal Magang',
            'surat_pengantar' => 'Surat Pengantar Kampus',
        ];
    @endphp

    <section class="relative min-h-[65vh] bg-gray-50/70 pb-16 pt-32 sm:pt-36">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                <a href="{{ route('lamaran.riwayat') }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">← Riwayat Lamaran</a>
                <h1 class="mt-4 text-2xl font-extrabold text-gray-900 sm:text-3xl">{{ $application->jobOpening->title }}</h1>
                <p class="mt-2 text-sm text-gray-600">Status: <span class="font-bold text-gray-900">{{ ucfirst($application->status) }}</span></p>
            </div>

            @if (session('status'))
                <p class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700" role="status" aria-live="polite">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6"/>
                    </svg>
                    {{ session('status') }}
                </p>
            @endif

            @if ($errors->any())
                <ul class="space-y-1 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-xl font-extrabold text-gray-900">Berkas Lamaran</h2>
                <p class="mt-1 text-sm text-gray-500">Dokumen diambil dari profil dan dilampirkan otomatis saat melamar.</p>

                <div class="mt-5 space-y-4">
                    @foreach ($availableDocuments as $docType)
                        @php
                            $document = $application->documents->firstWhere('doc_type', $docType);
                            $profileDocument = $profileDocuments[$docType] ?? null;
                            $isRequiredDocument = in_array($docType, $requiredDocuments, true);
                            $hasProfileFallback = $application->status === 'draft' && $document === null && $profileDocument !== null;
                            $isAvailable = $document !== null || $hasProfileFallback;
                        @endphp

                        <section class="rounded-2xl border border-gray-200 bg-gradient-to-br from-white to-gray-50/70 p-4 sm:p-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $isAvailable ? 'bg-emerald-50 text-emerald-600' : 'bg-orange-50 text-orange-600' }}">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3.75h6.5L19 9.25v10A1.75 1.75 0 0 1 17.25 21h-10A1.75 1.75 0 0 1 5.5 19.25v-13.75A1.75 1.75 0 0 1 7.25 3.75ZM13 4v5.5h5.5M8.5 14h7m-7 3h7"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="font-bold text-gray-900">{{ $documentLabels[$docType] ?? $docType }}</h3>
                                            @if ($document)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                    Sudah diunggah
                                                </span>
                                            @elseif ($hasProfileFallback)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                    Tersedia di Profil
                                                </span>
                                            @elseif ($isRequiredDocument)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                    Wajib diunggah
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-[11px] font-bold text-gray-600">
                                                    Opsional
                                                </span>
                                            @endif
                                        </div>
                                        @if ($document)
                                            <p class="mt-1 truncate text-xs text-gray-500">{{ $document->original_name ?? basename($document->file_path) }}</p>
                                            <a class="mt-1 inline-block max-w-full truncate text-sm font-semibold text-orange-600 hover:text-orange-700"
                                                href="{{ route('application-documents.download', $document) }}">
                                                Unduh {{ $documentLabels[$docType] ?? $docType }}
                                            </a>
                                        @elseif ($hasProfileFallback)
                                            <p class="mt-1 truncate text-xs font-medium text-gray-700">{{ $profileDocument['original_name'] }}</p>
                                            <p class="mt-0.5 text-xs text-emerald-700">Terdeteksi dari Profil dan akan dilampirkan otomatis saat lamaran dikirim.</p>
                                        @else
                                            <p class="mt-1 text-sm text-gray-500">Belum ada berkas untuk dokumen ini.</p>
                                        @endif
                                    </div>
                                </div>

                                @if ($application->status === 'draft' && $isRequiredDocument && ! $isAvailable)
                                    <span class="text-sm font-semibold text-rose-600">Belum dilampirkan</span>
                                @elseif ($hasProfileFallback)
                                    <span class="text-xs font-semibold text-emerald-700">Siap dilampirkan</span>
                                @endif
                            </div>
                        </section>
                    @endforeach
                </div>

                @if ($application->status === 'draft')
                    @if ($missingRequiredCount > 0)
                        <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Lengkapi dokumen wajib dari menu Profil sebelum mengirim lamaran.
                            <a class="font-bold underline" href="{{ route('profil') }}?menu=dokumen">Kelola dokumen</a>
                        </p>
                    @else
                        <p class="mt-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6"/>
                            </svg>
                            Seluruh dokumen wajib telah diperbarui dan siap dikirim.
                        </p>
                    @endif
                    <form class="mt-6 border-t border-gray-100 pt-5" method="POST" action="{{ route('applicant.applications.submit', $application) }}">
                        @csrf
                        <button class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-6 py-3 text-sm font-extrabold text-white transition hover:bg-slate-800"
                            type="submit">Kirim Lamaran</button>
                    </form>
                @else
                    <p class="mt-5 rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600">Berkas tidak dapat diubah setelah lamaran dikirim.</p>
                @endif
            </div>

            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-xl font-extrabold text-gray-900">Riwayat Status</h2>
                <ol class="mt-4 space-y-3">
                    @forelse ($application->statusHistory as $history)
                        <li class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-700">
                            {{ $history->created_at->format('d-m-Y H:i') }}:
                            {{ $history->from_status ?? 'dibuat' }} &rarr; {{ $history->to_status }}
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">Belum ada riwayat status.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </section>
@endsection
