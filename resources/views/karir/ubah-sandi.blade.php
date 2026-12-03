@extends('layouts.public')

@section('title', 'Ubah Sandi | PT Equityworld Futures')

@section('content')
    <section class="relative min-h-[82vh] w-full bg-gray-50/50 pb-20 pt-32 lg:pt-36">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto mb-8 max-w-2xl text-center">
                <span class="inline-flex items-center gap-2 rounded-full border border-orange-200/80 bg-orange-50/80 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-orange-600">
                    <span class="h-2 w-2 rounded-full bg-orange-500"></span>
                    Keamanan Akun
                </span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">
                    Ubah <span class="text-orange-500">Sandi</span>
                </h1>
                <p class="mt-2 text-sm text-gray-500 sm:text-base">Simulasi tampilan pembaruan kata sandi akunmu; sandi tidak disimpan atau diubah di server.</p>
            </div>

            <div class="mx-auto max-w-2xl rounded-3xl border border-gray-100 bg-white p-6 shadow-xl sm:p-9">
                <form id="careerPasswordForm" novalidate>
                    <div class="space-y-5">
                        <div class="ewf-field" data-password-field="old">
                            <label for="careerOldPassword" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700">Sandi Lama <span class="text-rose-500">*</span></label>
                            <div class="flex gap-2">
                                <input id="careerOldPassword" name="oldPassword" type="password" autocomplete="current-password" aria-describedby="careerOldPasswordError" class="h-11 w-full rounded-xl border border-gray-200 bg-white px-4 text-sm text-gray-900 transition focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20">
                                <button type="button" data-toggle-password="careerOldPassword" class="shrink-0 rounded-xl border border-gray-200 px-3 text-xs font-bold text-gray-700 transition hover:bg-orange-50" aria-label="Tampilkan sandi lama">Tampilkan</button>
                            </div>
                            <p id="careerOldPasswordError" class="ewf-err hidden mt-1.5 text-xs font-medium text-rose-600" role="alert"></p>
                        </div>

                        <div class="ewf-field" data-password-field="new">
                            <label for="careerNewPassword" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700">Sandi Baru <span class="text-rose-500">*</span></label>
                            <div class="flex gap-2">
                                <input id="careerNewPassword" name="newPassword" type="password" autocomplete="new-password" aria-describedby="careerNewPasswordError" class="h-11 w-full rounded-xl border border-gray-200 bg-white px-4 text-sm text-gray-900 transition focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20">
                                <button type="button" data-toggle-password="careerNewPassword" class="shrink-0 rounded-xl border border-gray-200 px-3 text-xs font-bold text-gray-700 transition hover:bg-orange-50" aria-label="Tampilkan sandi baru">Tampilkan</button>
                            </div>
                            <p id="careerNewPasswordError" class="ewf-err hidden mt-1.5 text-xs font-medium text-rose-600" role="alert"></p>
                            <div class="mt-4 rounded-2xl border border-gray-100 bg-gray-50/70 p-4">
                                <div class="mb-3 flex items-center justify-between gap-3">
                                    <span class="text-xs font-bold text-gray-700">Kekuatan sandi</span>
                                    <span id="careerPasswordStrengthLabel" class="text-xs font-bold text-gray-500" aria-live="polite">Belum kuat</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-gray-200">
                                    <div id="careerPasswordStrengthBar" class="h-full w-0 rounded-full bg-rose-500 transition-all"></div>
                                </div>
                                <ul id="careerPasswordChecks" class="mt-3 grid grid-cols-1 gap-2 text-xs text-gray-600 sm:grid-cols-2" aria-live="polite"></ul>
                            </div>
                        </div>

                        <div class="ewf-field" data-password-field="confirm">
                            <label for="careerConfirmPassword" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700">Konfirmasi Sandi Baru <span class="text-rose-500">*</span></label>
                            <div class="flex gap-2">
                                <input id="careerConfirmPassword" name="confirmPassword" type="password" autocomplete="new-password" aria-describedby="careerConfirmPasswordError" class="h-11 w-full rounded-xl border border-gray-200 bg-white px-4 text-sm text-gray-900 transition focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20">
                                <button type="button" data-toggle-password="careerConfirmPassword" class="shrink-0 rounded-xl border border-gray-200 px-3 text-xs font-bold text-gray-700 transition hover:bg-orange-50" aria-label="Tampilkan konfirmasi sandi">Tampilkan</button>
                            </div>
                            <p id="careerConfirmPasswordError" class="ewf-err hidden mt-1.5 text-xs font-medium text-rose-600" role="alert"></p>
                        </div>
                    </div>

                    <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-gray-100 pt-6">
                        <a href="{{ route('profil') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-bold text-gray-800 transition hover:bg-orange-50/60">Kembali ke Profil</a>
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-6 py-2.5 text-sm font-bold text-white shadow-md transition hover:bg-orange-600">Simpan Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <script defer src="{{ asset('js/career-password.js') }}"></script>
@endsection
