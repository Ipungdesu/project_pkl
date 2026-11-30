{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Token CSRF wajib untuk request AJAX / Fetch / Form internal --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Sistem EWF'))</title>

    {{-- Tailwind CSS & Font Inter --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>

    {{-- Slot CSS tambahan untuk halaman internal --}}
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">
    @php($user = auth()->user())

    {{-- ================= HEADER / NAVBAR INTERNAL ================= --}}
    <header class="bg-white/95 backdrop-blur border-b border-orange-100 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
            {{-- Logo & Nama Perusahaan --}}
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/logo_ewf-removebg-preview-1.png') }}" alt="Logo PT Equityworld Futures" class="w-9 h-9 object-contain">
                <div>
                    <span class="font-bold text-gray-900 text-sm tracking-tight block leading-none">PT Equityworld Futures</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-orange-500 mt-1 block">
                        @if($user?->isOperator()) Panel Operator
                        @elseif($user?->isAdmin()) Panel Admin HRD
                        @else Portal Kandidat
                        @endif
                    </span>
                </div>
            </a>

            {{-- Navigasi Utama Berdasarkan Role --}}
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-gray-600">
                
                {{-- 1. MENU KHUSUS KANDIDAT (MAGANG / KARYAWAN) --}}
                @if ($user?->isMagang() || $user?->isKaryawan())
                    <a href="{{ route('dashboard') }}" class="hover:text-orange-600 transition {{ request()->routeIs('dashboard') ? 'text-orange-600 font-bold' : '' }}">Dashboard</a>
                    <a href="{{ route('applicant.profile.edit') }}" class="hover:text-orange-600 transition {{ request()->routeIs('applicant.profile.*') ? 'text-orange-600 font-bold' : '' }}">Profil</a>
                    <a href="{{ route('applicant.jobs.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('applicant.jobs.*') ? 'text-orange-600 font-bold' : '' }}">Lowongan</a>
                    <a href="{{ route('applicant.applications.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('applicant.applications.*') ? 'text-orange-600 font-bold' : '' }}">Lamaran</a>
                @endif

                {{-- 2. MENU KHUSUS OPERATOR (Hanya Overview, Kelola User, & Log Activities) --}}
                @if ($user?->isOperator())
                    <a href="{{ route('operator.dashboard') }}" class="hover:text-orange-600 transition {{ request()->routeIs('operator.dashboard') ? 'text-orange-600 font-bold' : '' }}">
                        Overview
                    </a>
                    {{-- Sesuaikan nama route jika masih memakai operator.admins.index atau sudah diubah ke operator.users.index --}}
                    <a href="{{ route('operator.admins.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('operator.admins.*') || request()->routeIs('operator.users.*') ? 'text-orange-600 font-bold' : '' }}">
                        Kelola Akun User
                    </a>
                    @if(Route::has('operator.logs.index'))
                        <a href="{{ route('operator.logs.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('operator.logs.*') ? 'text-orange-600 font-bold' : '' }}">
                            Log Activities
                        </a>
                    @endif
                @endif

                {{-- 3. MENU KHUSUS ADMIN (Hapus "|| $user?->isOperator()" agar tidak bocor ke Operator) --}}
                @if ($user?->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-600 transition {{ request()->routeIs('admin.dashboard') ? 'text-orange-600 font-bold' : '' }}">Dashboard Admin</a>
                    <a href="{{ route('admin.applications.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('admin.applications.*') ? 'text-orange-600 font-bold' : '' }}">Lamaran</a>
                    <a href="{{ route('admin.jobs.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('admin.jobs.*') ? 'text-orange-600 font-bold' : '' }}">Lowongan</a>
                    <a href="{{ route('admin.employees.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('admin.employees.*') ? 'text-orange-600 font-bold' : '' }}">Karyawan</a>
                    <a href="{{ route('admin.interns.index') }}" class="hover:text-orange-600 transition {{ request()->routeIs('admin.interns.*') ? 'text-orange-600 font-bold' : '' }}">Magang</a>
                @endif

                <span class="text-gray-200">|</span>
                <a href="{{ route('beranda') }}" class="text-gray-500 hover:text-orange-600 transition text-xs">Beranda Web</a>
            </nav>

            {{-- Info Akun & Tombol Logout di Kanan Atas --}}
            <div class="flex items-center gap-4">
                <span class="hidden sm:inline-block text-xs font-semibold text-gray-500">
                    Halo, <strong class="text-gray-800">{{ $user?->name }}</strong>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 px-3.5 py-1.5 rounded-lg text-xs font-bold transition">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- ================= AREA KONTEN UTAMA ================= --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>

    {{-- Footer Internal Sederhana --}}
    <footer class="border-t border-gray-200 bg-white py-4 text-center text-xs text-gray-400">
        &copy; {{ date('Y') }} PT Equityworld Futures — Sistem Informasi Manajemen & Rekrutmen.
    </footer>

    {{-- Slot JS / React Island tambahan untuk halaman internal --}}
    @stack('scripts')
</body>
</html>