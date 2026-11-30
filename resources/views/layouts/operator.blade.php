<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Operator') - PT Equityworld Futures</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-surface text-gray-900 antialiased font-ewf">
    <div class="h-1.5 w-full bg-gradient-to-r from-ewf-amber via-ewf-orange to-red-600"></div>
    <header class="sticky top-0 z-40 border-b border-gray-100 bg-white/95 shadow-[0_2px_12px_rgba(0,0,0,0.03)] backdrop-blur-md">
        <div class="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('operator.dashboard') }}" class="group flex shrink-0 items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-tr from-ewf-orange-hover via-ewf-orange to-amber-400 p-0.5 shadow-sm transition-transform group-hover:scale-105">
                    <span class="flex h-full w-full items-center justify-center rounded-full bg-white text-ewf-orange">
                        <span class="material-symbols-outlined text-2xl">corporate_fare</span>
                    </span>
                </span>
                <span class="flex flex-col">
                    <span class="text-sm font-bold leading-tight tracking-tight text-gray-900 sm:text-base">PT Equityworld Futures</span>
                    <span class="text-[11px] font-bold uppercase tracking-widest text-ewf-orange">Panel Operator</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 rounded-full border border-gray-100 bg-gray-50/80 p-1.5 text-sm font-medium md:flex" aria-label="Navigasi operator">
                <a href="{{ route('operator.dashboard') }}" @class([
                    'rounded-full px-4 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('operator.dashboard'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('operator.dashboard'),
                ])>Overview</a>
                <a href="{{ route('operator.users.index') }}" @class([
                    'rounded-full px-4 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('operator.users.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('operator.users.*'),
                ])>Kelola Akun User</a>
                <a href="{{ route('admin.jobs.index') }}" @class([
                    'rounded-full px-4 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('admin.jobs.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('admin.jobs.*'),
                ])>Kelola Lowongan</a>
                <a href="{{ route('operator.audit.index') }}" @class([
                    'flex items-center gap-1.5 rounded-full px-4 py-2 transition-colors',
                    'bg-gradient-to-r from-ewf-orange to-ewf-amber font-semibold text-white shadow-sm' => request()->routeIs('operator.audit.*'),
                    'text-gray-600 hover:text-ewf-orange' => ! request()->routeIs('operator.audit.*'),
                ])>
                    <span class="material-symbols-outlined text-[17px]">security</span>
                    <span>Audit Trail</span>
                </a>
                <span class="mx-1.5 font-light text-gray-300">|</span>
                <a href="{{ route('beranda') }}" class="flex items-center gap-1 rounded-full px-3.5 py-2 text-xs text-gray-500 transition-colors hover:bg-white hover:text-gray-900">
                    <span>Beranda Web</span>
                    <span class="material-symbols-outlined text-[15px]">north_east</span>
                </a>
            </nav>

            <div class="flex items-center gap-3 sm:gap-4">
                <span class="hidden rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 sm:inline-flex">
                    Halo, {{ auth()->user()->name }}
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center gap-1.5 rounded-full border border-red-200 px-3.5 py-1.5 text-xs font-semibold text-red-600 shadow-sm transition-colors hover:bg-red-50 sm:text-sm">
                        <span class="material-symbols-outlined text-[17px]">logout</span>
                        <span>Logout</span>
                    </button>
                </form>
                <details class="relative md:hidden">
                    <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-full border border-gray-200 text-gray-700 hover:bg-gray-50" aria-label="Buka menu navigasi">
                        <span class="material-symbols-outlined">menu</span>
                    </summary>
                    <nav class="absolute right-0 top-12 z-50 flex w-64 flex-col gap-1 rounded-xl border border-gray-100 bg-white p-2 shadow-lg" aria-label="Navigasi operator mobile">
                        <span class="px-3 py-2 text-xs font-semibold text-emerald-800 sm:hidden">Halo, {{ auth()->user()->name }}</span>
                        <a href="{{ route('operator.dashboard') }}" class="rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-ewf-orange">Overview</a>
                        <a href="{{ route('operator.users.index') }}" class="rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-ewf-orange">Kelola Akun User</a>
                        <a href="{{ route('admin.jobs.index') }}" class="rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-ewf-orange">Kelola Lowongan</a>
                        <a href="{{ route('operator.audit.index') }}" class="rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-ewf-orange">Audit Trail</a>
                        <a href="{{ route('beranda') }}" class="rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-ewf-orange">Beranda Web</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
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
