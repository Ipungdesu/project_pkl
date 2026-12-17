<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat Magang - {{ $certificate->doc_number ?? 'Draft #'.$certificate->id }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-script {
            font-family: 'Great Vibes', cursive;
        }
        .cert-canvas {
            position: relative;
            width: 100%;
            max-width: 1050px;
            aspect-ratio: 6000 / 4242;
            background-color: #ffffff;
            overflow: hidden;
        }
        @page {
            size: A4 landscape;
            margin: 0;
        }
        @media print {
            html, body {
                width: 297mm;
                height: 210mm;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .cert-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                width: 297mm !important;
                height: 210mm !important;
            }
            .cert-canvas {
                width: 297mm !important;
                height: 210mm !important;
                max-width: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
@php
    $placement = $certificate->placement;
    $applicant = $placement?->application?->applicant;
    $profile = $applicant?->profile;
    $recipientName = $profile?->full_name ?? $applicant?->name ?? 'Peserta Magang';

    $periodText = ($placement?->start_date && $placement?->end_date)
        ? $placement->start_date->locale('id')->translatedFormat('d F Y').' – '.$placement->end_date->locale('id')->translatedFormat('d F Y')
        : 'Periode Program Magang';

    $issuedDateText = ($certificate->issued_at ?? now())->locale('id')->translatedFormat('d F Y');

    $templateConfig = $certificate->template?->config() ?? [];
    $bgUrl = ! empty($templateConfig['background_path'])
        ? (\App\Support\FileStorage::publicUrl($templateConfig['background_path']) ?? asset('assets/Template Sertifikat.jpeg'))
        : asset('assets/Template Sertifikat.jpeg');
    $ttdUrl = ! empty($templateConfig['signature_path'])
        ? (\App\Support\FileStorage::publicUrl($templateConfig['signature_path']) ?? asset('assets/ttd.png'))
        : asset('assets/ttd.png');
    $city = $templateConfig['city'] ?? 'Surabaya';
    $resolvedBackUrl = $backUrl ?? route('admin.sertifikat.index');
    $resolvedBackLabel = $backLabel ?? 'Kembali ke Daftar Sertifikat';
@endphp
<body class="min-h-screen bg-slate-100 py-6 px-4 flex flex-col items-center justify-center gap-5">
    <!-- Toolbar Aksi (Disembunyikan saat cetak / simpan PDF) -->
    <div class="no-print flex flex-wrap items-center justify-between gap-3 w-full max-w-[1050px] bg-white px-5 py-3 rounded-xl shadow-sm border border-gray-200">
        <div class="flex items-center gap-3">
            <a href="{{ $resolvedBackUrl }}" class="text-sm font-semibold text-gray-600 hover:text-orange-600 no-underline">&larr; {{ $resolvedBackLabel }}</a>
            <span class="text-gray-300">|</span>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $certificate->status === 'issued' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                {{ $certificate->status === 'issued' ? 'Resmi Diterbitkan ('.$certificate->doc_number.')' : 'Pratinjau Draft' }}
            </span>
            <span class="text-xs text-gray-500">
                Template: <strong class="text-gray-800">{{ $certificate->template?->name ?? 'Default EWF' }}</strong>
            </span>
        </div>
        <button onclick="window.print()" type="button" class="inline-flex items-center gap-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-5 py-2 text-sm font-semibold shadow-sm cursor-pointer border-0">
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- Kanvas Sertifikat Sesuai Template Resmi -->
    <div class="cert-wrapper flex items-center justify-center w-full">
        <div class="cert-canvas rounded-xl shadow-2xl select-none">
            <!-- Gambar Template Dasar -->
            <img src="{{ $bgUrl }}"
                 alt="Template Sertifikat Magang PT Equityworld Futures"
                 class="absolute inset-0 w-full h-full object-cover pointer-events-none">

            <!-- 1. Nama Peserta (Di antara garis 'Diberikan kepada:' dan garis pembatas) -->
            <div class="absolute left-1/2 -translate-x-1/2 w-[78%] text-center flex items-center justify-center"
                 style="top: 39.2%; height: 9.2%;">
                <span class="font-script text-[#0f172a] leading-none whitespace-nowrap"
                      style="font-size: clamp(24px, 4.4vw, 54px);">
                    {{ $recipientName }}
                </span>
            </div>

            <!-- 2. Periode Magang (Di dalam kotak Periode Magang) -->
            <div class="absolute left-1/2 -translate-x-1/2 w-[38%] flex items-center justify-center gap-2"
                 style="top: 64.8%; height: 6.2%;">
                <svg class="shrink-0 text-orange-500" style="width: clamp(14px, 2vw, 24px); height: clamp(14px, 2vw, 24px);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                    <path d="M9 16l2 2 4-4"></path>
                </svg>
                <span class="font-bold text-[#0f172a] tracking-tight whitespace-nowrap"
                      style="font-size: clamp(10px, 1.45vw, 17px);">
                    {{ $periodText }}
                </span>
            </div>

            <!-- 3. Tanggal Sertifikat Terbit (Di atas MENTOR MAGANG) -->
            <div class="absolute left-1/2 -translate-x-1/2 w-[50%] text-center"
                 style="top: 73.6%;">
                <span class="font-semibold text-[#0f172a]"
                      style="font-size: clamp(10px, 1.35vw, 16px);">
                    {{ $city }}, {{ $issuedDateText }}
                </span>
            </div>

            <!-- 4. Tanda Tangan Digital Mentor -->
            <img src="{{ $ttdUrl }}"
                 alt="Tanda Tangan Mentor"
                 class="absolute left-1/2 -translate-x-1/2 object-contain pointer-events-none"
                 style="top: 79.5%; height: 18%; mix-blend-mode: multiply;">
        </div>
    </div>

    @if ($certificate->status === 'issued' && request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
</body>
</html>
