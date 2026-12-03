@extends('layouts.public')

@section('title', 'Lowongan Tidak Ditemukan | Peluang Karir EWF')

@section('content')
    <section class="flex min-h-[65vh] items-center justify-center bg-gray-50/70 px-4 pb-16 pt-32 sm:pt-36">
        <div class="w-full max-w-xl rounded-3xl border border-gray-100 bg-white p-8 text-center shadow-xl sm:p-12">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-orange-50 text-orange-500">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
            </div>
            <h1 class="mt-5 text-2xl font-extrabold text-gray-900 sm:text-3xl">Lowongan tidak ditemukan</h1>
            <p class="mt-2 text-sm leading-6 text-gray-500">Lowongan ini mungkin sudah tidak tersedia atau telah ditutup.</p>
            <a href="{{ route('karir') }}"
                class="mt-6 inline-flex items-center justify-center rounded-xl bg-orange-500 px-6 py-3 text-sm font-extrabold text-white shadow-md transition hover:bg-orange-600">
                Lihat Peluang Karir
            </a>
        </div>
    </section>
@endsection
