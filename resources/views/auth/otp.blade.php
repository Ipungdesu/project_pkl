@extends('layouts.auth')

@section('title', $title)

@section('content')
    <div>
        <span class="mb-0.5 inline-block text-[10.5px] font-bold uppercase tracking-wider text-orange-600">Keamanan Akun</span>
        <h1 class="mb-1 text-xl font-extrabold tracking-tight text-gray-900 sm:text-2xl">{{ $title }}</h1>
        <p class="mb-3.5 text-xs leading-snug text-gray-500">
            {{ $description }}
            Kode dikirim ke <strong class="font-bold text-gray-900">{{ $maskedEmail }}</strong> dan berlaku 10 menit.
        </p>

        @if (session('status'))
            <p class="mb-3 text-xs font-medium text-emerald-700" role="status">{{ session('status') }}</p>
        @endif

        @if (session('otp_delivery_error'))
            <p class="mb-3 text-xs font-medium text-rose-600" role="alert">{{ session('otp_delivery_error') }}</p>
        @endif

        <form id="fOtp" data-server-form method="POST" action="{{ $verifyRoute }}" novalidate>
            @csrf
            <label class="f @error('code') bad @enderror">
                <b>Kode OTP <em>*</em></b>
                <input
                    id="otp-code"
                    name="code"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    value="{{ old('code') }}"
                    placeholder="Masukkan 6 digit kode"
                    aria-label="Kode OTP"
                >
                <span class="err">@error('code'){{ $message }}@enderror</span>
            </label>
            <p id="otpErr" class="mb-2 hidden text-center text-xs font-medium text-rose-500" role="alert">
                Masukkan 6 digit kode OTP.
            </p>
            <button
                class="inline-flex cursor-pointer items-center justify-center rounded-xl bg-orange-500 px-6 py-2 text-xs font-bold uppercase tracking-wider text-white shadow-md transition-all hover:bg-orange-600"
                type="submit"
            >
                VERIFIKASI
            </button>
        </form>

        <form id="fOtpResend" data-server-form method="POST" action="{{ $resendRoute }}" class="mt-4">
            @csrf
            <button
                id="resend"
                class="cursor-pointer text-xs font-bold text-orange-600 transition-colors disabled:cursor-not-allowed disabled:text-gray-400"
                type="submit"
                data-cooldown="{{ $resendDelay }}"
                @disabled($resendDelay > 0)
            >
                @if ($resendDelay > 0)
                    Kirim ulang kode ({{ $resendDelay }})
                @else
                    Kirim ulang kode
                @endif
            </button>
        </form>

        <p class="mt-4 border-t border-gray-100 pt-2.5 text-center text-xs text-gray-500 sm:text-left">
            <a class="font-bold text-orange-600 transition-colors hover:text-orange-700 hover:underline" href="{{ route('login') }}">
                Kembali ke login &rarr;
            </a>
        </p>
    </div>
@endsection
