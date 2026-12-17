@extends('layouts.public')

@section('title', 'Riwayat Lamaran | Peluang Karir EWF')

@section('content')
    <section class="relative min-h-[65vh] bg-gray-50/70 pb-16 pt-32 sm:pt-36">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <span class="text-xs font-bold uppercase tracking-widest text-orange-500">Akun Pelamar</span>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">Riwayat Lamaran</h1>
                <p class="mt-2 text-sm text-gray-500">Pantau posisi yang telah Anda kirim melalui profil karir.</p>
            </div>
            <div class="min-h-[20rem] space-y-4">
                @forelse ($applications as $application)
                    @php
                        $readiness = $draftReadiness[$application->getKey()] ?? null;
                        $isDraftReady = $application->status === 'draft' && ($readiness['ready'] ?? false);
                    @endphp
                    <article class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-bold capitalize text-orange-700">
                                        {{ str_replace('_', ' ', $application->status) }}
                                    </span>
                                    @if ($application->status === 'draft' && $readiness !== null)
                                        @if ($isDraftReady)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                Dokumen telah diperbarui · Siap dikirim
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                Dokumen wajib {{ $readiness['ready_count'] }}/{{ $readiness['required_count'] }}
                                            </span>
                                        @endif
                                    @endif
                                </div>
                                <h2 class="mt-3 text-lg font-extrabold text-gray-900">
                                    {{ $application->jobOpening?->title ?? 'Lowongan tidak tersedia' }}
                                </h2>
                                <p class="mt-1 text-sm text-gray-500">
                                    @if ($application->status === 'draft')
                                        Draft dibuat {{ $application->created_at->format('d M Y') }}
                                    @else
                                        Diajukan {{ ($application->submitted_at ?? $application->created_at)->format('d M Y') }}
                                    @endif
                                </p>
                            </div>
                            <a class="inline-flex shrink-0 items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800"
                                href="{{ route('applicant.applications.show', $application) }}">
                                {{ $application->status === 'draft' ? ($isDraftReady ? 'Tinjau & Kirim' : 'Lengkapi Lamaran') : 'Lihat Detail' }}
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center">
                        <h2 class="text-lg font-extrabold text-gray-900">Belum ada lamaran</h2>
                        <p class="mt-2 text-sm text-gray-500">Peluang karir yang Anda lamar akan muncul di sini.</p>
                        <a class="mt-5 inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-orange-600"
                            href="{{ route('karir') }}">Lihat Peluang Karir</a>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
