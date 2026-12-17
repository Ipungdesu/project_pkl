<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Letter of Acceptance - {{ $document->doc_number ?? 'Pratinjau Draft' }}</title>
    <style>
        @page {
            size: A4;
            margin: 20mm 22mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px 16px;
            background: #f3f4f6;
            color: #111827;
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 12pt;
            line-height: 1.6;
        }

        .toolbar {
            max-width: 210mm;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
        }

        .toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-primary {
            background: #111827;
            border-color: #111827;
            color: #ffffff;
        }

        .sheet {
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 20mm 22mm;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .letterhead {
            border-bottom: 3px double #111827;
            padding-bottom: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        .letterhead-name {
            margin: 0;
            font-size: 16pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .letterhead-branch {
            margin: 2px 0 6px;
            font-size: 12pt;
            font-weight: 700;
        }

        .letterhead-meta {
            margin: 0;
            font-size: 10pt;
            color: #374151;
        }

        .doc-title {
            text-align: center;
            margin: 20px 0 18px;
        }

        .doc-title h2 {
            margin: 0;
            font-size: 13pt;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.5px;
        }

        .doc-number {
            margin: 4px 0 0;
            font-size: 11pt;
        }

        .preview-banner {
            margin-bottom: 16px;
            padding: 8px 12px;
            border: 1px dashed #b45309;
            background: #fffbeb;
            color: #92400e;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 12px;
            text-align: center;
        }

        .paragraph {
            margin: 0 0 14px;
            text-align: justify;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 18px;
        }

        .details-table td {
            padding: 4px 6px;
            vertical-align: top;
        }

        .details-table td.label {
            width: 34%;
        }

        .details-table td.colon {
            width: 3%;
        }

        .signature-block {
            margin-top: 36px;
            margin-left: auto;
            width: 48%;
            text-align: left;
        }

        .signature-space {
            height: 68px;
        }

        .signature-name {
            margin: 0;
            font-weight: 700;
            text-decoration: underline;
        }

        .signature-title {
            margin: 2px 0 0;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .toolbar,
            .preview-banner {
                display: none !important;
            }

            .sheet {
                max-width: none;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    @php
        $snapshot = is_array($document->data_snapshot) ? $document->data_snapshot : [];
        $formatIndoDate = static function (?string $dateValue): string {
            if ($dateValue === null || trim($dateValue) === '') {
                return '-';
            }

            try {
                $date = \Illuminate\Support\Carbon::parse($dateValue);
            } catch (\Throwable) {
                return $dateValue;
            }

            $months = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember',
            ];

            return $date->day.' '.$months[$date->month].' '.$date->year;
        };

        $letterDate = $formatIndoDate($snapshot['tanggal_surat'] ?? $document->issued_at?->toDateString());
        $startDate = $formatIndoDate($snapshot['tanggal_mulai'] ?? null);
        $endDate = $formatIndoDate($snapshot['tanggal_selesai'] ?? null);
        $signatoryName = $snapshot['penandatangan_nama'] ?? ($company['signatory_name'] ?? '');
        $signatoryTitle = $snapshot['penandatangan_jabatan'] ?? ($company['signatory_title'] ?? '');
    @endphp

    <div class="toolbar">
        <div>
            <strong>{{ $isPreview ? 'Pratinjau Surat' : 'Cetak Surat Resmi' }}</strong>
            @if ($document->doc_number)
                — {{ $document->doc_number }}
            @endif
        </div>
        <div class="toolbar-actions">
            @if (! empty($backUrl))
                <a href="{{ $backUrl }}" class="btn">Kembali</a>
            @endif
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <article class="sheet">
        @if ($isPreview)
            <div class="preview-banner">
                PRATINJAU DRAFT — Dokumen ini belum diterbitkan secara resmi dan belum memiliki nomor surat.
            </div>
        @endif

        <header class="letterhead">
            <h1 class="letterhead-name">{{ $company['name'] ?: '[Nama Perusahaan]' }}</h1>
            @if (! empty($company['branch']))
                <p class="letterhead-branch">{{ $company['branch'] }}</p>
            @endif
            @if (! empty($company['address']))
                <p class="letterhead-meta">{{ $company['address'] }}</p>
            @endif
            @if (! empty($company['phone']) || ! empty($company['email']))
                <p class="letterhead-meta">
                    @if (! empty($company['phone']))
                        Telepon: {{ $company['phone'] }}
                    @endif
                    @if (! empty($company['phone']) && ! empty($company['email']))
                        &nbsp;|&nbsp;
                    @endif
                    @if (! empty($company['email']))
                        Email: {{ $company['email'] }}
                    @endif
                </p>
            @endif
        </header>

        <section class="doc-title">
            <h2>Surat Penerimaan Magang (Letter of Acceptance)</h2>
            <p class="doc-number">
                Nomor: {{ $document->doc_number ?? '[Belum Diterbitkan]' }}
            </p>
        </section>

        <p class="paragraph">
            Dengan hormat,
        </p>

        <p class="paragraph">
            Berdasarkan hasil seleksi dan peninjauan lamaran program magang di {{ $company['name'] ?: 'perusahaan kami' }}@if (! empty($company['branch'])) {{ $company['branch'] }}@endif, dengan ini kami menerangkan bahwa peserta di bawah ini dinyatakan <strong>diterima</strong> untuk mengikuti program magang dengan rincian sebagai berikut:
        </p>

        <table class="details-table">
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="colon">:</td>
                <td>{{ $snapshot['nama_tampil'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Perguruan Tinggi / Instansi</td>
                <td class="colon">:</td>
                <td>{{ $snapshot['kampus'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Program Studi / Jurusan</td>
                <td class="colon">:</td>
                <td>{{ $snapshot['jurusan'] ?? '-' }}</td>
            </tr>
            @if (! empty($snapshot['nim']))
                <tr>
                    <td class="label">Nomor Induk Mahasiswa (NIM)</td>
                    <td class="colon">:</td>
                    <td>{{ $snapshot['nim'] }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Divisi Penempatan</td>
                <td class="colon">:</td>
                <td>{{ $snapshot['divisi'] ?? '-' }}</td>
            </tr>
            @if (! empty($snapshot['mentor']))
                <tr>
                    <td class="label">Pembimbing / Mentor</td>
                    <td class="colon">:</td>
                    <td>{{ $snapshot['mentor'] }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Periode Magang</td>
                <td class="colon">:</td>
                <td>{{ $startDate }} s.d. {{ $endDate }}</td>
            </tr>
        </table>

        @if (! empty($snapshot['catatan']))
            <p class="paragraph">
                Catatan: {{ $snapshot['catatan'] }}
            </p>
        @endif

        <p class="paragraph">
            Peserta magang diharapkan mematuhi seluruh tata tertib, jadwal kehadiran, dan ketentuan kerahasiaan yang berlaku selama pelaksanaan program magang.
        </p>

        <p class="paragraph">
            Demikian surat penerimaan ini dibuat agar dapat dipergunakan sebagaimana mestinya. Atas perhatian dan kerja sama yang baik, kami ucapkan terima kasih.
        </p>

        <section class="signature-block">
            <p style="margin: 0;">
                {{ $company['letter_city'] ?: '[Kota]' }}, {{ $letterDate }}
            </p>
            <p style="margin: 2px 0 0;">
                {{ $company['name'] ?: '[Nama Perusahaan]' }}
            </p>
            <div class="signature-space"></div>
            <p class="signature-name">{{ $signatoryName ?: '[Nama Penandatangan]' }}</p>
            <p class="signature-title">{{ $signatoryTitle ?: '[Jabatan Penandatangan]' }}</p>
        </section>
    </article>

    @if (! $isPreview && request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
</body>
</html>
