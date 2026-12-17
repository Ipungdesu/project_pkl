@extends('layouts.admin')

@section('title', 'Manajemen & Penerbitan Sertifikat Peserta Magang')

@section('content')
<div class="flex flex-col w-full">
    <div class="relative w-full pt-space-sm pb-space-xxl overflow-hidden">
        <div class="flex flex-col gap-space-xl relative z-10">
            <!-- Module Header -->
            <section class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-lg pb-space-md">
                <div class="flex flex-col max-w-3xl">
                    <div class="flex items-center gap-space-xs mb-space-xs">
                        <span class="inline-flex items-center gap-1.5 px-space-xs py-0.5 rounded-full bg-cream-deeper font-micro-uppercase text-micro-uppercase text-on-secondary-fixed tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-link animate-pulse"></span>
                            DIREKTORAT TALENTA &amp; KEPATUHAN
                        </span>
                        <span class="font-caption text-caption text-stone">•</span>
                        <span class="font-code-md text-caption text-stone">REV {{ date('Y') }}</span>
                    </div>
                    <h1 class="font-heading-2 text-heading-2 text-on-surface font-semibold tracking-tight">
                        Manajemen &amp; Penerbitan Sertifikat Peserta Magang
                    </h1>
                    <p class="font-body-md text-body-md text-slate mt-space-xs leading-relaxed max-w-2xl">
                        Pantau masa magang peserta, kelola pengajuan sertifikat, dan terbitkan e-sertifikat resmi PT Equityworld Futures secara terintegrasi.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-space-sm shrink-0">
                    @if (auth()->user()?->isAdmin())
                        <a href="{{ route('admin.documents.index') }}" class="no-underline inline-flex items-center gap-space-xs px-space-md h-11 rounded-lg bg-surface-container-lowest text-on-surface font-button-md text-button-md shadow-sm hover:bg-cream-light transition-all border border-gray-200">
                            <span class="material-symbols-outlined text-[18px] text-link" aria-hidden="true">description</span>
                            <span>Dokumen LoA</span>
                        </a>
                    @endif
                    <a href="{{ route('admin.sertifikat.export', ['tab' => $statusTab, 'search' => $search, 'duration' => $duration]) }}" class="no-underline inline-flex items-center gap-space-xs px-space-md h-11 rounded-lg bg-surface-container-lowest text-on-surface font-button-md text-button-md shadow-sm hover:bg-cream-light transition-all">
                        <span class="material-symbols-outlined text-[18px] text-stone">download</span>
                        <span>Unduh Rekap (CSV)</span>
                    </a>
                    <button onclick="document.getElementById('templateModal').showModal()" class="inline-flex items-center gap-space-xs px-space-md h-11 rounded-lg bg-surface-container-lowest text-on-surface font-button-md text-button-md shadow-sm hover:bg-cream-light transition-all border border-gray-200 cursor-pointer" type="button">
                        <span class="material-symbols-outlined text-[18px] text-link">style</span>
                        <span>Kelola Template ({{ $templates->count() + 1 }})</span>
                    </button>
                    <button onclick="document.getElementById('createCertificateModal').showModal()" class="inline-flex items-center gap-space-xs px-space-md h-11 rounded-lg bg-link text-canvas font-button-md text-button-md shadow-md shadow-link/20 hover:bg-primary-deep transition-all border-0 cursor-pointer" type="button">
                        <span class="material-symbols-outlined text-[18px]">add_circle</span>
                        <span>Buat Sertifikat Baru</span>
                    </button>
                </div>
            </section>

            <!-- Metric Cards (4 Bento Stats) -->
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
                <!-- Stat 1 -->
                <div class="p-space-lg rounded-xl bg-surface-container-lowest shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                    <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-sunshine-700 to-link"></div>
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone tracking-wider">TOTAL TERBIT RESMI</span>
                        <span class="material-symbols-outlined text-stone group-hover:text-link transition-colors text-[20px]">verified</span>
                    </div>
                    <div class="mt-space-sm flex items-baseline gap-space-xs">
                        <span class="font-stat-display text-stat-display text-on-surface tracking-tight font-serif">{{ number_format($metrics['total_terbit']) }}</span>
                        <span class="font-caption-bold text-caption-bold text-secondary font-medium">{{ $metrics['terbit_month'] }}</span>
                    </div>
                    <p class="font-caption text-caption text-slate mt-space-xs line-clamp-1">
                        Sertifikat digital berstatus resmi
                    </p>
                </div>

                <!-- Stat 2 -->
                <div class="p-space-lg rounded-xl bg-surface-cream-soft shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                    <div class="absolute top-0 left-0 right-0 h-1 bg-link"></div>
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-on-secondary-fixed tracking-wider">SIAP DITERBITKAN</span>
                        <span class="w-2 h-2 rounded-full bg-link"></span>
                    </div>
                    <div class="mt-space-sm flex items-baseline gap-space-xs">
                        <span class="font-stat-display text-stat-display text-link tracking-tight font-serif">{{ number_format($metrics['siap_terbit']) }}</span>
                        <span class="font-caption-bold text-caption-bold text-on-surface-variant font-medium">Menunggu</span>
                    </div>
                    <p class="font-caption text-caption text-on-surface-variant mt-space-xs line-clamp-1">
                        Menunggu persetujuan &amp; penomoran HR
                    </p>
                </div>

                <!-- Stat 3 -->
                <div class="p-space-lg rounded-xl bg-surface-container-lowest shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                    <div class="absolute top-0 left-0 right-0 h-1 bg-sunshine-500"></div>
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone tracking-wider">MAGANG AKTIF</span>
                        <span class="material-symbols-outlined text-stone group-hover:text-sunshine-700 transition-colors text-[20px]">timelapse</span>
                    </div>
                    <div class="mt-space-sm flex items-baseline gap-space-xs">
                        <span class="font-stat-display text-stat-display text-on-surface tracking-tight font-serif">{{ number_format($metrics['sedang_berjalan']) }}</span>
                        <span class="font-caption-bold text-caption-bold text-stone font-medium">Aktif</span>
                    </div>
                    <p class="font-caption text-caption text-slate mt-space-xs line-clamp-1">
                        Peserta magang sedang berjalan
                    </p>
                </div>

                <!-- Stat 4 -->
                <div class="p-space-lg rounded-xl bg-surface-container-lowest shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                    <div class="absolute top-0 left-0 right-0 h-1 bg-tertiary-fixed-dim"></div>
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone tracking-wider">TINGKAT PENYELESAIAN</span>
                        <span class="material-symbols-outlined text-stone group-hover:text-tertiary transition-colors text-[20px]">workspace_premium</span>
                    </div>
                    <div class="mt-space-sm flex items-baseline gap-space-xs">
                        <span class="font-stat-display text-stat-display text-on-surface tracking-tight font-serif">{{ $metrics['kelulusan_rate'] }}</span>
                        <span class="font-caption-bold text-caption-bold text-secondary font-medium">{{ number_format($metrics['total_placements']) }} Penempatan</span>
                    </div>
                    <p class="font-caption text-caption text-slate mt-space-xs line-clamp-1">
                        Rasio peserta magang berstatus selesai
                    </p>
                </div>
            </section>

            @if ($metrics['siap_terbit'] > 0)
                <!-- Alert Banner Kelulusan -->
                <section class="rounded-xl bg-gradient-to-r from-cream to-cream-light p-space-lg shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-space-md">
                    <div class="flex items-start sm:items-center gap-space-md">
                        <div class="w-12 h-12 rounded-xl bg-link/10 text-link flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[26px]">verified_user</span>
                        </div>
                        <div class="flex flex-col">
                            <div class="flex items-center gap-space-xs">
                                <span class="font-heading-5 text-heading-5 text-on-surface font-semibold">
                                    {{ number_format($metrics['siap_terbit']) }} Sertifikat Siap Diterbitkan
                                </span>
                                <span class="hidden sm:inline-block px-2 py-0.5 rounded-full bg-link text-canvas font-micro-uppercase text-micro-uppercase">Prioritas</span>
                            </div>
                            <p class="font-body-sm text-body-sm text-slate mt-0.5">
                                Pengajuan sertifikat telah masuk dan siap diberikan nomor sertifikat resmi PT Equityworld Futures.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-space-sm shrink-0 self-end md:self-auto">
                        <a href="{{ route('admin.sertifikat.index', ['tab' => 'siap']) }}" class="no-underline px-space-md py-space-xs rounded-lg bg-surface-container-lowest text-on-surface font-button-md text-button-md shadow-sm hover:bg-cream-deeper transition-colors">
                            Tinjau Daftar
                        </a>
                        <form method="POST" action="{{ route('admin.sertifikat.issue-all') }}" class="inline">
                            @csrf
                            <button class="px-space-md py-space-xs rounded-lg bg-link text-canvas font-button-md text-button-md shadow-sm hover:bg-primary-deep transition-colors inline-flex items-center gap-1.5 border-0 cursor-pointer" type="submit">
                                <span class="material-symbols-outlined text-[16px]">send</span>
                                <span>Terbitkan Semua ({{ $metrics['siap_terbit'] }})</span>
                            </button>
                        </form>
                    </div>
                </section>
            @endif

            <!-- Content Management Container: Tabs + Filter + Table -->
            <section class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
                <!-- Control Header & Tabs -->
                <div class="p-space-lg bg-canvas flex flex-col gap-space-md">
                    <!-- Status Tabs -->
                    <div class="flex items-center justify-between flex-wrap gap-space-sm pb-space-sm">
                        <div class="flex items-center gap-space-xs overflow-x-auto pb-1 max-w-full">
                            <a href="{{ route('admin.sertifikat.index', ['tab' => 'semua', 'search' => $search, 'duration' => $duration]) }}" class="no-underline px-space-md py-space-xs rounded-lg font-body-sm-medium text-body-sm-medium {{ $statusTab === 'semua' ? 'bg-link text-canvas shadow-sm' : 'text-slate hover:bg-surface-container' }} transition-colors shrink-0">
                                Semua <span class="ml-1 {{ $statusTab === 'semua' ? 'text-canvas/90 font-bold' : 'text-stone font-mono' }} text-[12px]">({{ $counts['semua'] }})</span>
                            </a>
                            <a href="{{ route('admin.sertifikat.index', ['tab' => 'siap', 'search' => $search, 'duration' => $duration]) }}" class="no-underline px-space-md py-space-xs rounded-lg font-body-sm-medium text-body-sm-medium {{ $statusTab === 'siap' ? 'bg-link text-canvas shadow-sm' : 'text-slate hover:bg-surface-container' }} transition-colors shrink-0">
                                Siap Diterbitkan <span class="ml-1 {{ $statusTab === 'siap' ? 'text-canvas/90 font-bold' : 'text-stone font-mono' }} text-[12px]">({{ $counts['siap'] }})</span>
                            </a>
                            <a href="{{ route('admin.sertifikat.index', ['tab' => 'terbit', 'search' => $search, 'duration' => $duration]) }}" class="no-underline px-space-md py-space-xs rounded-lg font-body-sm-medium text-body-sm-medium {{ $statusTab === 'terbit' ? 'bg-link text-canvas shadow-sm' : 'text-slate hover:bg-surface-container' }} transition-colors shrink-0">
                                Sudah Diterbitkan <span class="ml-1 {{ $statusTab === 'terbit' ? 'text-canvas/90 font-bold' : 'text-stone font-mono' }} text-[12px]">({{ $counts['terbit'] }})</span>
                            </a>
                            <a href="{{ route('admin.sertifikat.index', ['tab' => 'revoked', 'search' => $search, 'duration' => $duration]) }}" class="no-underline px-space-md py-space-xs rounded-lg font-body-sm-medium text-body-sm-medium {{ $statusTab === 'revoked' ? 'bg-link text-canvas shadow-sm' : 'text-slate hover:bg-surface-container' }} transition-colors shrink-0">
                                Dicabut <span class="ml-1 {{ $statusTab === 'revoked' ? 'text-canvas/90 font-bold' : 'text-stone font-mono' }} text-[12px]">({{ $counts['revoked'] }})</span>
                            </a>
                        </div>
                        <div class="flex items-center gap-space-xs">
                            <a href="{{ route('admin.sertifikat.export', ['tab' => $statusTab, 'search' => $search, 'duration' => $duration]) }}" class="p-space-xs rounded-lg bg-surface hover:bg-surface-container text-stone hover:text-on-surface transition-colors no-underline inline-flex" title="Export CSV">
                                <span class="material-symbols-outlined text-[18px]">table_view</span>
                            </a>
                            <a href="{{ route('admin.sertifikat.index') }}" class="p-space-xs rounded-lg bg-surface hover:bg-surface-container text-stone hover:text-on-surface transition-colors no-underline inline-flex" title="Refresh Data">
                                <span class="material-symbols-outlined text-[18px]">sync</span>
                            </a>
                        </div>
                    </div>

                    <!-- Search & Secondary Filters -->
                    <form method="GET" action="{{ route('admin.sertifikat.index') }}" class="flex flex-col md:flex-row items-center justify-between gap-space-md pt-space-xs">
                        <input type="hidden" name="tab" value="{{ $statusTab }}">
                        <div class="w-full md:max-w-md h-10 bg-surface rounded-lg px-space-md flex items-center gap-space-sm">
                            <span class="material-symbols-outlined text-stone text-[18px]">search</span>
                            <input name="search" value="{{ $search }}" class="w-full bg-transparent font-body-sm text-body-sm text-on-surface placeholder:text-muted focus:outline-none" placeholder="Cari nama peserta, NIM, nomor sertifikat, kampus..." type="text">
                        </div>
                        <div class="flex items-center gap-space-sm w-full md:w-auto justify-end">
                            <div class="flex items-center gap-2">
                                <span class="font-caption text-caption text-stone">Durasi:</span>
                                <select name="duration" onchange="this.form.submit()" class="h-10 bg-surface rounded-lg px-space-sm font-body-sm text-body-sm text-on-surface focus:outline-none border-0">
                                    <option value="all" @selected($duration === 'all')>Semua Periode</option>
                                    <option value="3" @selected($duration === '3')>≤ 3 Bulan (Intensif)</option>
                                    <option value="6" @selected($duration === '6')>&gt; 3 Bulan (Reguler)</option>
                                </select>
                            </div>
                            <button class="h-10 px-space-md rounded-lg bg-link text-canvas font-body-sm text-body-sm font-semibold flex items-center gap-1 transition-colors border-0 cursor-pointer hover:bg-primary-deep" type="submit">
                                <span>Filter</span>
                            </button>
                            <a href="{{ route('admin.sertifikat.index', ['tab' => $statusTab]) }}" class="no-underline h-10 px-space-sm rounded-lg bg-surface text-stone hover:text-on-surface font-body-sm text-body-sm flex items-center gap-1 transition-colors">
                                <span class="material-symbols-outlined text-[16px]">filter_alt_off</span>
                                <span>Reset</span>
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Table View -->
                <div class="w-full overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface text-stone font-micro-uppercase text-micro-uppercase tracking-wider">
                                <th class="py-space-sm px-space-lg font-semibold">NAMA PESERTA &amp; NIM</th>
                                <th class="py-space-sm px-space-md font-semibold">KAMPUS &amp; DIVISI</th>
                                <th class="py-space-sm px-space-md font-semibold">DURASI &amp; PROGRESS</th>
                                <th class="py-space-sm px-space-md font-semibold">PEMBIMBING</th>
                                <th class="py-space-sm px-space-md font-semibold">NO. SERTIFIKAT DIGITAL</th>
                                <th class="py-space-sm px-space-md font-semibold">STATUS</th>
                                <th class="py-space-sm px-space-lg text-right font-semibold">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline-soft font-body-sm text-body-sm text-on-surface">
                            @forelse ($certificates as $cert)
                                @php
                                    $placement = $cert->placement;
                                    $applicant = $placement?->application?->applicant;
                                    $profile = $applicant?->profile;
                                    $internDetail = $applicant?->internDetail;
                                    $name = $profile?->full_name ?? $applicant?->name ?? 'Peserta Magang';
                                    $initials = collect(explode(' ', trim($name)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('') ?: 'PM';
                                    $nim = $internDetail?->student_id_number ?? '-';
                                    $university = $internDetail?->university ?? '-';
                                    $division = $placement?->division ?: ($placement?->application?->jobOpening?->title ?: 'Belum ditentukan');
                                    $mentor = $placement?->mentor_name ?? 'Belum ditentukan';
                                    $startDate = $placement?->start_date;
                                    $endDate = $placement?->end_date;

                                    if ($startDate && $endDate) {
                                        $totalDays = max(1, $startDate->diffInDays($endDate));
                                        $elapsedDays = max(0, min($totalDays, $startDate->diffInDays(now(), false)));
                                        $progressPct = $cert->status === 'issued' || $placement?->status === 'completed'
                                            ? 100
                                            : (int) round(($elapsedDays / $totalDays) * 100);
                                        $durationLabel = $startDate->format('d M Y').' - '.$endDate->format('d M Y');
                                    } else {
                                        $progressPct = $cert->status === 'issued' ? 100 : 0;
                                        $durationLabel = 'Jadwal belum diisi';
                                    }
                                @endphp
                                <tr class="hover:bg-cream-light/60 transition-colors group">
                                    <td class="py-space-md px-space-lg">
                                        <div class="flex items-center gap-space-sm">
                                            <div class="w-9 h-9 rounded-full bg-cream-deeper text-secondary flex items-center justify-center font-serif text-[15px] font-bold shrink-0">
                                                {{ $initials }}
                                            </div>
                                            <div class="flex flex-col min-w-0">
                                                <span class="font-body-md-medium text-body-md-medium text-on-surface group-hover:text-link transition-colors">
                                                    {{ $name }}
                                                </span>
                                                <span class="font-code-md text-caption text-stone">
                                                    NIM: {{ $nim }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-space-md px-space-md">
                                        <div class="flex flex-col">
                                            <span class="font-body-sm-medium text-body-sm-medium text-on-surface">
                                                {{ $university }}
                                            </span>
                                            <span class="font-caption text-caption text-stone">
                                                {{ $division }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-space-md px-space-md">
                                        <div class="flex flex-col gap-1 w-44">
                                            <div class="flex items-center justify-between text-caption font-code-md gap-2">
                                                <span class="text-on-surface font-medium truncate">{{ $durationLabel }}</span>
                                                <span class="text-link font-semibold shrink-0">{{ $progressPct }}%</span>
                                            </div>
                                            <div class="w-full h-1.5 rounded-full bg-surface-container overflow-hidden">
                                                <div class="h-full bg-link rounded-full" style="width: {{ $progressPct }}%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-space-md px-space-md">
                                        <div class="flex flex-col">
                                            <span class="font-body-sm-medium text-body-sm-medium text-on-surface truncate max-w-[180px]" title="{{ $mentor }}">
                                                {{ $mentor }}
                                            </span>
                                            <span class="font-caption text-caption text-stone">
                                                Status Magang: {{ ucfirst($placement?->status ?? '-') }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-space-md px-space-md">
                                        <div class="flex flex-col gap-1">
                                            <span class="font-code-md text-caption px-2 py-1 rounded bg-cream-deeper text-secondary font-medium w-fit">
                                                {{ $cert->doc_number ?? 'Draft #'.$cert->id }}
                                            </span>
                                            <span class="font-caption text-[11px] text-stone">
                                                Template: {{ $cert->template?->name ?? 'Default EWF' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-space-md px-space-md">
                                        @if ($cert->status === 'issued')
                                            <span class="inline-flex items-center gap-1.5 px-space-xs py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-caption-bold text-caption">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                Diterbitkan
                                            </span>
                                        @elseif ($cert->status === 'revoked')
                                            <span class="inline-flex items-center gap-1.5 px-space-xs py-0.5 rounded-full bg-rose-50 text-rose-700 font-caption-bold text-caption">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                                Dicabut
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-space-xs py-0.5 rounded-full bg-cream text-secondary font-caption-bold text-caption">
                                                <span class="w-1.5 h-1.5 rounded-full bg-link"></span>
                                                Siap Terbit
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-space-md px-space-lg text-right">
                                        <div class="inline-flex items-center gap-1">
                                            @if ($cert->status === 'requested')
                                                <form method="POST" action="{{ route('admin.sertifikat.issue', $cert) }}" class="inline">
                                                    @csrf
                                                    <button class="p-1.5 rounded hover:bg-cream-deeper text-link hover:text-primary-deep transition-colors border-0 bg-transparent cursor-pointer" title="Terbitkan Sekarang" type="submit">
                                                        <span class="material-symbols-outlined text-[18px]">verified</span>
                                                    </button>
                                                </form>
                                            @endif
                                            <a href="{{ route('admin.sertifikat.print', $cert) }}" target="_blank" rel="noopener" class="p-1.5 rounded hover:bg-surface text-stone hover:text-on-surface transition-colors no-underline inline-flex" title="Cetak / Unduh Sertifikat PDF">
                                                <span class="material-symbols-outlined text-[18px]">download</span>
                                            </a>
                                            @if ($placement)
                                                <a href="{{ route('admin.interns.edit', $placement) }}" class="p-1.5 rounded hover:bg-surface text-stone hover:text-on-surface transition-colors no-underline inline-flex" title="Ubah Penempatan Magang">
                                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 px-space-lg text-center">
                                        <div class="flex flex-col items-center gap-2 text-stone">
                                            <span class="material-symbols-outlined text-4xl text-muted">workspace_premium</span>
                                            <p class="font-body-md-medium text-on-surface">Belum ada data sertifikat yang ditemukan.</p>
                                            <p class="font-caption text-caption max-w-md">
                                                Klik tombol <strong>Buat Sertifikat Baru</strong> untuk mengajukan atau menerbitkan sertifikat dari peserta magang yang terdaftar.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination & Summary -->
                <div class="px-space-lg py-space-md bg-canvas flex flex-col sm:flex-row items-center justify-between gap-space-sm border-t border-hairline-soft">
                    <span class="font-body-sm text-body-sm text-stone">
                        @if ($certificates->total() > 0)
                            Menampilkan <span class="font-medium text-on-surface">{{ $certificates->firstItem() }} - {{ $certificates->lastItem() }}</span> dari <span class="font-medium text-on-surface">{{ $certificates->total() }}</span> sertifikat
                        @else
                            Menampilkan 0 sertifikat
                        @endif
                    </span>
                    <div>
                        {{ $certificates->links() }}
                    </div>
                </div>
            </section>

            <!-- Bottom Regulatory Note -->
            <section class="rounded-xl bg-surface-container-low p-space-md flex flex-col md:flex-row items-center justify-between gap-space-md text-stone">
                <div class="flex items-center gap-space-sm">
                    <span class="material-symbols-outlined text-secondary text-[22px]">policy</span>
                    <p class="font-caption text-caption leading-relaxed">
                        <strong class="text-on-surface font-medium">Standar Kepatuhan Regulasi &amp; Akreditasi Magang Nasional:</strong> Sertifikat diterbitkan berdasarkan evaluasi kompetensi Perdagangan Berjangka Komoditi sesuai UU No. 10/2011 dan regulasi Bappebti.
                    </p>
                </div>
                <div class="flex items-center gap-space-md shrink-0 font-micro-uppercase text-micro-uppercase">
                    <span class="flex items-center gap-1 text-on-surface"><span class="w-1.5 h-1.5 rounded-full bg-link"></span> Bappebti Compliant</span>
                    <span class="text-hairline-strong">•</span>
                    <span class="flex items-center gap-1 text-on-surface"><span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> KBI Verified</span>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Modal Buat Sertifikat Baru -->
<dialog id="createCertificateModal" class="rounded-2xl border border-gray-200 bg-white p-0 shadow-2xl backdrop:bg-black/40 w-full max-w-lg m-auto">
    <form method="POST" action="{{ route('admin.sertifikat.store') }}" class="flex flex-col">
        @csrf
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Buat Sertifikat Peserta Magang</h2>
                <p class="text-xs text-gray-500 mt-0.5">Pilih peserta magang yang belum memiliki sertifikat aktif.</p>
            </div>
            <button type="button" onclick="document.getElementById('createCertificateModal').close()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 border-0 bg-transparent cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="p-6 flex flex-col gap-4">
            @if ($availablePlacements->isEmpty())
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    Semua peserta magang aktif/selesai sudah memiliki pengajuan atau sertifikat, atau belum ada data penempatan magang di sistem.
                </div>
            @else
                <div>
                    <label for="placement_id" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Peserta Magang</label>
                    <select id="placement_id" name="placement_id" required class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-ewf-orange focus:outline-none">
                        <option value="">-- Pilih Peserta Magang --</option>
                        @foreach ($availablePlacements as $placement)
                            @php
                                $pApplicant = $placement->application?->applicant;
                                $pName = $pApplicant?->profile?->full_name ?? $pApplicant?->name ?? 'Peserta #'.$placement->id;
                                $pNim = $pApplicant?->internDetail?->student_id_number;
                                $pDiv = $placement->division ?: ($placement->application?->jobOpening?->title ?: 'Umum');
                            @endphp
                            <option value="{{ $placement->id }}">
                                {{ $pName }}{{ $pNim ? ' ('.$pNim.')' : '' }} — {{ $pDiv }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="template_id" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Template Sertifikat</label>
                    <select id="template_id" name="template_id" class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-ewf-orange focus:outline-none">
                        <option value="">Template Default EWF</option>
                        @foreach ($activeTemplates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl border border-gray-200 bg-gray-50 p-3.5 cursor-pointer">
                    <input type="checkbox" name="issue_now" value="1" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-ewf-orange focus:ring-ewf-orange">
                    <span class="text-sm text-gray-700">
                        <strong class="block font-semibold text-gray-900">Terbitkan langsung sekarang</strong>
                        <span class="text-xs text-gray-500">Nomor sertifikat resmi akan langsung dibuat. Jika tidak dicentang, sertifikat masuk ke antrean Siap Diterbitkan.</span>
                    </span>
                </label>
            @endif
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-gray-100 px-6 py-4 bg-gray-50 rounded-b-2xl">
            <button type="button" onclick="document.getElementById('createCertificateModal').close()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100 cursor-pointer">
                Batal
            </button>
            @if ($availablePlacements->isNotEmpty())
                <button type="submit" class="rounded-xl bg-link px-5 py-2 text-sm font-semibold text-white hover:bg-primary-deep border-0 cursor-pointer">
                    Simpan Sertifikat
                </button>
            @endif
        </div>
    </form>
</dialog>

<!-- Modal Kelola Template Sertifikat -->
<dialog id="templateModal" class="rounded-2xl border border-gray-200 bg-white p-0 shadow-2xl backdrop:bg-black/40 w-full max-w-2xl m-auto">
    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
        <div>
            <h2 class="text-lg font-bold text-gray-900">Kelola Template Sertifikat</h2>
            <p class="text-xs text-gray-500 mt-0.5">Unggah desain template sertifikat dan tanda tangan baru untuk digunakan saat membuat sertifikat.</p>
        </div>
        <button type="button" onclick="document.getElementById('templateModal').close()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 border-0 bg-transparent cursor-pointer">
            <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
    </div>

    <div class="p-6 flex flex-col gap-6 max-h-[75vh] overflow-y-auto">
        <!-- Form Upload Template Baru -->
        <form method="POST" action="{{ route('admin.sertifikat.templates.store') }}" enctype="multipart/form-data" class="rounded-xl border border-orange-100 bg-orange-50/40 p-4 flex flex-col gap-3.5">
            @csrf
            <h3 class="text-sm font-bold text-gray-900">Tambah Template Baru</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="tpl_name" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Nama Template *</label>
                    <input id="tpl_name" name="name" type="text" required placeholder="Contoh: Sertifikat Magang 2027" class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-ewf-orange focus:outline-none">
                </div>
                <div>
                    <label for="tpl_city" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Kota Terbit</label>
                    <input id="tpl_city" name="city" type="text" value="Surabaya" placeholder="Surabaya" class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-ewf-orange focus:outline-none">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="tpl_bg" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Gambar Background (JPG/PNG) *</label>
                    <input id="tpl_bg" name="background_image" type="file" accept="image/jpeg,image/png,image/webp" required class="w-full text-xs text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-orange-700 hover:file:bg-orange-200">
                </div>
                <div>
                    <label for="tpl_ttd" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">Gambar TTD (Opsional, PNG)</label>
                    <input id="tpl_ttd" name="signature_image" type="file" accept="image/png,image/webp,image/jpeg" class="w-full text-xs text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                </div>
            </div>
            <div class="flex justify-end pt-1">
                <button type="submit" class="rounded-xl bg-link px-4 py-2 text-xs font-bold uppercase tracking-wider text-white hover:bg-primary-deep border-0 cursor-pointer">
                    Simpan Template
                </button>
            </div>
        </form>

        <!-- Daftar Template Tersedia -->
        <div class="flex flex-col gap-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Daftar Template Tersedia</h3>

            <!-- Default Template -->
            <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-3">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('assets/Template Sertifikat.jpeg') }}" alt="Default EWF" class="h-12 w-16 rounded-lg object-cover border border-gray-200">
                    <div>
                        <p class="text-sm font-bold text-gray-900">Template Default EWF</p>
                        <p class="text-xs text-gray-500">Template bawaan sistem • Kota: Surabaya</p>
                    </div>
                </div>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Bawaan Aktif</span>
            </div>

            @foreach ($templates as $tpl)
                @php
                    $cfg = $tpl->config();
                    $thumbUrl = ! empty($cfg['background_path'])
                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($cfg['background_path'])
                        : asset('assets/Template Sertifikat.jpeg');
                @endphp
                <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $thumbUrl }}" alt="{{ $tpl->name }}" class="h-12 w-16 rounded-lg object-cover border border-gray-200 shrink-0">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-900 truncate">{{ $tpl->name }}</p>
                            <p class="text-xs text-gray-500">
                                Kota: {{ $cfg['city'] ?? 'Surabaya' }} • {{ ! empty($cfg['signature_path']) ? 'TTD Custom' : 'TTD Default' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.sertifikat.templates.toggle', $tpl) }}" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg px-2.5 py-1 text-xs font-semibold border cursor-pointer {{ $tpl->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-gray-200 bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                {{ $tpl->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.sertifikat.templates.destroy', $tpl) }}" class="inline" onsubmit="return confirm('Hapus template ini? Sertifikat yang memakai template ini akan otomatis kembali ke Template Default.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</dialog>
@endsection
