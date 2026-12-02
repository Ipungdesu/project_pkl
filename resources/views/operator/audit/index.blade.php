@extends('layouts.operator')

@section('title', 'Audit Trail')

@section('content')
    <div class="flex flex-col gap-6">
        <section class="flex flex-col gap-4 rounded-2xl border border-orange-100 bg-gradient-to-r from-orange-50/80 via-white to-amber-50/50 p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-ewf-orange">Aktivitas sistem</span>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900">Audit Trail</h1>
                <p class="mt-1 text-sm text-gray-600">Riwayat aktivitas berdasarkan catatan sistem.</p>
            </div>
            <a href="{{ route('operator.audit.export', request()->query()) }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-ewf-orange to-ewf-amber px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:shadow-md">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span>Ekspor CSV</span>
            </a>
        </section>

        <section class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5">
            <form method="GET" action="{{ route('operator.audit.index') }}" class="grid grid-cols-1 gap-3 lg:grid-cols-[12rem_14rem_minmax(0,1fr)_auto]">
                <label class="sr-only" for="audit-time">Rentang waktu</label>
                <select id="audit-time" name="time" class="h-10 rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-700 focus:border-ewf-orange focus:bg-white focus:outline-none">
                    <option value="all" @selected($filters['time'] === 'all')>Semua Waktu</option>
                    <option value="1h" @selected($filters['time'] === '1h')>1 Jam Terakhir</option>
                    <option value="today" @selected($filters['time'] === 'today')>Hari Ini</option>
                    <option value="7d" @selected($filters['time'] === '7d')>7 Hari Terakhir</option>
                </select>
                <label class="sr-only" for="audit-category">Kategori</label>
                <select id="audit-category" name="category" class="h-10 rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-700 focus:border-ewf-orange focus:bg-white focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach (['auth' => 'Autentikasi', 'security' => 'Keamanan', 'application' => 'Lamaran', 'document' => 'Dokumen', 'admin' => 'Administrasi'] as $category => $label)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="audit-search">Cari aktivitas, pelaku, atau IP</label>
                <input id="audit-search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Cari aksi, nama/email pelaku, atau alamat IP..." class="h-10 rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-900 placeholder:text-gray-400 focus:border-ewf-orange focus:bg-white focus:outline-none">
                <button type="submit" class="h-10 rounded-lg bg-ewf-orange px-5 text-sm font-semibold text-white transition hover:bg-ewf-orange-hover">Terapkan</button>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50/80 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-5 py-3.5">Waktu</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3.5">Pelaku</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3.5">Modul</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3.5">Aksi</th>
                            <th scope="col" class="min-w-72 px-5 py-3.5">Detail</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3.5">Alamat IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($logs as $log)
                            <tr class="align-top hover:bg-orange-50/20">
                                <td class="whitespace-nowrap px-5 py-4 font-ewf-mono text-xs">
                                    <div class="font-semibold text-gray-900">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ $log->user?->name ?? 'Sistem/Anonim' }}</div>
                                    @if ($log->user)
                                        <div class="mt-0.5 text-xs text-gray-500">{{ ucfirst($log->user->role) }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">{{ $log->category_label }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="rounded-full bg-orange-50 px-2.5 py-1 text-xs font-semibold text-ewf-orange">{{ $log->action_label }}</span>
                                </td>
                                <td class="px-5 py-4 text-xs leading-relaxed text-gray-700">
                                    {{ $log->detail_summary !== '' ? $log->detail_summary : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-ewf-mono text-xs text-gray-600">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500">Tidak ada aktivitas yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="border-t border-gray-100 bg-gray-50/70 px-5 py-4">{{ $logs->links() }}</div>
            @endif
        </section>
    </div>
@endsection
