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
            <div id="ewfApplicationHistory" data-career-history
                data-active-jobs-url="{{ route('karir.lowongan.aktif') }}"
                class="min-h-[28rem] space-y-4"
                aria-live="polite" aria-busy="true">
                <div data-career-history-list class="space-y-4">
                    @for ($skeletonCard = 0; $skeletonCard < 3; $skeletonCard++)
                        <article aria-hidden="true" class="animate-pulse rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
                            <div class="h-4 w-28 rounded bg-gray-100"></div>
                            <div class="mt-4 h-6 max-w-md rounded bg-gray-100"></div>
                            <div class="mt-3 h-3 w-36 rounded bg-gray-100"></div>
                        </article>
                    @endfor
                </div>
                <p data-career-history-status class="min-h-5 text-xs text-gray-500" role="status" aria-live="polite"></p>
            </div>
        </div>
    </section>
@endsection
