@extends('layouts.public')

@section('title', $job['judul'].' | Peluang Karir EWF')

@section('content')
    <section class="relative bg-gray-50/70 pb-16 pt-32 sm:pt-36">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <a href="{{ route('karir') }}" class="inline-flex items-center gap-2 text-sm font-bold text-gray-500 transition hover:text-orange-600">
                <span aria-hidden="true">←</span> Kembali ke Peluang Karir
            </a>

            <div class="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1.55fr)_minmax(300px,0.75fr)] lg:gap-8">
                <article class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
                    @if ($job['imageUrl'])
                        <img src="{{ $job['imageUrl'] }}" alt="Gambar {{ $job['judul'] }}"
                            data-career-image data-fallback-class="flex h-56 w-full items-center justify-center bg-gradient-to-br from-orange-50 to-gray-100 text-orange-500 sm:h-72"
                            class="h-56 w-full bg-gray-100 object-cover sm:h-72" width="1200" height="600" decoding="async">
                    @else
                        <div class="flex h-56 items-center justify-center bg-gradient-to-br from-orange-50 to-gray-100 text-orange-500 sm:h-72">
                            <svg class="h-14 w-14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>
                    @endif
                    <div class="p-6 sm:p-9">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full border px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide {{ $job['tipe'] === 'magang' ? 'border-orange-200 bg-orange-50 text-orange-700' : 'border-slate-200 bg-slate-100 text-slate-800' }}">
                                {{ $job['tipe'] === 'magang' ? 'Magang' : 'Kerja' }}
                            </span>
                            @if ($job['isClosed'])
                                <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-[11px] font-extrabold text-rose-700">Ditutup</span>
                            @endif
                        </div>
                        <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-gray-900 sm:text-4xl">
                            {{ $job['judul'] }}
                        </h1>
                        <div class="mt-5 flex flex-wrap gap-x-6 gap-y-3 border-b border-gray-100 pb-6 text-sm font-semibold text-gray-600">
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-5 w-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-13a4 4 0 010 8m4 5v-2a4 4 0 00-3-3.87M9 11a4 4 0 100-8 4 4 0 000 8z" />
                                </svg>
                                Kuota {{ $job['kuota'] }} posisi
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-5 w-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14H3V6a2 2 0 012-2z" />
                                </svg>
                                Batas: {{ $job['batasFormatted'] }}
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-5 w-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Diposting {{ $job['postedFormatted'] }}
                            </span>
                        </div>

                        <section class="mt-7">
                            <h2 class="text-xl font-extrabold text-gray-900">Deskripsi Posisi</h2>
                            <div class="mt-3 whitespace-normal text-sm leading-7 text-gray-600">{!! nl2br(e($job['deskripsi'])) !!}</div>
                        </section>

                        @if ($job['kualifikasi'])
                            <section class="mt-8 border-t border-gray-100 pt-7">
                                <h2 class="text-xl font-extrabold text-gray-900">Kualifikasi</h2>
                                <div class="mt-3 whitespace-normal text-sm leading-7 text-gray-600">{!! nl2br(e($job['kualifikasi'])) !!}</div>
                            </section>
                        @endif
                    </div>
                </article>

                <aside class="lg:sticky lg:top-28">
                    <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-7">
                        <span class="text-xs font-bold uppercase tracking-widest text-orange-500">Langkah Berikutnya</span>
                        <h2 class="mt-2 text-2xl font-extrabold text-gray-900">Tertarik bergabung?</h2>
                        <p class="mt-3 text-sm leading-6 text-gray-500">
                            Lengkapi profil, lalu kirim lamaran dan unggah dokumen pada halaman lamaran.
                        </p>

                        <div class="mt-6">
                            @if (auth()->user() && in_array(auth()->user()->role, [null, 'magang', 'karyawan'], true))
                                <form method="POST" action="{{ route('applicant.jobs.apply', $job['id']) }}">
                                    @csrf
                                    <button type="submit" @disabled($job['isClosed'])
                                        class="inline-flex w-full items-center justify-center rounded-xl bg-orange-500 px-5 py-3.5 text-sm font-extrabold text-white shadow-md transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50">
                                        {{ $job['isClosed'] ? 'Lowongan Ditutup' : 'Lamar Posisi Ini' }}
                                    </button>
                                </form>
                            @elseif (! auth()->check())
                                <a href="{{ route('login') }}"
                                    class="inline-flex w-full items-center justify-center rounded-xl bg-orange-500 px-5 py-3.5 text-sm font-extrabold text-white shadow-md transition hover:bg-orange-600">
                                    Masuk untuk Melamar
                                </a>
                            @endif
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
