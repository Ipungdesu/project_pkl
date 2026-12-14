@extends('layouts.public')

@section('title', 'Profil Pelamar | PT Equityworld Futures')

@section('content')
    <section class="relative w-full pt-32 lg:pt-36 pb-20 min-h-[82vh] bg-gray-50/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-8 animate-fade-in-up">
                <div class="inline-flex items-center space-x-2 text-xs font-bold text-orange-600 tracking-wider uppercase bg-orange-50/80 border border-orange-200/80 px-4 py-1.5 rounded-full mb-3">
                    <span class="w-2 h-2 bg-orange-500 rounded-full animate-pulse"></span>
                    <span>Kelengkapan Pelamar</span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight">
                    Profil <span class="text-orange-500">Pelamar</span>
                </h1>
                <p class="text-sm sm:text-base text-gray-500 mt-2">
                    Lengkapi data diri, riwayat pendukung, dan dokumen untuk jalur karir yang sudah dipilih.
                </p>
            </div>

            <div id="ewfWizardPage"></div>
        </div>
    </section>

    <script>
        window.EWF_CAREER_PROFILE = {{ \Illuminate\Support\Js::from($careerProfileData) }};
    </script>
    <script defer src="{{ asset('js/career-wizard.js') }}?v={{ filemtime(public_path('js/career-wizard.js')) }}"></script>
@endsection
