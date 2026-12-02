@extends('layouts.auth')

@section('title', 'Password Baru')

@section('content')
    <div>
        <span class="mb-0.5 inline-block text-[10.5px] font-bold uppercase tracking-wider text-orange-600">Pembaruan Sandi</span>
        <h1 class="mb-1 text-xl font-extrabold tracking-tight text-gray-900 sm:text-2xl">Buat Password Baru</h1>
        <p class="mb-3.5 text-xs leading-snug text-gray-500">
            Gunakan kombinasi yang kuat dan aman. Password lama Anda tidak akan berlaku lagi.
        </p>

        <form id="fReset" data-server-form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="reset_token" value="{{ $resetToken }}">
            <div class="pw" data-n="password"></div>
            @error('password')
                <p class="mb-2 text-[11px] font-medium text-rose-600" role="alert">{{ $message }}</p>
            @enderror
            @error('reset_token')
                <p class="mb-2 text-[11px] font-medium text-rose-600" role="alert">{{ $message }}</p>
            @enderror

            <div class="flex items-center gap-3 pt-1.5">
                <button class="inline-flex cursor-pointer items-center justify-center rounded-xl bg-orange-500 px-6 py-2 text-xs font-bold uppercase tracking-wider text-white shadow-md transition-all hover:bg-orange-600" type="submit">
                    SIMPAN PASSWORD
                </button>
                <a class="text-xs font-semibold text-gray-500 hover:text-gray-800" href="{{ route('login') }}">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
