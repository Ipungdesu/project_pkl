@extends('layouts.public')

@section('title', 'Profil Pelamar | PT Equityworld Futures')

@section('content')
    <section class="relative min-h-[82vh] w-full bg-gray-50/50 pb-20 pt-32 lg:pt-36">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div id="careerProfileContent" class="min-h-[42rem]" aria-live="polite" aria-busy="true">
                <div aria-hidden="true" class="grid animate-pulse grid-cols-1 items-start gap-5 lg:grid-cols-[17rem_minmax(0,1fr)] lg:gap-6">
                    <aside class="min-h-[20rem] rounded-3xl border border-gray-100 bg-white p-5 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="h-14 w-14 rounded-2xl bg-gray-100"></div>
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="h-4 w-3/4 rounded bg-gray-100"></div>
                                <div class="h-3 w-full rounded bg-gray-100"></div>
                            </div>
                        </div>
                        <div class="mt-8 space-y-3">
                            <div class="h-10 rounded-xl bg-gray-100"></div>
                            <div class="h-10 rounded-xl bg-gray-100"></div>
                            <div class="h-10 rounded-xl bg-gray-100"></div>
                            <div class="h-10 rounded-xl bg-gray-100"></div>
                        </div>
                    </aside>
                    <main class="min-h-[20rem] rounded-3xl border border-gray-100 bg-white p-5 shadow-sm sm:p-7">
                        <div class="h-7 w-48 rounded bg-gray-100"></div>
                        <div class="mt-3 h-4 max-w-md rounded bg-gray-100"></div>
                        <div class="mt-8 space-y-4">
                            <div class="h-12 rounded-xl bg-gray-100"></div>
                            <div class="h-12 rounded-xl bg-gray-100"></div>
                            <div class="h-12 rounded-xl bg-gray-100"></div>
                        </div>
                    </main>
                </div>
            </div>
        </div>
    </section>

    <script>
        window.EWF_CAREER_PROFILE = {{ \Illuminate\Support\Js::from($careerProfileData) }};
    </script>
    <script defer src="{{ asset('js/career-wizard.js') }}?v={{ filemtime(public_path('js/career-wizard.js')) }}"></script>
    <script defer src="{{ asset('js/career-profile.js') }}?v={{ filemtime(public_path('js/career-profile.js')) }}"></script>
@endsection
