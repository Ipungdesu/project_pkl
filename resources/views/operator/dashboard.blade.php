@extends('layouts.operator')

@section('title', 'Overview Operator')

@section('content')
    <div class="flex flex-col gap-7">
        <section class="flex flex-col gap-4 rounded-2xl border border-orange-100 bg-gradient-to-r from-orange-50/80 via-white to-amber-50/50 p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div>
                <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-ewf-orange">Panel Operator</span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-gray-900 sm:text-3xl">Overview</h1>
                <p class="mt-1 text-sm text-gray-600">Ringkasan operasional sistem dan aktivitas pengguna.</p>
            </div>
            <a href="{{ route('admin.jobs.index') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-ewf-orange to-ewf-amber px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:shadow-md">
                <span class="material-symbols-outlined text-[18px]">work</span>
                <span>Kelola Lowongan</span>
            </a>
        </section>

        <section class="grid grid-cols-1 gap-4 md:grid-cols-3" aria-label="Metrik operator">
            <article class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-orange-100 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Total Pengguna Terdaftar</span>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-100 text-ewf-orange">
                        <span class="material-symbols-outlined text-[22px]">group</span>
                    </span>
                </div>
                <div class="my-3">
                    <div class="text-3xl font-extrabold tracking-tight text-gray-900">{{ number_format($totalUsers, 0, ',', '.') }} <span class="text-sm font-medium text-gray-500">Akun</span></div>
                    <div class="mt-1 flex items-center gap-1 text-xs font-semibold text-ewf-orange">
                        <span class="material-symbols-outlined text-[16px]">trending_up</span>
                        <span>+{{ number_format($newUsersLastSevenDays, 0, ',', '.') }} dalam 7 hari terakhir</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-x-3 gap-y-1 border-t border-gray-100 pt-2.5 text-xs text-gray-500">
                    <span>Operator <strong class="text-gray-800">{{ number_format($userRoleCounts['operator'] ?? 0, 0, ',', '.') }}</strong></span>
                    <span>Admin <strong class="text-gray-800">{{ number_format($userRoleCounts['admin'] ?? 0, 0, ',', '.') }}</strong></span>
                    <span>Magang <strong class="text-gray-800">{{ number_format($userRoleCounts['magang'] ?? 0, 0, ',', '.') }}</strong></span>
                    <span>Karyawan <strong class="text-gray-800">{{ number_format($userRoleCounts['karyawan'] ?? 0, 0, ',', '.') }}</strong></span>
                </div>
                <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-600 via-ewf-orange to-amber-500"></div>
            </article>

            <article class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-amber-100 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Login Berhasil Hari Ini</span>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                        <span class="material-symbols-outlined text-[22px]">login</span>
                    </span>
                </div>
                <div class="my-3">
                    <div class="text-3xl font-extrabold tracking-tight text-gray-900">{{ number_format($successfulLoginsToday, 0, ',', '.') }} <span class="text-sm font-medium text-gray-500">Login</span></div>
                    <p class="mt-1 text-xs text-gray-500">Berdasarkan activity log autentikasi hari ini.</p>
                </div>
                <div class="border-t border-gray-100 pt-2.5 text-xs text-gray-500">Rentang waktu Asia/Jakarta</div>
                <div class="absolute bottom-0 left-0 right-0 h-1 bg-amber-500"></div>
            </article>

            <article class="relative flex flex-col justify-between overflow-hidden rounded-xl border border-orange-100 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Kejadian Keamanan Hari Ini</span>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-100 text-ewf-orange">
                        <span class="material-symbols-outlined text-[22px]">shield</span>
                    </span>
                </div>
                <div class="my-3">
                    <div class="text-3xl font-extrabold tracking-tight text-gray-900">{{ number_format($securityEventsToday, 0, ',', '.') }} <span class="text-sm font-medium text-gray-500">Kejadian</span></div>
                    <p class="mt-1 text-xs text-gray-500">Login gagal, lockout, dan OTP gagal.</p>
                </div>
                <div class="border-t border-gray-100 pt-2.5 text-xs text-gray-500">Rentang waktu Asia/Jakarta</div>
                <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-500 to-orange-600"></div>
            </article>
        </section>

        <section class="grid grid-cols-1 gap-4 md:grid-cols-3" aria-label="Status aplikasi">
            <article class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Lamaran Menunggu Review</span>
                    <span class="material-symbols-outlined text-ewf-orange">assignment</span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-gray-900">{{ number_format($pendingApplications, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-gray-500">Status lamaran: submitted.</p>
            </article>

            <article class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Lowongan Aktif</span>
                    <span class="material-symbols-outlined text-ewf-orange">work</span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-gray-900">{{ number_format($activeJobOpenings, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-gray-500">Lowongan aktif yang belum melewati deadline.</p>
            </article>

            <article class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Status ETL Terakhir</span>
                    <span class="material-symbols-outlined text-ewf-orange">sync</span>
                </div>
                @if ($latestEtlRun)
                    <p class="mt-3 text-2xl font-extrabold capitalize text-gray-900">{{ $latestEtlRun->status }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        Mulai {{ $latestEtlRun->started_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }} WIB
                        · {{ number_format($latestEtlRun->rows_loaded, 0, ',', '.') }} baris
                    </p>
                @else
                    <p class="mt-3 text-lg font-bold text-gray-900">Belum ada proses ETL</p>
                    <p class="mt-1 text-xs text-gray-500">Belum ada catatan pada etl_runs.</p>
                @endif
            </article>
        </section>
    </div>
@endsection
