<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CalonNasabah;
use App\Models\DashboardDailyStat;
use App\Models\EtlRun;
use App\Models\IssuedDocument;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DashboardController extends Controller
{
    /**
     * Tampilkan Beranda Executive Information System (EIS).
     */
    public function index(Request $request): View
    {
        $this->authorizePanel($request->user());

        $filters = $request->validate([
            'type' => ['nullable', 'in:all,magang,kerja'],
            'period' => ['nullable', 'in:7,30,90'],
            'drill_job_id' => ['nullable', 'integer', 'exists:job_openings,id'],
            'drill_status' => ['nullable', 'in:all,submitted,in_review,interview,accepted,rejected'],
        ]);

        $typeFilter = $filters['type'] ?? 'all';
        $periodDays = (int) ($filters['period'] ?? 30);
        $drillJobId = isset($filters['drill_job_id']) ? (int) $filters['drill_job_id'] : null;
        $drillStatus = $filters['drill_status'] ?? 'all';

        $startDate = now()->subDays($periodDays)->startOfDay();

        // 1. KPI Real dari Basis Data
        $typeConstraint = $typeFilter === 'all' ? '1 = 1' : 'job_openings.type = ?';
        $typeBindings = $typeFilter === 'all' ? [] : [$typeFilter];
        $applicationMetrics = Application::query()
            ->join('job_openings', 'applications.job_opening_id', '=', 'job_openings.id')
            ->where('applications.status', '!=', 'draft')
            ->selectRaw(
                "COUNT(CASE WHEN {$typeConstraint} THEN 1 END) AS total_pelamar,
                COUNT(CASE WHEN {$typeConstraint} AND DATE(COALESCE(applications.submitted_at, applications.created_at)) = ? THEN 1 END) AS pelamar_today,
                COUNT(CASE WHEN {$typeConstraint} AND applications.status IN (?, ?) THEN 1 END) AS pelamar_pending,
                COUNT(CASE WHEN {$typeConstraint} AND applications.status = ? THEN 1 END) AS accepted_count,
                COUNT(CASE WHEN {$typeConstraint} AND applications.status IN (?, ?) THEN 1 END) AS decided_count,
                COUNT(CASE WHEN job_openings.type = ? THEN 1 END) AS magang_count,
                COUNT(CASE WHEN job_openings.type = ? THEN 1 END) AS kerja_count",
                [
                    ...$typeBindings,
                    ...$typeBindings,
                    now()->toDateString(),
                    ...$typeBindings,
                    'submitted',
                    'in_review',
                    ...$typeBindings,
                    'accepted',
                    ...$typeBindings,
                    'accepted',
                    'rejected',
                    'magang',
                    'kerja',
                ],
            )
            ->firstOrFail();
        $totalPelamar = (int) $applicationMetrics->total_pelamar;
        $pelamarToday = (int) $applicationMetrics->pelamar_today;
        $pelamarPending = (int) $applicationMetrics->pelamar_pending;
        $acceptedCount = (int) $applicationMetrics->accepted_count;
        $decidedCount = (int) $applicationMetrics->decided_count;
        $conversionRate = $decidedCount > 0 ? round(($acceptedCount / $decidedCount) * 100, 1) : 0.0;
        $magangCount = (int) $applicationMetrics->magang_count;
        $kerjaCount = (int) $applicationMetrics->kerja_count;

        $totalNasabah = 0;
        $nasabahToday = 0;
        try {
            $nasabahMetrics = CalonNasabah::query()
                ->selectRaw(
                    'COUNT(*) AS total_nasabah,
                    COUNT(CASE WHEN DATE(created_at) = ? THEN 1 END) AS nasabah_today',
                    [now()->toDateString()],
                )
                ->firstOrFail();
            $totalNasabah = (int) $nasabahMetrics->total_nasabah;
            $nasabahToday = (int) $nasabahMetrics->nasabah_today;
        } catch (Throwable) {
            // Tabel calon_nasabahs opsional jika belum dimigrasi
        }

        $certificateMetrics = IssuedDocument::query()
            ->where('type', 'sertifikat')
            ->selectRaw(
                'COUNT(CASE WHEN status = ? THEN 1 END) AS total_sertifikat,
                COUNT(CASE WHEN status = ? THEN 1 END) AS sertifikat_ready',
                ['issued', 'requested'],
            )
            ->firstOrFail();
        $totalSertifikat = (int) $certificateMetrics->total_sertifikat;
        $sertifikatReady = (int) $certificateMetrics->sertifikat_ready;

        // 2. Data ETL & BI (dashboard_daily_stats + etl_runs)
        $latestEtlRun = EtlRun::query()
            ->latest('started_at')
            ->first(['id', 'status', 'started_at', 'finished_at', 'rows_loaded', 'error_message']);

        $etlStatsQuery = DashboardDailyStat::query()
            ->where('stat_date', '>=', $startDate->toDateString())
            ->when($typeFilter !== 'all', fn (Builder $q) => $q->where('type', $typeFilter));

        $avgReviewDays = (clone $etlStatsQuery)->whereNotNull('avg_review_days')->avg('avg_review_days');

        $kpi = [
            'total_pelamar' => $totalPelamar,
            'pelamar_today' => '+'.$pelamarToday.' Hari Ini',
            'pelamar_pending' => $pelamarPending,
            'total_nasabah' => $totalNasabah,
            'nasabah_today' => '+'.$nasabahToday.' Hari Ini',
            'total_sertifikat' => $totalSertifikat,
            'sertifikat_ready' => $sertifikatReady,
            'conversion_rate' => number_format($conversionRate, 1).'%',
            'conversion_numeric' => $conversionRate,
            'avg_review_days' => $avgReviewDays !== null ? number_format((float) $avgReviewDays, 1).' Hari' : '0.0 Hari',
        ];

        // Agregasi Timeline Harian untuk Grafik Tren BI
        $timelineRows = (clone $etlStatsQuery)
            ->selectRaw('stat_date, SUM(submitted) as total_submitted, SUM(accepted) as total_accepted, SUM(rejected) as total_rejected')
            ->groupBy('stat_date')
            ->orderBy('stat_date')
            ->get();

        // Agregasi Per Lowongan untuk Tabel BI + Drilldown Trigger
        $jobBreakdown = (clone $etlStatsQuery)
            ->with('jobOpening:id,title,type,is_active')
            ->selectRaw('job_opening_id, type, SUM(submitted) as total_submitted, SUM(accepted) as total_accepted, SUM(rejected) as total_rejected, AVG(avg_review_days) as avg_days')
            ->groupBy('job_opening_id', 'type')
            ->orderByDesc('total_submitted')
            ->get();

        // Komposisi Pipeline Nyata (Donut Chart)
        $totalAllType = $magangCount + $kerjaCount;

        $composition = [
            'total' => $totalAllType,
            'magang_count' => $magangCount,
            'magang_pct' => $totalAllType > 0 ? round(($magangCount / $totalAllType) * 100, 1) : 0,
            'kerja_count' => $kerjaCount,
            'kerja_pct' => $totalAllType > 0 ? round(($kerjaCount / $totalAllType) * 100, 1) : 0,
        ];

        // 3. Drilldown Detail Pelamar sesuai filter aktif
        $selectedDrillJob = $drillJobId ? JobOpening::query()->find($drillJobId, ['id', 'title', 'type']) : null;

        $drilldownApplications = Application::query()
            ->with(['applicant:id,name,email', 'applicant.profile:id,user_id,full_name', 'applicant.internDetail:id,user_id,university', 'jobOpening:id,title,type'])
            ->where('status', '!=', 'draft')
            ->whereRaw('COALESCE(submitted_at, created_at) >= ?', [$startDate])
            ->when($typeFilter !== 'all', fn (Builder $q) => $q->whereHas('jobOpening', fn (Builder $jq) => $jq->where('type', $typeFilter)))
            ->when($drillJobId !== null, fn (Builder $q) => $q->where('job_opening_id', $drillJobId))
            ->when($drillStatus !== 'all', fn (Builder $q) => $q->where('status', $drillStatus))
            ->latest('submitted_at')
            ->latest('id')
            ->take(12)
            ->get();

        // 4. Antrean Review & Live Audit Log Real
        $pendingReviews = Application::query()
            ->whereIn('status', ['submitted', 'in_review'])
            ->with(['applicant:id,name,email', 'applicant.profile:id,user_id,full_name', 'applicant.internDetail:id,user_id,university', 'jobOpening:id,title,type'])
            ->latest('submitted_at')
            ->latest('id')
            ->take(5)
            ->get();

        $recentActivities = ActivityLog::query()
            ->with('user:id,name')
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'kpi' => $kpi,
            'latestEtlRun' => $latestEtlRun,
            'timelineRows' => $timelineRows,
            'jobBreakdown' => $jobBreakdown,
            'composition' => $composition,
            'drilldownApplications' => $drilldownApplications,
            'selectedDrillJob' => $selectedDrillJob,
            'pendingReviews' => $pendingReviews,
            'recentActivities' => $recentActivities,
            'typeFilter' => $typeFilter,
            'periodDays' => $periodDays,
            'drillJobId' => $drillJobId,
            'drillStatus' => $drillStatus,
        ]);
    }

    /**
     * Jalankan proses ETL secara manual dari Dashboard SIE.
     */
    public function runEtl(Request $request): RedirectResponse
    {
        $this->authorizePanel($request->user());

        $exitCode = Artisan::call('etl:run', ['--days' => 90]);

        ActivityLog::create([
            'user_id' => $request->user()?->getKey(),
            'category' => 'admin',
            'action' => 'etl_executed',
            'entity_type' => 'etl_runs',
            'ip_address' => $request->ip(),
            'metadata' => ['exit_code' => $exitCode],
        ]);

        if ($exitCode !== 0) {
            return back()->with('error', 'Proses ETL gagal dijalankan. Periksa tabel etl_runs untuk detailnya.');
        }

        return back()->with('success', 'Proses ETL SIE berhasil dijalankan dan tabel ringkasan telah diperbarui.');
    }

    /**
     * Ekspor laporan SIE (agregasi BI & rincian pelamar) dalam format CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizePanel($request->user());

        $typeFilter = (string) $request->input('type', 'all');
        $periodDays = in_array((int) $request->input('period', 30), [7, 30, 90], true) ? (int) $request->input('period', 30) : 30;
        $startDate = now()->subDays($periodDays)->startOfDay();

        $stats = DashboardDailyStat::query()
            ->with('jobOpening:id,title,type')
            ->where('stat_date', '>=', $startDate->toDateString())
            ->when(in_array($typeFilter, ['magang', 'kerja'], true), fn (Builder $q) => $q->where('type', $typeFilter))
            ->orderByDesc('stat_date')
            ->get();

        $filename = 'laporan-sie-ewf-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($stats, $periodDays, $typeFilter): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Laporan Sistem Informasi Eksekutif (SIE) - PT Equityworld Futures']);
            fputcsv($handle, ['Periode', "{$periodDays} Hari Terakhir", 'Kategori', strtoupper($typeFilter), 'Diekspor Pada', now()->format('Y-m-d H:i:s')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Tanggal Statistik', 'Lowongan', 'Tipe', 'Masuk (Submitted)', 'Diterima (Accepted)', 'Ditolak (Rejected)', 'Rata-rata Review (Hari)']);

            foreach ($stats as $row) {
                fputcsv($handle, [
                    $row->stat_date?->format('Y-m-d') ?? '-',
                    $row->jobOpening?->title ?? 'Lowongan #'.$row->job_opening_id,
                    ucfirst($row->type),
                    $row->submitted,
                    $row->accepted,
                    $row->rejected,
                    $row->avg_review_days ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function authorizePanel(?User $user): void
    {
        abort_unless($user && ($user->isAdmin() || $user->isOperator()), 403);
    }
}
