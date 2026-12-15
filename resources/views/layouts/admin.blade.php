<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin') - PT Equityworld Futures</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-surface text-gray-900 antialiased font-ewf">
    <div class="h-1.5 w-full bg-gradient-to-r from-ewf-amber via-ewf-orange to-red-600"></div>

    <header class="sticky top-0 z-40 border-b border-gray-100 bg-white/95 shadow-[0_2px_12px_rgba(0,0,0,0.03)] backdrop-blur-md">
        <div class="mx-auto flex min-h-20 max-w-[1920px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('admin.dashboard') }}" class="group flex shrink-0 items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-tr from-ewf-orange-hover via-ewf-orange to-amber-400 p-0.5 shadow-sm transition-transform group-hover:scale-105">
                    <span class="flex h-full w-full items-center justify-center rounded-full bg-white text-ewf-orange">
                        <span class="material-symbols-outlined text-2xl">corporate_fare</span>
                    </span>
                </span>
                <span class="flex flex-col">
                    <span class="text-sm font-bold leading-tight tracking-tight text-gray-900 sm:text-base">EWF Career</span>
                    <span class="text-[11px] font-bold uppercase tracking-widest text-ewf-orange">Panel Admin</span>
                </span>
            </a>

            <nav class="hidden min-w-0 flex-1 flex-wrap items-center gap-1 rounded-full border border-gray-100 bg-gray-50/80 p-1.5 text-xs font-medium 2xl:flex xl:text-sm" aria-label="Navigasi admin">
                <a href="{{ route('admin.dashboard') }}" @class([
                    'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.dashboard'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.dashboard'),
                ])>Dashboard</a>
                <a href="{{ route('admin.calon-nasabah.index') }}" @class([
                    'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.calon-nasabah.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.calon-nasabah.*'),
                ])>Calon Nasabah</a>
                <a href="{{ route('admin.pendaftar.index') }}" @class([
                    'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.pendaftar.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.pendaftar.*'),
                ])>Pendaftar</a>
                <a href="{{ route('admin.applications.index') }}" @class([
                    'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.applications.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.applications.*'),
                ])>Log Lamaran</a>
                <a href="{{ route('admin.jobs.index') }}" @class([
                    'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.jobs.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.jobs.*'),
                ])>Kelola Lowongan</a>
                <details class="group relative">
                    <summary @class([
                        'flex cursor-pointer list-none items-center gap-1 whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                        'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.employees.*', 'admin.interns.*'),
                        'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.employees.*', 'admin.interns.*'),
                    ])>
                        <span>Anggota</span>
                        <span class="material-symbols-outlined text-[18px] transition-transform group-open:rotate-180">expand_more</span>
                    </summary>
                    <div class="absolute left-0 top-full z-50 mt-2 flex min-w-40 flex-col gap-1 rounded-xl border border-gray-100 bg-white p-2 shadow-lg">
                        <a href="{{ route('admin.employees.index') }}" @class([
                            'rounded-lg px-3 py-2 transition-colors',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.employees.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.employees.*'),
                        ])>Karyawan</a>
                        <a href="{{ route('admin.interns.index') }}" @class([
                            'rounded-lg px-3 py-2 transition-colors',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.interns.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.interns.*'),
                        ])>Magang</a>
                    </div>
                </details>
                <a href="{{ route('admin.sertifikat.index') }}" @class([
                    'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.sertifikat.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.sertifikat.*'),
                ])>Sertifikat</a>
                @if (auth()->user()?->isAdmin())
                    <a href="{{ route('admin.documents.index') }}" @class([
                        'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                        'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.documents.*'),
                        'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.documents.*'),
                    ])>Dokumen LoA</a>
                @endif
                <span class="mx-1 font-light text-gray-300">|</span>
                <a href="{{ route('beranda') }}" class="flex whitespace-nowrap items-center gap-1 rounded-full px-3 py-2 text-xs text-gray-500 transition-colors hover:bg-white hover:text-gray-900">
                    <span>Beranda Web</span>
                    <span class="material-symbols-outlined text-[15px]">north_east</span>
                </a>
            </nav>

            @php
                $authUser = auth()->user();
                $adminName = trim((string) ($authUser?->name ?? 'Admin'));
                $adminAvatarUrl = $authUser?->avatarUrl();
                $adminInitials = collect(preg_split('/\s+/', $adminName) ?: [])
                    ->filter()
                    ->take(2)
                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('') ?: 'AD';
            @endphp

            <div class="flex shrink-0 items-center gap-3 sm:gap-4">
                <details class="group relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-full border border-gray-200 bg-white py-1 pl-1.5 pr-3 shadow-sm transition-colors hover:border-ewf-orange/40 hover:bg-orange-50/40" aria-label="Menu profil admin">
                        @if ($adminAvatarUrl)
                            <img src="{{ $adminAvatarUrl }}" alt="Foto profil {{ $adminName }}" class="h-8 w-8 rounded-full object-cover shadow-sm">
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-tr from-ewf-orange to-ewf-amber text-xs font-bold text-white shadow-sm">
                                {{ $adminInitials }}
                            </span>
                        @endif
                        <span class="hidden flex-col text-left sm:flex">
                            <span class="max-w-32 truncate text-xs font-semibold leading-tight text-gray-900">{{ $adminName }}</span>
                            <span class="text-[10px] font-medium uppercase tracking-wider text-gray-500">{{ $authUser?->isOperator() ? 'Operator' : 'Admin' }}</span>
                        </span>
                        <span class="material-symbols-outlined text-[18px] text-gray-500 transition-transform group-open:rotate-180" aria-hidden="true">expand_more</span>
                    </summary>
                    <div class="absolute right-0 top-full z-50 mt-2 w-60 rounded-xl border border-gray-100 bg-white p-2 shadow-lg">
                        <div class="border-b border-gray-100 px-3 py-2">
                            <p class="truncate text-sm font-semibold text-gray-900">{{ $adminName }}</p>
                            @if ($authUser?->email)
                                <p class="truncate text-xs text-gray-500">{{ $authUser->email }}</p>
                            @endif
                        </div>
                        <div class="mt-1 flex flex-col gap-1">
                            <a href="{{ route('admin.pengaturan.index') }}" @class([
                                'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition-colors',
                                'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.pengaturan.*'),
                                'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.pengaturan.*'),
                            ])>
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">settings</span>
                                <span>Pengaturan</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 transition-colors hover:bg-red-50">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </details>
                <details class="relative 2xl:hidden">
                    <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-full border border-gray-200 text-gray-700 hover:bg-gray-50" aria-label="Buka menu navigasi">
                        <span class="material-symbols-outlined">menu</span>
                    </summary>
                    <nav class="absolute right-0 top-12 z-50 flex max-h-[calc(100vh-7rem)] w-64 flex-col gap-1 overflow-y-auto rounded-xl border border-gray-100 bg-white p-2 shadow-lg" aria-label="Navigasi admin mobile">
                        <a href="{{ route('admin.dashboard') }}" @class([
                            'rounded-lg px-3 py-2 text-sm',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.dashboard'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.dashboard'),
                        ])>Dashboard</a>
                        <a href="{{ route('admin.calon-nasabah.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.calon-nasabah.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.calon-nasabah.*'),
                        ])>Calon Nasabah</a>
                        <a href="{{ route('admin.pendaftar.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.pendaftar.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.pendaftar.*'),
                        ])>Pendaftar</a>
                        <a href="{{ route('admin.applications.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.applications.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.applications.*'),
                        ])>Lamaran</a>
                        <a href="{{ route('admin.jobs.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.jobs.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.jobs.*'),
                        ])>Kelola Lowongan</a>
                        <details class="rounded-lg" @if (request()->routeIs('admin.employees.*', 'admin.interns.*')) open @endif>
                            <summary @class([
                                'flex cursor-pointer list-none items-center justify-between rounded-lg px-3 py-2 text-sm transition-colors',
                                'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.employees.*', 'admin.interns.*'),
                                'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.employees.*', 'admin.interns.*'),
                            ])>
                                <span>Anggota</span>
                                <span class="material-symbols-outlined text-[18px]">expand_more</span>
                            </summary>
                            <div class="ml-3 flex flex-col gap-1 border-l border-gray-200 pl-2">
                                <a href="{{ route('admin.employees.index') }}" @class([
                                    'rounded-lg px-3 py-2 text-sm transition-colors',
                                    'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.employees.*'),
                                    'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.employees.*'),
                                ])>Karyawan</a>
                                <a href="{{ route('admin.interns.index') }}" @class([
                                    'rounded-lg px-3 py-2 text-sm transition-colors',
                                    'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.interns.*'),
                                    'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.interns.*'),
                                ])>Magang</a>
                            </div>
                        </details>
                        <a href="{{ route('admin.sertifikat.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.sertifikat.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.sertifikat.*'),
                        ])>Sertifikat</a>
                        @if (auth()->user()?->isAdmin())
                            <a href="{{ route('admin.documents.index') }}" @class([
                                'rounded-lg px-3 py-2 text-sm',
                                'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.documents.*'),
                                'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.documents.*'),
                            ])>Dokumen LoA</a>
                        @endif
                        <a href="{{ route('admin.pengaturan.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm',
                            'bg-orange-50 font-semibold text-ewf-orange' => request()->routeIs('admin.pengaturan.*'),
                            'text-gray-700 hover:bg-orange-50 hover:text-ewf-orange' => ! request()->routeIs('admin.pengaturan.*'),
                        ])>Pengaturan</a>
                        <a href="{{ route('beranda') }}" class="rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-ewf-orange">Beranda Web</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                <span class="material-symbols-outlined text-rose-600">error</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-auto border-t border-gray-200 bg-white py-6">
        <div class="mx-auto max-w-7xl px-4 text-center text-xs text-gray-500 sm:px-6 lg:px-8">
            © {{ date('Y') }} PT Equityworld Futures
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
