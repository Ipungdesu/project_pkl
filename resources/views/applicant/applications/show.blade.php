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
                <p class="mt-1 text-sm text-gray-500">Unggah dokumen yang diminta untuk posisi ini, lalu kirim lamaran.</p>

                <div class="mt-5 space-y-4">
                    @foreach ($availableDocuments as $docType)
                        @php
                            $document = $application->documents->firstWhere('doc_type', $docType);
                            $isRequiredDocument = in_array($docType, $requiredDocuments, true);
                        @endphp

                        <section class="rounded-2xl border border-gray-200 bg-gradient-to-br from-white to-gray-50/70 p-4 sm:p-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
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
                                            <a class="mt-1 inline-block max-w-full truncate text-sm font-semibold text-orange-600 hover:text-orange-700"
                                                href="{{ route('application-documents.download', $document) }}">
                                                Unduh {{ $documentLabels[$docType] ?? $docType }}
                                            </a>
                                        @else
                                            <p class="mt-1 text-sm text-gray-500">Belum ada berkas untuk dokumen ini.</p>
                                        @endif
                                    </div>
                                </div>

                                @if ($application->status === 'draft')
                                    <form class="w-full sm:max-w-sm"
                                        data-auto-upload-form
                                        method="POST"
                                        action="{{ route('applicant.applications.documents.store', $application) }}"
                                        enctype="multipart/form-data">
                                        @csrf
                                        <input type="hidden" name="doc_type" value="{{ $docType }}">
                                        <input class="peer sr-only"
                                            id="file-{{ $docType }}"
                                            name="file"
                                            type="file"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            aria-describedby="file-guidance-{{ $docType }}"
                                            data-auto-upload-input
                                            required>
                                        <label class="relative flex cursor-pointer items-center gap-3 overflow-hidden rounded-xl border border-dashed border-gray-300 bg-white px-4 py-3 transition hover:border-orange-300 hover:bg-orange-50/50 peer-focus-visible:border-orange-500 peer-focus-visible:ring-4 peer-focus-visible:ring-orange-100"
                                            for="file-{{ $docType }}">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-orange-500 text-white shadow-sm">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16V4m0 0L7 9m5-5 5 5M5 14v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"/>
                                                </svg>
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block text-sm font-bold text-gray-800">Pilih berkas</span>
                                                <span class="block truncate text-xs text-gray-500" data-upload-filename>
                                                    {{ $document?->original_name ?? 'PDF, JPG, atau PNG · Maks. 2 MB' }}
                                                </span>
                                            </span>
                                            <span class="pointer-events-none absolute inset-x-0 bottom-0 hidden h-1 overflow-hidden bg-emerald-100"
                                                data-upload-progress
                                                aria-hidden="true">
                                                <span class="ewf-upload-progress-indicator absolute inset-y-0 left-0 w-1/3 rounded-full bg-emerald-500"></span>
                                            </span>
                                        </label>
                                        <p id="file-guidance-{{ $docType }}" class="mt-2 text-xs leading-5 text-gray-500">
                                            @if ($document)
                                                Pilih berkas baru untuk menggantinya.
                                            @elseif ($isRequiredDocument)
                                                Berkas ini wajib. File langsung diunggah setelah dipilih.
                                            @else
                                                Tidak wajib. File langsung diunggah jika dipilih.
                                            @endif
                                        </p>
                                        <p class="mt-1 flex min-h-5 items-center text-xs font-semibold text-emerald-700"
                                            data-upload-status
                                            role="status"
                                            aria-live="polite">
                                            <span data-upload-status-text></span>
                                        </p>
                                    </form>
                                @endif
                            </div>
                        </section>
                    @endforeach
                </div>

                @if ($application->status === 'draft')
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

@push('scripts')
    <script defer src="{{ asset('js/application-upload.js') }}"></script>
@endpush
