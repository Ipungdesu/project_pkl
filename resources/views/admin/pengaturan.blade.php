@extends('layouts.admin')

@section('title', 'Pengaturan Akun')

@section('content')
@php
    $avatarUrl = $user?->avatarUrl();
    $displayName = trim((string) ($user?->name ?? 'Admin'));
    $initials = collect(preg_split('/\s+/', $displayName) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'AD';
    $roleLabel = $user?->isOperator() ? 'Operator' : 'Admin';
    $statusLabel = ($user?->status ?? 'active') === 'active' ? 'Aktif' : ucfirst((string) $user?->status);
@endphp

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Pengaturan Akun</h1>
        <p class="mt-1 text-sm text-gray-600">Kelola foto profil, informasi akun, dan kata sandi Anda.</p>
    </div>

    {{-- Profile Hero Card (Top Fade Layout) --}}
    <section class="relative overflow-hidden rounded-3xl border border-gray-200/80 bg-white shadow-[0_8px_30px_rgba(15,23,42,0.05)]">
        {{-- Soft Top Scenic Backdrop with Smooth White Fade --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 h-52 select-none overflow-hidden" aria-hidden="true">
            <img
                src="{{ asset('assets/gedung.webp') }}"
                alt=""
                class="h-full w-full object-cover object-center opacity-55"
            >
            <div class="absolute inset-0 bg-gradient-to-b from-white/10 via-white/70 to-white"></div>
        </div>

        <div class="relative z-10 px-6 pb-6 pt-20 sm:px-8 sm:pb-7 sm:pt-24">
            {{-- Avatar --}}
            <div class="relative h-20 w-20 overflow-hidden rounded-full bg-gradient-to-tr from-ewf-orange to-ewf-amber ring-4 ring-white shadow-md">
                @if ($avatarUrl)
                    <img
                        id="avatarPreviewImage"
                        src="{{ $avatarUrl }}"
                        alt="Foto profil {{ $displayName }}"
                        class="h-full w-full object-cover"
                    >
                    <span
                        id="avatarInitials"
                        class="hidden h-full w-full items-center justify-center text-xl font-bold text-white select-none"
                    >{{ $initials }}</span>
                @else
                    <img
                        id="avatarPreviewImage"
                        src=""
                        alt="Foto profil {{ $displayName }}"
                        class="hidden h-full w-full object-cover"
                    >
                    <span
                        id="avatarInitials"
                        class="flex h-full w-full items-center justify-center text-xl font-bold text-white select-none"
                    >{{ $initials }}</span>
                @endif
            </div>

            {{-- Identity --}}
            <div class="mt-4">
                <h2 class="text-xl font-bold tracking-tight text-gray-900">{{ $displayName }}</h2>
                <p class="mt-0.5 text-sm text-gray-600">{{ $user?->email }}</p>

                <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-gray-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-gray-400" aria-hidden="true">badge</span>
                        <span>{{ $roleLabel }} Panel EWF</span>
                    </span>
                    @if ($user?->email_verified_at)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-emerald-500" aria-hidden="true">verified</span>
                            <span>Email terverifikasi</span>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Bottom Metadata & Pill Action Buttons --}}
            <div class="mt-6 flex flex-col gap-5 border-t border-gray-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center divide-x divide-gray-200">
                    <div class="pr-5">
                        <p class="text-sm font-semibold text-gray-900">{{ $roleLabel }}</p>
                        <p class="text-xs text-gray-500">Peran</p>
                    </div>
                    <div class="px-5">
                        <p class="text-sm font-semibold text-gray-900">{{ $statusLabel }}</p>
                        <p class="text-xs text-gray-500">Status</p>
                    </div>
                    <div class="pl-5">
                        <p class="text-sm font-semibold text-gray-900">{{ $user?->created_at ? $user->created_at->format('d M Y') : '-' }}</p>
                        <p class="text-xs text-gray-500">Bergabung</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($user?->avatar_path)
                        <form method="POST" action="{{ route('admin.pengaturan.avatar.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex cursor-pointer items-center justify-center rounded-full border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50"
                            >
                                Hapus Foto
                            </button>
                        </form>
                    @endif

                    <form
                        id="avatarUploadForm"
                        method="POST"
                        action="{{ route('admin.pengaturan.avatar.update') }}"
                        enctype="multipart/form-data"
                    >
                        @csrf
                        @method('PUT')
                        <input
                            id="avatarInput"
                            name="avatar"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                        >
                        <label
                            id="avatarUploadLabel"
                            for="avatarInput"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-gray-800"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_camera</span>
                            <span id="avatarUploadText">Unggah Foto</span>
                        </label>
                    </form>
                </div>
            </div>

            <p class="mt-3 text-xs text-gray-400">
                Format JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.
            </p>

            @error('avatar')
                <p class="mt-2 text-xs font-medium text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </section>

    {{-- Informasi Profil --}}
    <section class="rounded-3xl border border-gray-200/80 bg-white shadow-[0_8px_30px_rgba(15,23,42,0.04)]">
        <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
            <h2 class="text-base font-semibold text-gray-900">Informasi Profil</h2>
            <p class="mt-0.5 text-sm text-gray-500">Perbarui nama lengkap dan alamat email yang digunakan pada akun ini.</p>
        </div>

        <form method="POST" action="{{ route('admin.pengaturan.profile') }}">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2 sm:px-8">
                <div>
                    <label for="profile-name" class="mb-1.5 block text-sm font-medium text-gray-700">Nama Lengkap</label>
                    <input
                        id="profile-name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user?->name) }}"
                        required
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-900 transition-colors focus:border-gray-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-gray-900/10"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile-email" class="mb-1.5 block text-sm font-medium text-gray-700">Email</label>
                    <input
                        id="profile-email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user?->email) }}"
                        required
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3.5 py-2.5 text-sm text-gray-900 transition-colors focus:border-gray-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-gray-900/10"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end rounded-b-3xl border-t border-gray-100 bg-gray-50/50 px-6 py-4 sm:px-8">
                <button
                    type="submit"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-gray-800"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </section>

    {{-- Ubah Kata Sandi --}}
    <section class="rounded-3xl border border-gray-200/80 bg-white shadow-[0_8px_30px_rgba(15,23,42,0.04)]">
        <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
            <h2 class="text-base font-semibold text-gray-900">Ubah Kata Sandi</h2>
            <p class="mt-0.5 text-sm text-gray-500">Gunakan minimal 8 karakter untuk menjaga keamanan akun administrasi.</p>
        </div>

        <form method="POST" action="{{ route('admin.pengaturan.password') }}">
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-5 p-6 sm:px-8">
                <div>
                    <label for="current-password" class="mb-1.5 block text-sm font-medium text-gray-700">Kata Sandi Saat Ini</label>
                    <div class="relative">
                        <input
                            id="current-password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini"
                            required
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 py-2.5 pl-3.5 pr-11 text-sm text-gray-900 transition-colors focus:border-gray-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-gray-900/10"
                        >
                        <button
                            type="button"
                            data-toggle-password="current-password"
                            aria-label="Tampilkan kata sandi"
                            class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-gray-400 transition-colors hover:text-gray-600"
                        >
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="new-password" class="mb-1.5 block text-sm font-medium text-gray-700">Kata Sandi Baru</label>
                        <div class="relative">
                            <input
                                id="new-password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                required
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 py-2.5 pl-3.5 pr-11 text-sm text-gray-900 transition-colors focus:border-gray-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-gray-900/10"
                            >
                            <button
                                type="button"
                                data-toggle-password="new-password"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-gray-400 transition-colors hover:text-gray-600"
                            >
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="confirm-password" class="mb-1.5 block text-sm font-medium text-gray-700">Konfirmasi Kata Sandi Baru</label>
                        <div class="relative">
                            <input
                                id="confirm-password"
                                name="password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                placeholder="Ulangi kata sandi baru"
                                minlength="8"
                                required
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 py-2.5 pl-3.5 pr-11 text-sm text-gray-900 transition-colors focus:border-gray-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-gray-900/10"
                            >
                            <button
                                type="button"
                                data-toggle-password="confirm-password"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-gray-400 transition-colors hover:text-gray-600"
                            >
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end rounded-b-3xl border-t border-gray-100 bg-gray-50/50 px-6 py-4 sm:px-8">
                <button
                    type="submit"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-gray-800"
                >
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const avatarInput = document.getElementById('avatarInput');
    const avatarForm = document.getElementById('avatarUploadForm');
    const avatarPreview = document.getElementById('avatarPreviewImage');
    const avatarInitials = document.getElementById('avatarInitials');
    const avatarUploadText = document.getElementById('avatarUploadText');
    const avatarUploadLabel = document.getElementById('avatarUploadLabel');

    if (avatarInput && avatarForm) {
        avatarInput.addEventListener('change', () => {
            const file = avatarInput.files?.[0];
            if (!file) {
                return;
            }

            if (avatarPreview) {
                avatarPreview.src = URL.createObjectURL(file);
                avatarPreview.classList.remove('hidden');
            }

            if (avatarInitials) {
                avatarInitials.classList.add('hidden');
                avatarInitials.classList.remove('flex');
            }

            if (avatarUploadText) {
                avatarUploadText.textContent = 'Mengunggah...';
            }

            if (avatarUploadLabel) {
                avatarUploadLabel.classList.add('pointer-events-none', 'opacity-70');
            }

            avatarForm.submit();
        });
    }

    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            const icon = button.querySelector('.material-symbols-outlined');

            if (!input) {
                return;
            }

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            if (icon) {
                icon.textContent = isPassword ? 'visibility_off' : 'visibility';
            }

            button.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });
});
</script>
@endpush
