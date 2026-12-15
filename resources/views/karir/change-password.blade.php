@extends('layouts.public')

@section('title', 'Ubah Sandi | PT Equityworld Futures')

@section('content')
    <section class="relative min-h-[65vh] bg-gray-50/70 pb-16 pt-32 sm:pt-36">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8">
                <span class="text-xs font-bold uppercase tracking-widest text-orange-500">Akun Pelamar</span>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">Ubah Sandi</h1>
                <p class="mt-2 text-sm text-gray-500">
                    Masukkan kata sandi saat ini dan buat sandi baru.
                </p>
            </div>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-8">
                @if (session('success'))
                    <p role="status" class="mb-5 rounded-xl bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
                        {{ session('success') }}
                    </p>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="fChangePassword" method="POST" action="{{ route('applicant.password.update') }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="f @error('current_password') bad @enderror">
                        <b>Kata sandi saat ini <em>*</em></b>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini">
                        <button class="eye" type="button" aria-label="Tampilkan password"></button>
                        <span class="err">@error('current_password'){{ $message }}@enderror</span>
                    </div>

                    @include('partials.password-fields')

                    <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-orange-600">
                            Simpan Kata Sandi
                        </button>
                        <a href="{{ route('profil') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-gray-200 px-5 py-3 text-sm font-bold text-gray-700 transition hover:bg-gray-50">
                            Kembali ke Profil
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/auth.js') }}?v={{ filemtime(public_path('assets/js/auth.js')) }}"></script>
@endpush
