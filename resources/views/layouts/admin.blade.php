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

    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "ewf-orange": "#fa520f",
                        "ewf-orange-hover": "#e04505",
                        "ewf-amber": "#ff8b00",
                        "ewf-dark": "#111827",
                        "ewf-slate": "#4b5563",
                        "ewf-gray": "#6b7280",
                        "background": "#fcf9f8",
                        "slate": "#4a4a4a",
                        "charcoal": "#2c2c2c",
                        "sunshine-500": "#ffb83e",
                        "cream-deeper": "#fff0c2",
                        "on-surface": "#1b1b1c",
                        "secondary-fixed-dim": "#ffba45",
                        "on-secondary-fixed": "#281800",
                        "surface-variant": "#e5e2e1",
                        "hairline": "#e5e5e5",
                        "surface-container-lowest": "#ffffff",
                        "yellow-saturated": "#ffd900",
                        "cream-light": "#fffaeb",
                        "canvas": "#ffffff",
                        "inverse-surface": "#303030",
                        "surface": "#f8f9fa",
                        "footer-cream": "#fff8e0",
                        "surface-cream": "#fff8e0",
                        "on-surface-variant": "#5c4038",
                        "surface-code": "#1c1c1e",
                        "on-tertiary": "#ffffff",
                        "surface-tint": "#ad3300",
                        "error": "#ba1a1a",
                        "block-5": "#ffe295",
                        "tertiary-fixed-dim": "#e7c400",
                        "primary-deep": "#cc3a05",
                        "muted": "#a8a8a8",
                        "secondary-container": "#fdb73d",
                        "sunshine-300": "#ffd06a",
                        "surface-container-highest": "#e5e2e1",
                        "primary-fixed-dim": "#ffb59e",
                        "surface-container-low": "#f6f3f2",
                        "tertiary-container": "#c8aa00",
                        "primary-container": "#d34000",
                        "tertiary-fixed": "#ffe165",
                        "ink": "#1f1f1f",
                        "surface-container-high": "#eae7e7",
                        "outline-variant": "#e5beb3",
                        "sunshine-800": "#ff8105",
                        "on-secondary": "#ffffff",
                        "on-tertiary-container": "#4b3f00",
                        "surface-bright": "#fcf9f8",
                        "on-primary-container": "#fffbff",
                        "stone": "#8a8a8a",
                        "sunshine-700": "#ffa110",
                        "on-primary": "#ffffff",
                        "block-7": "#ff8105",
                        "on-tertiary-fixed": "#221b00",
                        "beige-deep": "#e6d5a8",
                        "on-tertiary-fixed-variant": "#544600",
                        "inverse-on-surface": "#f3f0ef",
                        "surface-container": "#f0eded",
                        "sunshine-900": "#ff8a00",
                        "hairline-soft": "#ededed",
                        "surface-dim": "#dcd9d9",
                        "on-error-container": "#93000a",
                        "error-container": "#ffdad6",
                        "on-cream": "#1f1f1f",
                        "secondary": "#805600",
                        "primary": "#a93100",
                        "on-error": "#ffffff",
                        "block-6": "#ffd900",
                        "steel": "#6a6a6a",
                        "on-secondary-container": "#6e4900",
                        "outline": "#907066",
                        "hairline-strong": "#c7c7c7",
                        "on-background": "#1b1b1c",
                        "on-dark-muted": "#a8a8a8",
                        "link": "#fa520f",
                        "on-secondary-fixed-variant": "#614000",
                        "primary-fixed": "#ffdbd0",
                        "ink-tint": "#3d3d3d",
                        "inverse-primary": "#ffb59e",
                        "tertiary": "#6f5d00",
                        "on-primary-fixed-variant": "#842500",
                        "cream": "#fff8e0",
                        "on-dark": "#ffffff",
                        "on-primary-fixed": "#3a0b00",
                        "secondary-fixed": "#ffddb0",
                        "surface-cream-soft": "#fffaeb"
                    },
                    spacing: {
                        "space-xs": "0.5rem", "space-xxxl": "2.5rem", "margin-mobile": "1rem", "space-md": "1rem", "space-xxl": "2rem",
                        "margin": "2.5rem", "space-sm": "0.75rem", "gutter": "1.5rem", "space-xxs": "0.25rem", "gutter-mobile": "1rem",
                        "space-xl": "1.5rem", "space-lg": "1.25rem"
                    },
                    fontFamily: {
                        "ewf": ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        "ewf-mono": ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                        "heading-1-mobile": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "heading-3": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "subtitle": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "heading-1": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "caption": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "body-sm": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "code-md": ['"JetBrains Mono"', 'monospace'],
                        "hero-display-mobile": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "caption-bold": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "stat-display": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "heading-2": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "body-md-medium": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "heading-4": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "body-sm-medium": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "display-lg": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "display-lg-mobile": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "button-md": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "hero-display": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "micro": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "heading-5": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "micro-uppercase": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        "body-md": ['"Plus Jakarta Sans"', 'Inter', 'sans-serif']
                    },
                    fontSize: {
                        "heading-1-mobile": ["28px", { "lineHeight": "1.20", "fontWeight": "700" }],
                        "heading-3": ["24px", { "lineHeight": "1.25", "fontWeight": "600" }],
                        "subtitle": ["16px", { "lineHeight": "1.50", "fontWeight": "400" }],
                        "heading-1": ["36px", { "lineHeight": "1.15", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "caption": ["13px", { "lineHeight": "1.40", "fontWeight": "400" }],
                        "body-sm": ["14px", { "lineHeight": "1.50", "fontWeight": "400" }],
                        "code-md": ["13px", { "lineHeight": "1.50", "fontWeight": "500" }],
                        "hero-display-mobile": ["36px", { "lineHeight": "1.10", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "caption-bold": ["13px", { "lineHeight": "1.40", "fontWeight": "600" }],
                        "stat-display": ["42px", { "lineHeight": "1.10", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "heading-2": ["28px", { "lineHeight": "1.20", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "body-md-medium": ["15px", { "lineHeight": "1.55", "fontWeight": "500" }],
                        "heading-4": ["20px", { "lineHeight": "1.30", "fontWeight": "600" }],
                        "body-sm-medium": ["14px", { "lineHeight": "1.50", "fontWeight": "500" }],
                        "display-lg": ["48px", { "lineHeight": "1.10", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "display-lg-mobile": ["32px", { "lineHeight": "1.15", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "button-md": ["14px", { "lineHeight": "1.30", "fontWeight": "600" }],
                        "hero-display": ["64px", { "lineHeight": "1.05", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "micro": ["12px", { "lineHeight": "1.40", "fontWeight": "500" }],
                        "heading-5": ["17px", { "lineHeight": "1.40", "fontWeight": "600" }],
                        "micro-uppercase": ["11px", { "lineHeight": "1.40", "letterSpacing": "0.08em", "fontWeight": "700" }],
                        "body-md": ["15px", { "lineHeight": "1.55", "fontWeight": "400" }]
                    }
                }
            }
        };
    </script>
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
                <a href="{{ route('admin.pengaturan.index') }}" @class([
                    'whitespace-nowrap rounded-full px-3.5 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.pengaturan.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.pengaturan.*'),
                ])>Pengaturan</a>
                <span class="mx-1 font-light text-gray-300">|</span>
                <a href="{{ route('beranda') }}" class="flex whitespace-nowrap items-center gap-1 rounded-full px-3 py-2 text-xs text-gray-500 transition-colors hover:bg-white hover:text-gray-900">
                    <span>Beranda Web</span>
                    <span class="material-symbols-outlined text-[15px]">north_east</span>
                </a>
            </nav>

            <div class="flex shrink-0 items-center gap-3 sm:gap-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center gap-1.5 rounded-full border border-red-200 px-3.5 py-1.5 text-xs font-semibold text-red-600 shadow-sm transition-colors hover:bg-red-50 sm:text-sm">
                        <span class="material-symbols-outlined text-[17px]">logout</span>
                        <span>Logout</span>
                    </button>
                </form>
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
