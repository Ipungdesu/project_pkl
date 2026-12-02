<div class="mb-5 flex items-center justify-between gap-3">
    <p class="text-sm text-gray-600" aria-live="polite">
        <span class="font-extrabold text-gray-900" data-career-result-count>{{ $resultCount }}</span>
        hasil ditemukan
    </p>
    @if (isset($filters['tipe']) && $filters['tipe'] !== '')
        <span class="inline-flex items-center rounded-full border border-orange-200 bg-orange-50 px-3 py-1 text-xs font-bold text-orange-700">
            {{ $filters['tipe'] === 'magang' ? 'Magang' : 'Kerja' }}
        </span>
    @endif
</div>

@if ($jobOpenings->isEmpty())
    <div class="rounded-3xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center sm:px-10">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-orange-500">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35m1.35-5.15a7.5 7.5 0 11-15 0 7.5 7.5 0 0115 0z" />
            </svg>
        </div>
        <h3 class="text-xl font-extrabold text-gray-900">Belum ada lowongan yang cocok</h3>
        <p class="mt-2 text-sm text-gray-500">Coba ubah kata kunci atau filter tipe lowongan Anda.</p>
        <a href="{{ route('karir') }}#daftar-lowongan"
            class="mt-5 inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800">
            Lihat Semua Lowongan
        </a>
    </div>
@else
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($jobOpenings as $job)
            <article data-career-job-card data-job-id="{{ $job['id'] }}"
                class="group flex h-full flex-col overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                @if ($job['imageUrl'])
                    <img src="{{ $job['imageUrl'] }}" alt="Gambar {{ $job['judul'] }}"
                        data-career-image data-fallback-class="flex h-44 w-full items-center justify-center bg-gradient-to-br from-orange-50 to-gray-100 text-orange-500"
                        class="h-44 w-full bg-gray-100 object-cover" loading="lazy" decoding="async" width="640" height="352">
                @else
                    <div class="flex h-44 items-center justify-center bg-gradient-to-br from-orange-50 to-gray-100 text-orange-500">
                        <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                @endif
                <div class="flex flex-1 flex-col p-5 sm:p-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full border px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide {{ $job['tipe'] === 'magang' ? 'border-orange-200 bg-orange-50 text-orange-700' : 'border-slate-200 bg-slate-100 text-slate-800' }}">
                            {{ $job['tipe'] === 'magang' ? 'Magang' : 'Kerja' }}
                        </span>
                        @if ($job['isClosed'])
                            <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-[11px] font-extrabold text-rose-700">Ditutup</span>
                        @endif
                        <span data-applied-chip class="hidden"></span>
                    </div>
                    <h3 class="mt-4 text-xl font-extrabold leading-snug text-gray-900 group-hover:text-orange-600">
                        <a href="{{ $job['detailUrl'] }}" class="focus:outline-none focus:ring-2 focus:ring-orange-400">
                            {{ $job['judul'] }}
                        </a>
                    </h3>
                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs font-semibold text-gray-500">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-13a4 4 0 010 8m4 5v-2a4 4 0 00-3-3.87M9 11a4 4 0 100-8 4 4 0 000 8z" />
                            </svg>
                            Kuota {{ $job['kuota'] }} posisi
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14H3V6a2 2 0 012-2z" />
                            </svg>
                            {{ $job['batasFormatted'] }}
                        </span>
                    </div>
                    <a href="{{ $job['detailUrl'] }}"
                        class="mt-auto inline-flex items-center justify-between border-t border-gray-100 pt-5 text-sm font-extrabold text-orange-600 transition hover:text-orange-700">
                        Lihat Detail Lowongan
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </article>
        @endforeach
    </div>
    @if ($jobOpenings->hasPages())
        <div class="mt-8 rounded-2xl border border-gray-100 bg-white px-4 py-3 shadow-sm">
            {{ $jobOpenings->links() }}
        </div>
    @endif
@endif
