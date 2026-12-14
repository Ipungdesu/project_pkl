<?php

namespace App\Console\Commands;

use App\Support\FileStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SyncStorageToSharedCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'storage:sync-to-shared {--dry-run : Simulasikan penyalinan tanpa menulis file ke disk bersama}';

    /**
     * @var string
     */
    protected $description = 'Salin file unggahan dari disk lokal (public & local) ke disk penyimpanan bersama secara idempoten';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $publicTarget = FileStorage::publicDiskName();
        $privateTarget = FileStorage::privateDiskName();

        $this->info('Mode: '.($dryRun ? 'DRY-RUN (tidak menulis file)' : 'LIVE'));
        $this->line("Target disk publik: public -> {$publicTarget}");
        $this->line("Target disk privat: local -> {$privateTarget}");

        $copied = 0;
        $skipped = 0;
        $failed = 0;
        /** @var array<int, string> $missingPaths */
        $missingPaths = [];

        $scopes = [
            [
                'label' => 'public',
                'source' => 'public',
                'target' => $publicTarget,
                'visibility' => 'public',
                'paths' => $this->collectPublicPaths(),
            ],
            [
                'label' => 'private',
                'source' => 'local',
                'target' => $privateTarget,
                'visibility' => 'private',
                'paths' => $this->collectPrivatePaths(),
            ],
        ];

        foreach ($scopes as $scope) {
            if ($scope['target'] === $scope['source']) {
                $this->warn("Disk {$scope['label']} masih mengarah ke disk lokal ({$scope['source']}); dilewati.");

                continue;
            }

            $sourceDisk = Storage::disk($scope['source']);
            $targetDisk = Storage::disk($scope['target']);

            foreach ($scope['paths'] as $path) {
                try {
                    if ($targetDisk->exists($path)) {
                        $skipped++;

                        continue;
                    }

                    if (! $sourceDisk->exists($path)) {
                        $missingPaths[] = "[{$scope['label']}] {$path}";

                        continue;
                    }

                    if ($dryRun) {
                        $copied++;

                        continue;
                    }

                    $stream = $sourceDisk->readStream($path);
                    if (! is_resource($stream)) {
                        $missingPaths[] = "[{$scope['label']}] {$path}";

                        continue;
                    }

                    try {
                        $written = $targetDisk->writeStream($path, $stream, [
                            'visibility' => $scope['visibility'],
                        ]);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }

                    if ($written) {
                        $copied++;
                    } else {
                        $failed++;
                        $this->error("Gagal menyalin [{$scope['label']}] {$path}.");
                    }
                } catch (Throwable) {
                    $failed++;
                    $this->error("Gagal menyalin [{$scope['label']}] {$path} karena kesalahan akses penyimpanan.");
                }
            }
        }

        $missingCount = count($missingPaths);
        $this->newLine();
        $this->info("Ringkasan sinkronisasi: Disalin={$copied}, Dilewati={$skipped}, Hilang={$missingCount}".($failed > 0 ? ", Gagal={$failed}" : ''));

        if ($missingPaths !== []) {
            $this->warn('Daftar path yang tidak ditemukan di disk lokal:');
            foreach ($missingPaths as $missingPath) {
                $this->line(' - '.$missingPath);
            }
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function collectPublicPaths(): array
    {
        /** @var array<int, string> $rawPaths */
        $rawPaths = [];

        $directSources = [
            ['job_openings', 'image_path'],
            ['carousel_slides', 'image_path'],
            ['gallery_items', 'image_path'],
            ['profiles', 'photo_path'],
        ];

        foreach ($directSources as [$table, $column]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $values = DB::table($table)
                ->whereNotNull($column)
                ->pluck($column)
                ->all();

            foreach ($values as $value) {
                if (is_string($value)) {
                    $rawPaths[] = $value;
                }
            }
        }

        if (Schema::hasTable('document_templates')) {
            $templates = DB::table('document_templates')
                ->whereNotNull('html_template')
                ->pluck('html_template')
                ->all();

            foreach ($templates as $htmlTemplate) {
                if (! is_string($htmlTemplate)) {
                    continue;
                }

                $decoded = json_decode($htmlTemplate, true);
                if (! is_array($decoded)) {
                    continue;
                }

                foreach (['background_path', 'signature_path'] as $key) {
                    $candidate = $decoded[$key] ?? null;
                    if (is_string($candidate)) {
                        $rawPaths[] = $candidate;
                    }
                }
            }
        }

        return $this->normalizeUniquePaths($rawPaths);
    }

    /**
     * @return array<int, string>
     */
    private function collectPrivatePaths(): array
    {
        /** @var array<int, string> $rawPaths */
        $rawPaths = [];

        $directSources = [
            ['application_documents', 'file_path'],
            ['issued_documents', 'file_path'],
        ];

        foreach ($directSources as [$table, $column]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $values = DB::table($table)
                ->whereNotNull($column)
                ->pluck($column)
                ->all();

            foreach ($values as $value) {
                if (is_string($value)) {
                    $rawPaths[] = $value;
                }
            }
        }

        return $this->normalizeUniquePaths($rawPaths);
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private function normalizeUniquePaths(array $paths): array
    {
        /** @var array<string, true> $unique */
        $unique = [];

        foreach ($paths as $path) {
            $trimmed = trim($path);
            if ($trimmed === '' || str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
                continue;
            }

            $normalized = ltrim($trimmed, '/');
            if ($normalized !== '') {
                $unique[$normalized] = true;
            }
        }

        return array_keys($unique);
    }
}
