@extends('layouts.admin')

@section('title', 'Beranda Eksekutif (EIS)')

@section('content')
<div class="flex flex-col w-full">
    <!-- Top Ambient Highlight / ETL Status Ribbon -->
    <div class="w-full bg-cream-light py-space-sm px-space-xl flex flex-wrap items-center justify-between gap-space-sm rounded-t-xl border border-amber-100">
        <div class="flex items-center gap-space-sm">
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-sunshine-700 text-on-primary">
                <span class="material-symbols-outlined text-[14px]">verified</span>
            </span>
            <span class="font-micro-uppercase text-micro-uppercase text-charcoal">Sistem Informasi Eksekutif (SIE) Terpadu</span>
            <span class="font-code-md text-code-md text-slate text-xs hidden md:inline">
                ETL: {{ $latestEtlRun ? strtoupper($latestEtlRun->status).' • '.$latestEtlRun->rows_loaded.' baris' : 'Belum Dijalankan' }}
            </span>
        </div>
        <div class="flex items-center gap-space-md">
            <span class="inline-flex items-center gap-1 font-micro text-micro text-charcoal">
                <span class="w-1.5 h-1.5 rounded-full {{ ($latestEtlRun?->status ?? '') === 'success' ? 'bg-emerald-500' : 'bg-yellow-saturated' }} animate-pulse"></span>
                {{ $latestEtlRun?->finished_at ? 'Sinkronisasi: '.$latestEtlRun->finished_at->diffForHumans() : 'Menunggu Sinkronisasi ETL' }}
            </span>
        </div>
    </div>

    <div class="w-full py-space-xl flex flex-col gap-space-xxl max-w-[1400px] mx-auto">
        <!-- Editorial Title & SIE Action Header -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-lg">
            <div class="flex flex-col gap-space-xs max-w-3xl">
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-xs py-space-xxs rounded-full bg-cream-deeper text-secondary font-micro-uppercase text-micro-uppercase">PT EQUITYWORLD FUTURES</span>
                    <span class="text-stone font-caption">•</span>
                    <span class="font-micro-uppercase text-micro-uppercase text-stone">SISTEM INFORMASI EKSEKUTIF</span>
                </div>
                <h1 class="font-heading-1 text-heading-1 text-ink tracking-tight">
                    Eksekutif Dashboard &amp; Sistem Informasi Eksekutif (SIE)
                </h1>
                <p class="font-subtitle text-subtitle text-slate leading-relaxed">
                    Ringkasan KPI real-time, analitik BI berbasis ETL, drilldown pelamar, simulasi what-if kapasitas rekrutmen, dan ekspor laporan basis data.
                </p>
            </div>
            <div class="flex items-center gap-space-sm flex-wrap self-start lg:self-auto">
                <form method="POST" action="{{ route('admin.dashboard.etl') }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-space-xs px-space-md py-space-xs rounded-lg bg-surface-container-lowest text-ink border border-amber-200 shadow-sm hover:bg-cream-light transition-colors font-button-md text-button-md cursor-pointer">
                        <span class="material-symbols-outlined text-[18px] text-link">sync</span>
                        <span>Jalankan ETL</span>
                    </button>
                </form>
                <a href="{{ route('admin.dashboard.export', ['type' => $typeFilter, 'period' => $periodDays]) }}" class="inline-flex items-center gap-space-xs px-space-md py-space-xs rounded-lg bg-surface-cream text-ink shadow-sm hover:bg-cream-deeper transition-colors font-button-md text-button-md no-underline">
                    <span class="material-symbols-outlined text-[18px] text-secondary">file_download</span>
                    <span>Ekspor Laporan (CSV)</span>
                </a>
                <a href="{{ route('admin.calon-nasabah.index') }}#form-entri-calon" class="inline-flex items-center gap-space-xs px-space-md py-space-xs rounded-lg bg-link text-on-primary shadow-sm hover:bg-primary-deep transition-all font-button-md text-button-md no-underline">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>Registrasi Nasabah Cepat</span>
                </a>
            </div>
        </div>

        <!-- 4 Real KPI Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md">
            <!-- KPI 1 -->
            <a href="{{ route('admin.dashboard', ['type' => $typeFilter, 'period' => $periodDays, 'drill_status' => 'all']) }}#drilldown-section" class="no-underline relative bg-surface rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between overflow-hidden group">
                <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-yellow-saturated to-sunshine-700"></div>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Talenta &amp; Karir</span>
                        <span class="px-space-xs py-space-xxs rounded-full bg-cream-deeper text-secondary font-micro text-micro font-medium">Drilldown</span>
                    </div>
                    <span class="font-body-sm-medium text-body-sm-medium text-slate">Pendaftar Magang &amp; Fulltime</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-stat-display text-stat-display text-ink leading-none">{{ number_format($kpi['total_pelamar']) }}</span>
                        <span class="font-caption-bold text-caption-bold text-primary-deep">{{ $kpi['pelamar_pending'] }} Antrean</span>
                    </div>
                </div>
                <div class="mt-space-md pt-space-xs flex items-center justify-between text-stone font-caption">
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-sunshine-800">north_east</span>
                        {{ $kpi['pelamar_today'] }}
                    </span>
                    <span class="font-code-md text-code-md text-xs text-charcoal">Klik untuk rincian &rarr;</span>
                </div>
            </a>

            <!-- KPI 2 -->
            <a href="{{ route('admin.calon-nasabah.index') }}" class="no-underline relative bg-surface rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between overflow-hidden group">
                <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-sunshine-700 to-primary"></div>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Akuisisi Bisnis</span>
                        <span class="px-space-xs py-space-xxs rounded-full bg-surface-variant text-slate font-micro text-micro font-medium">Database</span>
                    </div>
                    <span class="font-body-sm-medium text-body-sm-medium text-slate">Calon Nasabah Terdaftar</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-stat-display text-stat-display text-ink leading-none">{{ number_format($kpi['total_nasabah']) }}</span>
                        <span class="font-caption-bold text-caption-bold text-primary-deep">{{ $kpi['nasabah_today'] }}</span>
                    </div>
                </div>
                <div class="mt-space-md pt-space-xs flex items-center justify-between text-stone font-caption">
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-primary">person_add</span>
                        Prospek Aktif
                    </span>
                    <span class="font-code-md text-code-md text-xs text-charcoal">Kelola Nasabah &rarr;</span>
                </div>
            </a>

            <!-- KPI 3 -->
            <a href="{{ route('admin.sertifikat.index') }}" class="no-underline relative bg-surface rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between overflow-hidden group">
                <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-secondary-container to-sunshine-800"></div>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Kredensial Resmi</span>
                        <span class="px-space-xs py-space-xxs rounded-full bg-cream-deeper text-secondary font-micro text-micro font-medium">E-Sertifikat</span>
                    </div>
                    <span class="font-body-sm-medium text-body-sm-medium text-slate">Sertifikat Diterbitkan</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-stat-display text-stat-display text-ink leading-none">{{ number_format($kpi['total_sertifikat']) }}</span>
                        <span class="font-caption-bold text-caption-bold text-secondary">{{ $kpi['sertifikat_ready'] }} Siap Terbit</span>
                    </div>
                </div>
                <div class="mt-space-md pt-space-xs flex items-center justify-between text-stone font-caption">
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-secondary">pending_actions</span>
                        Menunggu terbit: {{ $kpi['sertifikat_ready'] }}
                    </span>
                    <span class="font-code-md text-code-md text-xs text-charcoal">Kelola Sertifikat &rarr;</span>
                </div>
            </a>

            <!-- KPI 4 -->
            <a href="{{ route('admin.dashboard', ['type' => $typeFilter, 'period' => $periodDays, 'drill_status' => 'accepted']) }}#drilldown-section" class="no-underline relative bg-surface rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between overflow-hidden group">
                <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-primary to-charcoal"></div>
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Efisiensi Operasional</span>
                        <span class="px-space-xs py-space-xxs rounded-full bg-cream-deeper text-secondary font-micro text-micro font-medium">SLA &amp; Konversi</span>
                    </div>
                    <span class="font-body-sm-medium text-body-sm-medium text-slate">Tingkat Konversi Seleksi</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-stat-display text-stat-display text-ink leading-none">{{ $kpi['conversion_rate'] }}</span>
                        <span class="font-caption-bold text-caption-bold text-primary-deep">{{ $kpi['avg_review_days'] }}</span>
                    </div>
                </div>
                <div class="mt-space-md pt-space-xs flex items-center justify-between text-stone font-caption">
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-sunshine-700">bolt</span>
                        Rata-rata SLA review
                    </span>
                    <span class="font-code-md text-code-md text-xs text-charcoal">Lihat diterima &rarr;</span>
                </div>
            </a>
        </div>

        <!-- Filter Periode & Kategori BI -->
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-surface-container-lowest p-4 shadow-sm border border-gray-100">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-link text-[20px]">tune</span>
                <span class="font-body-sm-medium text-ink">Filter Analitik BI &amp; Drilldown:</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <select name="type" onchange="this.form.submit()" class="rounded-lg border border-gray-200 bg-surface px-3 py-2 text-sm text-ink focus:outline-none">
                    <option value="all" @selected($typeFilter === 'all')>Semua Kategori</option>
                    <option value="magang" @selected($typeFilter === 'magang')>Program Magang</option>
                    <option value="kerja" @selected($typeFilter === 'kerja')>Fulltime / Kerja</option>
                </select>
                <select name="period" onchange="this.form.submit()" class="rounded-lg border border-gray-200 bg-surface px-3 py-2 text-sm text-ink focus:outline-none">
                    <option value="7" @selected($periodDays === 7)>7 Hari Terakhir</option>
                    <option value="30" @selected($periodDays === 30)>30 Hari Terakhir</option>
                    <option value="90" @selected($periodDays === 90)>90 Hari Terakhir</option>
                </select>
                @if ($drillJobId || $drillStatus !== 'all' || $typeFilter !== 'all' || $periodDays !== 30)
                    <a href="{{ route('admin.dashboard') }}" class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 no-underline">
                        Reset Filter
                    </a>
                @endif
            </div>
        </form>

        <!-- Visual Analytics Section (Two Columns) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
            <!-- Left (8 cols): Dynamic Trend Chart from ETL (dashboard_daily_stats) -->
            <div class="lg:col-span-8 bg-surface rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm mb-space-md">
                    <div class="flex flex-col">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Analitik BI Berbasis ETL (`dashboard_daily_stats`)</span>
                        <h3 class="font-heading-4 text-heading-4 text-ink">Tren Lamaran Masuk vs Diterima</h3>
                        <span class="font-caption text-caption text-slate">{{ $periodDays }} Hari Terakhir • Kategori: {{ strtoupper($typeFilter) }}</span>
                    </div>
                    <div class="flex items-center gap-space-xs text-xs font-caption text-stone">
                        <span class="inline-block w-3 h-3 rounded-full bg-link"></span> Masuk
                        <span class="inline-block w-3 h-3 rounded-full bg-emerald-600 ml-2"></span> Diterima
                    </div>
                </div>

                @php
                    $chartCount = $timelineRows->count();
                    $maxVal = max(1, (int) $timelineRows->max('total_submitted'));
                    $svgW = 680;
                    $svgH = 210;
                    $padL = 44;
                    $padR = 24;
                    $padT = 20;
                    $padB = 34;
                    $plotW = $svgW - $padL - $padR;
                    $plotH = $svgH - $padT - $padB;
                    $submittedPoints = [];
                    $acceptedPoints = [];
                    foreach ($timelineRows as $idx => $tRow) {
                        $x = $chartCount > 1 ? $padL + ($idx / ($chartCount - 1)) * $plotW : $padL + $plotW / 2;
                        $ySub = $padT + $plotH - (($tRow->total_submitted / $maxVal) * $plotH);
                        $yAcc = $padT + $plotH - (($tRow->total_accepted / $maxVal) * $plotH);
                        $submittedPoints[] = ['x' => round($x, 1), 'y' => round($ySub, 1), 'label' => \Illuminate\Support\Carbon::parse($tRow->stat_date)->format('d M'), 'val' => $tRow->total_submitted];
                        $acceptedPoints[] = ['x' => round($x, 1), 'y' => round($yAcc, 1), 'val' => $tRow->total_accepted];
                    }
                    $subPath = collect($submittedPoints)->map(fn ($p, $i) => ($i === 0 ? 'M ' : 'L ').$p['x'].' '.$p['y'])->implode(' ');
                    $accPath = collect($acceptedPoints)->map(fn ($p, $i) => ($i === 0 ? 'M ' : 'L ').$p['x'].' '.$p['y'])->implode(' ');
                @endphp

                <div class="w-full bg-surface-container-lowest rounded-lg p-space-md shadow-sm relative overflow-hidden">
                    @if ($chartCount === 0)
                        <div class="h-56 flex flex-col items-center justify-center text-center gap-2 text-stone">
                            <span class="material-symbols-outlined text-4xl text-muted">query_stats</span>
                            <p class="font-body-sm-medium text-ink">Belum ada data ringkasan ETL untuk periode ini.</p>
                            <p class="font-caption text-caption max-w-md">Klik tombol <strong>Jalankan ETL</strong> di kanan atas untuk mengekstrak &amp; memuat data lamaran ke <code>dashboard_daily_stats</code>.</p>
                        </div>
                    @else
                        <svg class="w-full h-56 overflow-visible" fill="none" viewBox="0 0 {{ $svgW }} {{ $svgH }}" xmlns="http://www.w3.org/2000/svg">
                            <line stroke="#f0eded" stroke-dasharray="4 4" stroke-width="1" x1="{{ $padL }}" x2="{{ $svgW - $padR }}" y1="{{ $padT }}" y2="{{ $padT }}"></line>
                            <line stroke="#f0eded" stroke-dasharray="4 4" stroke-width="1" x1="{{ $padL }}" x2="{{ $svgW - $padR }}" y1="{{ $padT + $plotH / 2 }}" y2="{{ $padT + $plotH / 2 }}"></line>
                            <line stroke="#e5e2e1" stroke-width="1" x1="{{ $padL }}" x2="{{ $svgW - $padR }}" y1="{{ $padT + $plotH }}" y2="{{ $padT + $plotH }}"></line>
                            <text fill="#8a8a8a" font-family="JetBrains Mono" font-size="11" text-anchor="end" x="{{ $padL - 8 }}" y="{{ $padT + 4 }}">{{ $maxVal }}</text>
                            <text fill="#8a8a8a" font-family="JetBrains Mono" font-size="11" text-anchor="end" x="{{ $padL - 8 }}" y="{{ $padT + $plotH / 2 + 4 }}">{{ (int) ceil($maxVal / 2) }}</text>
                            <text fill="#8a8a8a" font-family="JetBrains Mono" font-size="11" text-anchor="end" x="{{ $padL - 8 }}" y="{{ $padT + $plotH + 4 }}">0</text>
                            @if ($chartCount > 1)
                                <path d="{{ $subPath }}" fill="none" stroke="#fa520f" stroke-linecap="round" stroke-linejoin="round" stroke-width="3"></path>
                                <path d="{{ $accPath }}" fill="none" stroke="#059669" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" stroke-dasharray="5 4"></path>
                            @endif
                            @foreach ($submittedPoints as $pt)
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" fill="#fa520f" r="4.5" stroke="#ffffff" stroke-width="2"></circle>
                                <text fill="#8a8a8a" font-family="Inter" font-size="10" text-anchor="middle" x="{{ $pt['x'] }}" y="{{ $svgH - 8 }}">{{ $pt['label'] }}</text>
                            @endforeach
                            @foreach ($acceptedPoints as $pt)
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" fill="#059669" r="3.5" stroke="#ffffff" stroke-width="1.5"></circle>
                            @endforeach
                        </svg>
                    @endif
                </div>
                <div class="mt-space-md flex flex-wrap items-center justify-between gap-space-sm pt-space-xs">
                    <div class="flex items-center gap-space-xs text-xs font-caption text-slate">
                        <span class="material-symbols-outlined text-[16px] text-primary">insights</span>
                        <span>Sumber: <strong>dashboard_daily_stats</strong> (Terakhir diperbarui oleh <code>php artisan etl:run</code>)</span>
                    </div>
                </div>
            </div>

            <!-- Right (4 cols): Real Donut Visual & Composition -->
            <div class="lg:col-span-4 bg-surface rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-space-xs">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Distribusi Pipeline</span>
                        <span class="material-symbols-outlined text-stone text-[18px]">pie_chart</span>
                    </div>
                    <h3 class="font-heading-4 text-heading-4 text-ink">Komposisi Talenta</h3>
                    <p class="font-caption text-caption text-slate">Berdasarkan data lamaran non-draft di basis data</p>
                </div>

                @php
                    $circumference = 2 * pi() * 38;
                    $magangDash = $composition['total'] > 0 ? ($composition['magang_pct'] / 100) * $circumference : 0;
                    $kerjaDash = $composition['total'] > 0 ? ($composition['kerja_pct'] / 100) * $circumference : 0;
                @endphp

                <!-- Donut Chart -->
                <div class="my-space-md flex items-center justify-center relative">
                    <svg class="w-48 h-48 -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" fill="transparent" r="38" stroke="#f0eded" stroke-width="12"></circle>
                        @if ($magangDash > 0)
                            <circle cx="50" cy="50" fill="transparent" r="38" stroke="#fa520f" stroke-dasharray="{{ round($magangDash, 2) }} {{ round($circumference, 2) }}" stroke-dashoffset="0" stroke-linecap="round" stroke-width="12"></circle>
                        @endif
                        @if ($kerjaDash > 0)
                            <circle cx="50" cy="50" fill="transparent" r="38" stroke="#2c2c2c" stroke-dasharray="{{ round($kerjaDash, 2) }} {{ round($circumference, 2) }}" stroke-dashoffset="-{{ round($magangDash, 2) }}" stroke-linecap="round" stroke-width="12"></circle>
                        @endif
                    </svg>
                    <div class="absolute flex flex-col items-center justify-center pointer-events-none text-center">
                        <span class="font-stat-display text-stat-display text-ink leading-none text-2xl font-serif">{{ number_format($composition['total']) }}</span>
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Total Pelamar</span>
                    </div>
                </div>

                <!-- Breakdown List (Clickable Drilldown) -->
                <div class="flex flex-col gap-space-xs font-body-sm text-body-sm">
                    <a href="{{ route('admin.dashboard', ['type' => 'magang', 'period' => $periodDays]) }}#drilldown-section" class="no-underline flex items-center justify-between p-space-xs rounded bg-surface-container-low hover:bg-cream-light transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-link"></span>
                            <span class="text-charcoal">Program Magang</span>
                        </div>
                        <span class="font-body-sm-medium text-body-sm-medium text-ink">{{ $composition['magang_pct'] }}% ({{ $composition['magang_count'] }})</span>
                    </a>
                    <a href="{{ route('admin.dashboard', ['type' => 'kerja', 'period' => $periodDays]) }}#drilldown-section" class="no-underline flex items-center justify-between p-space-xs rounded bg-surface-container-low hover:bg-cream-light transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-charcoal"></span>
                            <span class="text-charcoal">Fulltime / Kerja</span>
                        </div>
                        <span class="font-body-sm-medium text-body-sm-medium text-ink">{{ $composition['kerja_pct'] }}% ({{ $composition['kerja_count'] }})</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- BI Per Lowongan & Drilldown Section -->
        <div id="drilldown-section" class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
            <!-- Left (5 cols): BI Agregasi Per Lowongan (Trigger Drilldown) -->
            <div class="lg:col-span-5 bg-surface rounded-xl p-space-lg shadow-sm flex flex-col">
                <div class="flex items-center justify-between mb-space-xs">
                    <h3 class="font-heading-4 text-heading-4 text-ink">Ringkasan BI Per Lowongan</h3>
                    <span class="font-micro-uppercase text-micro-uppercase text-stone">Klik untuk Drilldown</span>
                </div>
                <p class="font-caption text-caption text-slate mb-space-md">Agregasi data ETL berdasarkan posisi lowongan dalam {{ $periodDays }} hari terakhir.</p>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low text-stone font-micro-uppercase text-micro-uppercase">
                                <th class="py-2 px-3 rounded-l">Lowongan</th>
                                <th class="py-2 px-2 text-center">Masuk</th>
                                <th class="py-2 px-2 text-center">Lulus</th>
                                <th class="py-2 px-3 text-right rounded-r">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline-soft font-body-sm text-body-sm">
                            @forelse ($jobBreakdown as $jb)
                                <tr class="hover:bg-cream-light/60 transition-colors {{ $drillJobId === (int) $jb->job_opening_id ? 'bg-cream-light' : '' }}">
                                    <td class="py-2.5 px-3">
                                        <span class="font-body-sm-medium text-ink block">{{ $jb->jobOpening?->title ?? 'Lowongan #'.$jb->job_opening_id }}</span>
                                        <span class="font-micro text-micro text-stone uppercase">{{ $jb->type }}</span>
                                    </td>
                                    <td class="py-2.5 px-2 text-center font-code-md">{{ $jb->total_submitted }}</td>
                                    <td class="py-2.5 px-2 text-center font-code-md text-emerald-700 font-semibold">{{ $jb->total_accepted }}</td>
                                    <td class="py-2.5 px-3 text-right">
                                        <a href="{{ route('admin.dashboard', ['type' => $typeFilter, 'period' => $periodDays, 'drill_job_id' => $jb->job_opening_id, 'drill_status' => $drillStatus]) }}#drilldown-section" class="no-underline inline-block px-2.5 py-1 rounded bg-link hover:bg-primary-deep text-on-primary font-micro text-micro">
                                            Drilldown
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-xs text-stone">
                                        Belum ada data ETL per lowongan. Jalankan ETL terlebih dahulu.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right (7 cols): Drilldown Detail Pelamar -->
            <div class="lg:col-span-7 bg-surface rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-space-xs">
                        <div>
                            <h3 class="font-heading-4 text-heading-4 text-ink">
                                Drilldown Detail Pelamar
                                @if ($selectedDrillJob)
                                    <span class="text-link">— {{ $selectedDrillJob->title }}</span>
                                @endif
                            </h3>
                            <p class="font-caption text-caption text-slate">
                                Rincian pelamar pembentuk KPI ({{ $periodDays }} hari terakhir, status: {{ strtoupper($drillStatus) }}).
                            </p>
                        </div>
                        @if ($selectedDrillJob || $drillStatus !== 'all')
                            <a href="{{ route('admin.dashboard', ['type' => $typeFilter, 'period' => $periodDays]) }}#drilldown-section" class="text-xs font-semibold text-link hover:underline no-underline">
                                Tampilkan Semua
                            </a>
                        @endif
                    </div>

                    <!-- Status Drilldown Filter Pills -->
                    <div class="flex flex-wrap items-center gap-1.5 mb-space-md">
                        @foreach (['all' => 'Semua', 'submitted' => 'Submitted', 'in_review' => 'In Review', 'interview' => 'Interview', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'] as $stKey => $stLabel)
                            <a href="{{ route('admin.dashboard', ['type' => $typeFilter, 'period' => $periodDays, 'drill_job_id' => $drillJobId, 'drill_status' => $stKey]) }}#drilldown-section"
                               class="no-underline px-2.5 py-1 rounded-full text-xs font-semibold transition-colors {{ $drillStatus === $stKey ? 'bg-link text-white' : 'bg-surface-container-low text-slate hover:bg-cream-deeper' }}">
                                {{ $stLabel }}
                            </a>
                        @endforeach
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-surface-container-low text-stone font-micro-uppercase text-micro-uppercase">
                                    <th class="py-2 px-3 rounded-l">Pelamar</th>
                                    <th class="py-2 px-3">Lowongan</th>
                                    <th class="py-2 px-3">Status</th>
                                    <th class="py-2 px-3 text-right rounded-r">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline-soft font-body-sm text-body-sm">
                                @forelse ($drilldownApplications as $app)
                                    <tr class="hover:bg-cream-light/60 transition-colors">
                                        <td class="py-2.5 px-3">
                                            <span class="font-body-sm-medium text-ink block">{{ $app->applicant?->profile?->full_name ?? $app->applicant?->name ?? 'Pelamar' }}</span>
                                            <span class="font-micro text-micro text-stone">{{ $app->applicant?->email ?? '-' }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-slate">{{ $app->jobOpening?->title ?? '-' }}</td>
                                        <td class="py-2.5 px-3">
                                            <span class="px-2 py-0.5 rounded-full bg-cream text-secondary font-micro text-micro uppercase">{{ $app->status }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <a href="{{ route('admin.applications.show', $app) }}" class="no-underline text-xs font-semibold text-link hover:underline">Buka &rarr;</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-xs text-stone">
                                            Tidak ada pelamar pada filter drilldown ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Simulasi What-If Rekrutmen & Kapasitas -->
        <section class="bg-surface-cream rounded-xl p-space-lg shadow-sm border border-amber-200/70">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-space-md">
                <div>
                    <span class="font-micro-uppercase text-micro-uppercase text-secondary">Analisis What-If SIE (Simulasi Pengambilan Keputusan)</span>
                    <h3 class="font-heading-4 text-heading-4 text-ink">Simulasi Target Penerimaan &amp; Kapasitas Screening HR</h3>
                    <p class="font-caption text-caption text-slate">Ubah parameter di bawah untuk memproyeksikan jumlah pelamar yang dibutuhkan dan estimasi waktu proses seleksi.</p>
                </div>
                <span class="font-code-md text-xs px-3 py-1 rounded-full bg-white text-secondary border border-amber-200">
                    Baseline Konversi Real: {{ $kpi['conversion_rate'] }}
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-center">
                <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <label class="flex flex-col gap-1 bg-white p-3.5 rounded-xl border border-amber-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-600">Target Diterima</span>
                        <input id="wiTarget" type="number" min="1" max="500" value="10" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-bold text-ink focus:outline-none">
                        <span class="text-[11px] text-stone">Orang kandidat baru</span>
                    </label>
                    <label class="flex flex-col gap-1 bg-white p-3.5 rounded-xl border border-amber-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-600">Asumsi Konversi (%)</span>
                        <input id="wiRate" type="number" min="5" max="100" value="{{ $kpi['conversion_numeric'] > 0 ? (int) round($kpi['conversion_numeric']) : 25 }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-bold text-ink focus:outline-none">
                        <span class="text-[11px] text-stone">Rasio lolos seleksi</span>
                    </label>
                    <label class="flex flex-col gap-1 bg-white p-3.5 rounded-xl border border-amber-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-600">Kapasitas Review</span>
                        <input id="wiCapacity" type="number" min="1" max="100" value="5" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-bold text-ink focus:outline-none">
                        <span class="text-[11px] text-stone">Berkas / hari kerja</span>
                    </label>
                </div>

                <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white p-4 rounded-xl border border-amber-200 shadow-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-stone">Pelamar Dibutuhkan</span>
                        <div id="wiResApplicants" class="text-2xl font-extrabold text-link mt-1">40</div>
                        <span class="text-xs text-slate">Estimasi total pendaftar</span>
                    </div>
                    <div class="bg-white p-4 rounded-xl border border-amber-200 shadow-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-stone">Durasi Screening</span>
                        <div id="wiResDays" class="text-2xl font-extrabold text-ink mt-1">8 Hari</div>
                        <span class="text-xs text-slate">Estimasi waktu proses</span>
                    </div>
                    <div class="bg-white p-4 rounded-xl border border-amber-200 shadow-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-stone">Rekomendasi Beban</span>
                        <div id="wiResLoad" class="text-sm font-bold text-emerald-700 mt-2">Optimal</div>
                        <span class="text-xs text-slate">Status kapasitas HR</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Operational Queues: 2 Columns (Candidates Review vs Live Audit Log) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
            <!-- Candidates Table Queue (7 cols) -->
            <div class="lg:col-span-7 bg-surface rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-space-sm">
                        <div class="flex items-center gap-space-xs">
                            <h3 class="font-heading-4 text-heading-4 text-ink">Pendaftar Membutuhkan Persetujuan</h3>
                            <span class="px-space-xs py-space-xxs rounded-full bg-error-container text-on-error-container font-caption-bold text-caption-bold">{{ $kpi['pelamar_pending'] }} Antrean</span>
                        </div>
                        <a class="text-link hover:text-primary-deep font-body-sm-medium text-body-sm-medium flex items-center gap-0.5 no-underline" href="{{ route('admin.pendaftar.index') }}">
                            <span>Semua</span>
                            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                        </a>
                    </div>
                    <p class="font-caption text-caption text-slate mb-space-md">Daftar kandidat magang &amp; posisi fulltime yang sedang menunggu review HR.</p>
                    <div class="w-full overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-surface-container-low text-stone font-micro-uppercase text-micro-uppercase">
                                    <th class="py-space-xs px-space-sm rounded-l">Kandidat</th>
                                    <th class="py-space-xs px-space-sm">Posisi Diajukan</th>
                                    <th class="py-space-xs px-space-sm">Institusi / Univ</th>
                                    <th class="py-space-xs px-space-sm text-right rounded-r">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y-0 font-body-sm text-body-sm">
                                @forelse ($pendingReviews as $candidate)
                                    @php
                                        $cName = $candidate->applicant?->profile?->full_name ?? $candidate->applicant?->name ?? 'Kandidat';
                                    @endphp
                                    <tr class="hover:bg-cream-light/60 transition-colors">
                                        <td class="py-space-sm px-space-sm flex items-center gap-space-xs">
                                            <div class="w-8 h-8 rounded-full bg-cream-deeper text-secondary flex items-center justify-center font-heading-5 text-heading-5 font-serif font-bold shrink-0">
                                                {{ mb_strtoupper(mb_substr($cName, 0, 1)) }}
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="font-body-sm-medium text-body-sm-medium text-ink">{{ $cName }}</span>
                                                <span class="font-micro text-micro text-stone">{{ $candidate->applicant?->email ?? '-' }}</span>
                                            </div>
                                        </td>
                                        <td class="py-space-sm px-space-sm">
                                            <span class="px-space-xs py-space-xxs rounded-full text-charcoal font-micro text-micro bg-surface-container">
                                                {{ $candidate->jobOpening?->title ?? 'Pelamar' }}
                                            </span>
                                        </td>
                                        <td class="py-space-sm px-space-sm text-slate">
                                            {{ $candidate->applicant?->internDetail?->university ?? '-' }}
                                        </td>
                                        <td class="py-space-sm px-space-sm text-right">
                                            <a href="{{ route('admin.applications.show', $candidate) }}" class="inline-block px-space-xs py-space-xxs rounded bg-link hover:bg-primary-deep text-on-primary font-micro text-micro transition-colors no-underline">
                                                Review
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-6 text-center text-xs text-stone">
                                            Tidak ada antrean pendaftar yang menunggu persetujuan saat ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="mt-space-md pt-space-xs flex items-center justify-between text-xs text-stone">
                    <span>Menampilkan {{ $pendingReviews->count() }} dari {{ $kpi['pelamar_pending'] }} berkas antrean</span>
                    <a href="{{ route('admin.pendaftar.index') }}" class="px-space-sm py-space-xs rounded bg-surface-container-low hover:bg-surface-variant text-ink font-button-md text-button-md transition-colors no-underline">
                        Buka Semua Pendaftar
                    </a>
                </div>
            </div>

            <!-- Live Audit Log (5 cols) -->
            <div class="lg:col-span-5 bg-surface rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-space-xs">
                        <span class="font-micro-uppercase text-micro-uppercase text-stone">Audit Sesi &amp; Otentikasi</span>
                        <span class="inline-flex items-center gap-1 font-micro text-micro text-link">
                            <span class="w-2 h-2 rounded-full bg-link animate-ping"></span>
                            Database Log
                        </span>
                    </div>
                    <h3 class="font-heading-4 text-heading-4 text-ink">Aktivitas Sistem Terkini</h3>
                    <p class="font-caption text-caption text-slate mb-space-md">Pencatatan kepatuhan transaksi &amp; persetujuan internal dari tabel <code>activity_logs</code>.</p>
                    <div class="space-y-space-sm">
                        @forelse ($recentActivities as $log)
                            <div class="flex gap-space-sm p-space-xs rounded-lg hover:bg-surface-container-low transition-colors">
                                <div class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center bg-cream text-secondary">
                                    <span class="material-symbols-outlined text-[18px]">verified_user</span>
                                </div>
                                <div class="flex flex-col flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-body-sm-medium text-body-sm-medium text-ink truncate">
                                            {{ $log->action }}
                                        </span>
                                        <span class="font-code-md text-code-md text-xs text-stone flex-shrink-0">
                                            {{ $log->created_at?->format('d M H:i') ?? '-' }}
                                        </span>
                                    </div>
                                    <p class="font-caption text-caption text-slate truncate">
                                        {{ $log->category }} • {{ $log->user?->name ?? 'Sistem' }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-stone">Belum ada catatan aktivitas sistem.</p>
                        @endforelse
                    </div>
                </div>
                <div class="mt-space-md pt-space-xs">
                    <a href="{{ route('admin.dashboard.export', ['type' => $typeFilter, 'period' => $periodDays]) }}" class="no-underline w-full py-space-xs px-space-md rounded bg-surface-container-low hover:bg-surface-cream text-charcoal font-button-md text-button-md text-center block transition-colors">
                        Unduh Laporan SIE (.CSV)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Compliance & Legal Information Bar -->
    <div class="w-full bg-footer-cream py-space-lg px-space-xl text-ink mt-space-xl rounded-b-xl">
        <div class="max-w-[1400px] mx-auto flex flex-col md:flex-row items-center justify-between gap-space-md">
            <div class="flex flex-col gap-1 text-center md:text-left">
                <span class="font-caption-bold text-caption-bold text-ink">
                    PT EQUITYWORLD FUTURES — Pialang Berjangka Resmi Berizin
                </span>
                <p class="font-caption text-caption text-slate max-w-3xl">
                    Izin Pialang Berjangka Bappebti No. <strong>82/BAPPEBTI/SI/9/2004</strong>. Anggota resmi PT Kliring Berjangka Indonesia (Persero) &amp; PT Bursa Berjangka Jakarta (BBJ).
                </p>
            </div>
            <div class="flex items-center gap-space-md flex-shrink-0">
                <div class="flex items-center gap-space-xs px-space-sm py-space-xxs rounded bg-cream-deeper text-secondary font-micro-uppercase text-micro-uppercase">
                    <span class="material-symbols-outlined text-[16px]">gavel</span>
                    <span>Bappebti Terdaftar</span>
                </div>
                <div class="flex items-center gap-space-xs px-space-sm py-space-xxs rounded bg-cream-deeper text-secondary font-micro-uppercase text-micro-uppercase">
                    <span class="material-symbols-outlined text-[16px]">lock</span>
                    <span>ISO 27001:2022</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var targetEl = document.getElementById('wiTarget');
        var rateEl = document.getElementById('wiRate');
        var capEl = document.getElementById('wiCapacity');
        var outApps = document.getElementById('wiResApplicants');
        var outDays = document.getElementById('wiResDays');
        var outLoad = document.getElementById('wiResLoad');

        function recalcWhatIf() {
            var target = Math.max(1, parseInt(targetEl.value || '1', 10));
            var rate = Math.min(100, Math.max(1, parseInt(rateEl.value || '25', 10)));
            var cap = Math.max(1, parseInt(capEl.value || '5', 10));

            var neededApps = Math.ceil(target / (rate / 100));
            var days = Math.ceil(neededApps / cap);

            outApps.textContent = neededApps.toLocaleString('id-ID') + ' Pelamar';
            outDays.textContent = days + ' Hari Kerja';

            if (days <= 14) {
                outLoad.textContent = 'Optimal';
                outLoad.className = 'text-sm font-bold text-emerald-700 mt-2';
            } else if (days <= 30) {
                outLoad.textContent = 'Padat (Perlu Prioritas)';
                outLoad.className = 'text-sm font-bold text-amber-700 mt-2';
            } else {
                outLoad.textContent = 'Overload (Tambah Reviewer)';
                outLoad.className = 'text-sm font-bold text-rose-700 mt-2';
            }
        }

        if (targetEl && rateEl && capEl) {
            [targetEl, rateEl, capEl].forEach(function (el) {
                el.addEventListener('input', recalcWhatIf);
            });
            recalcWhatIf();
        }
    })();
</script>
@endpush
