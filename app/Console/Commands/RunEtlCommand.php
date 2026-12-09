<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\DashboardDailyStat;
use App\Models\EtlRun;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class RunEtlCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'etl:run {--days=90 : Jumlah hari transaksi terakhir yang diagregasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ekstrak dan agregasi data lamaran ke tabel ringkasan SIE (dashboard_daily_stats) serta catat log di etl_runs';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoffDate = now()->subDays($days)->startOfDay();

        $etlRun = EtlRun::create([
            'started_at' => now(),
            'status' => 'running',
            'rows_loaded' => 0,
        ]);

        try {
            $applications = Application::query()
                ->with('jobOpening:id,type')
                ->where('status', '!=', 'draft')
                ->whereRaw('COALESCE(submitted_at, created_at) >= ?', [$cutoffDate])
                ->get(['id', 'job_opening_id', 'status', 'submitted_at', 'reviewed_at', 'created_at']);

            $grouped = [];

            foreach ($applications as $app) {
                if (! $app->job_opening_id || ! $app->jobOpening) {
                    continue;
                }

                $eventDate = ($app->submitted_at ?? $app->created_at ?? now())->toDateString();
                $key = $eventDate.'|'.$app->job_opening_id;

                if (! isset($grouped[$key])) {
                    $grouped[$key] = [
                        'stat_date' => $eventDate,
                        'job_opening_id' => $app->job_opening_id,
                        'type' => $app->jobOpening->type,
                        'submitted' => 0,
                        'accepted' => 0,
                        'rejected' => 0,
                        'review_days' => [],
                    ];
                }

                $grouped[$key]['submitted']++;

                if ($app->status === 'accepted') {
                    $grouped[$key]['accepted']++;
                } elseif ($app->status === 'rejected') {
                    $grouped[$key]['rejected']++;
                }

                if ($app->reviewed_at !== null) {
                    $start = Carbon::parse($app->submitted_at ?? $app->created_at);
                    $end = Carbon::parse($app->reviewed_at);
                    $diffDays = max(0, $start->diffInHours($end) / 24);
                    $grouped[$key]['review_days'][] = $diffDays;
                }
            }

            $rowsLoaded = 0;

            DB::transaction(function () use ($grouped, &$rowsLoaded): void {
                foreach ($grouped as $row) {
                    $avgDays = count($row['review_days']) > 0
                        ? round(array_sum($row['review_days']) / count($row['review_days']), 2)
                        : null;

                    DashboardDailyStat::updateOrCreate(
                        [
                            'stat_date' => $row['stat_date'],
                            'job_opening_id' => $row['job_opening_id'],
                        ],
                        [
                            'type' => $row['type'],
                            'submitted' => $row['submitted'],
                            'accepted' => $row['accepted'],
                            'rejected' => $row['rejected'],
                            'avg_review_days' => $avgDays,
                        ]
                    );

                    $rowsLoaded++;
                }
            });

            try {
                DB::statement('REFRESH MATERIALIZED VIEW mv_monthly_recruitment_summary');
            } catch (Throwable) {
                // Abaikan jika materialized view belum tersedia pada driver/skema tertentu
            }

            $etlRun->forceFill([
                'finished_at' => now(),
                'rows_loaded' => $rowsLoaded,
                'status' => 'success',
            ])->save();

            $this->info("ETL selesai: {$rowsLoaded} baris agregasi dimuat ke dashboard_daily_stats.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $etlRun->forceFill([
                'finished_at' => now(),
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
            ])->save();

            $this->error('ETL gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
