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
                    <article class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <span class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-bold capitalize text-orange-700">
                                    {{ str_replace('_', ' ', $application->status) }}
                                </span>
                                <h2 class="mt-3 text-lg font-extrabold text-gray-900">
                                    {{ $application->jobOpening?->title ?? 'Lowongan tidak tersedia' }}
                                </h2>
                                <p class="mt-1 text-sm text-gray-500">
                                    Diajukan {{ $application->created_at->format('d M Y') }}
                                </p>
                            </div>
                            <a class="inline-flex shrink-0 items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800"
                                href="{{ route('applicant.applications.show', $application) }}">
                                {{ $application->status === 'draft' ? 'Lengkapi Lamaran' : 'Lihat Detail' }}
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
