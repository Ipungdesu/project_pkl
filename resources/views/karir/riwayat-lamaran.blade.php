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
                class="space-y-4"
                aria-live="polite">
                <div data-career-history-list></div>
            </div>
        </div>
    </section>
    <script>
        window.EWF_ACTIVE_JOB_IDS = {{ Illuminate\Support\Js::from($activeJobIds) }};
    </script>
@endsection
