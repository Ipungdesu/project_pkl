@extends('layouts.auth')

@section('title', 'Daftar Akun Demo')

@section('content')
<div>
    <!-- Subtitle & Judul Halaman -->
    <span class="inline-block text-[10.5px] font-bold uppercase tracking-wider text-orange-600 mb-0.5">Buat Akun</span>
    <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 tracking-tight mb-1">Daftar Akun</h1>
    <p class="text-xs text-gray-500 mb-2 leading-snug">
        Daftarkan akun magang atau karyawan untuk melanjutkan.
    </p>

    <!-- Form Registrasi -->
    <form id="fReg" class="[&_label.f]:mb-2 [&_.meterl]:h-3 [&_.rules]:mb-2" method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <div class="grid grid-cols-1 gap-x-3 sm:grid-cols-2">
            <label class="f @error('name') bad @enderror">
                <b>Nama Lengkap <em>*</em></b>
                <input name="name" type="text" autocomplete="name" maxlength="255" value="{{ old('name') }}" placeholder="Nama lengkap Anda">
                <span class="err">@error('name'){{ $message }}@enderror</span>
            </label>

            <label class="f @error('email') bad @enderror">
                <b>Email <em>*</em></b>
                <input name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="nama@email.com">
                <span class="err">@error('email'){{ $message }}@enderror</span>
            </label>
        </div>

        <label class="f @error('role') bad @enderror">
            <b>Jenis Akun <em>*</em></b>
            <select name="role" class="w-full h-[2.45rem] rounded-[0.65rem] border border-gray-300 bg-white px-3 text-xs font-medium text-gray-800 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-100 @error('role') border-rose-400 bg-rose-50 @enderror">
                <option value="">Pilih jenis akun</option>
                <option value="magang" @selected(old('role') === 'magang')>Magang</option>
                <option value="karyawan" @selected(old('role') === 'karyawan')>Karyawan</option>
            </select>
            <span class="err">@error('role'){{ $message }}@enderror</span>
        </label>

        <!-- Dynamic Password Box (Password, Meter, Rules, Confirm Password) -->
        <div class="pw" data-n="password"></div>
        @error('password')
            <p class="mb-1 text-[11px] font-medium text-rose-600" role="alert">{{ $message }}</p>
        @enderror

        <!-- Dynamic Captcha Box -->
        <div class="capw" data-cap></div>

        <!-- Checkbox Persetujuan -->
        <label class="flex items-start gap-2 text-[11px] text-gray-600 mt-1 mb-1 cursor-pointer select-none">
            <input type="checkbox" name="agree" class="w-3.5 h-3.5 mt-0.5 rounded border-gray-300 text-orange-500 focus:ring-orange-400 accent-orange-500 shrink-0">
            <span>Saya menyetujui <a class="font-bold text-orange-600 hover:underline" href="#privacy" data-toast="Kebijakan Privasi PT Equityworld Futures.">Kebijakan Privasi &amp; Ketentuan</a>.</span>
        </label>
        <span class="err text-[11px] text-rose-500 font-medium ml-5 mb-1 block" id="agreeErr" style="display:none">Anda harus menyetujui kebijakan privasi.</span>

        <!-- Tombol Submit -->
        <div class="pt-1">
            <button class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs uppercase tracking-wider shadow-md hover:shadow-orange-500/30 hover:-translate-y-0.5 active:translate-y-0 transition-all cursor-pointer" type="submit">
                DAFTAR SEKARANG
            </button>
        </div>
    </form>

    <!-- Switcher ke Login -->
    <p class="mt-2 pt-2 border-t border-gray-100 text-xs text-gray-500 text-center sm:text-left">
        Sudah punya akun demo?
        <a class="font-bold text-orange-600 hover:text-orange-700 hover:underline transition-colors" href="{{ route('login') }}">
            Masuk di sini &rarr;
        </a>
    </p>
</div>
@endsection
