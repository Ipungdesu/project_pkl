@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
    <div>
        <!-- Subtitle & Judul Halaman -->
        <span class="inline-block text-[10.5px] font-bold uppercase tracking-wider text-orange-600 mb-0.5">Bantuan
            Akun</span>
        <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 tracking-tight mb-1">Lupa Password</h1>
        <p class="text-xs text-gray-500 mb-3.5 leading-snug">
            Masukkan email terdaftar untuk menerima kode OTP.
        </p>

        <!-- Form Lupa Password -->
        <form id="fForgot" method="POST" action="{{ route('password.otp.send') }}" novalidate>
            @csrf

            <label class="f @error('email') bad @enderror">
                <b>Email Terdaftar <em>*</em></b>
                <input name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="nama@email.com">
                <span class="err">@error('email'){{ $message }}@enderror</span>
            </label>

            @if (session('status'))
                <p class="mb-3 text-xs font-medium text-emerald-700" role="status">{{ session('status') }}</p>
            @endif

            <!-- Tombol Aksi -->
            <div class="flex flex-wrap items-center gap-3 pt-1.5">
                <button
                    class="inline-flex items-center justify-center px-6 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs uppercase tracking-wider shadow-md hover:shadow-orange-500/30 hover:-translate-y-0.5 active:translate-y-0 transition-all cursor-pointer"
                    type="submit">
                    KIRIM KODE OTP
                </button>
                <a class="text-xs font-semibold text-gray-500 hover:text-gray-800 transition-colors ml-auto"
                    href="{{ route('login') }}">
                    Kembali ke login
                </a>
            </div>
        </form>
    </div>
@endsection
