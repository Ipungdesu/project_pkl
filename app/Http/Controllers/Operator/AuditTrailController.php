<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\IndexAuditRequest;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditTrailController extends Controller
{
    private const EXPORT_LIMIT = 10000;

    /**
     * @var array<string, string>
     */
    private const CATEGORY_LABELS = [
        'auth' => 'Autentikasi',
        'security' => 'Keamanan',
        'application' => 'Lamaran',
        'document' => 'Dokumen',
        'admin' => 'Administrasi',
    ];

    /**
     * @var array<string, string>
     */
    private const ACTION_LABELS = [
        'login_success' => 'Login berhasil',
        'login_failed' => 'Login gagal',
        'lockout' => 'Akun terkunci',
        'otp_failed' => 'OTP gagal',
        'admin_created' => 'Admin dibuat',
        'admin_updated' => 'Admin diperbarui',
        'user_suspended' => 'Akun ditangguhkan',
        'user_activated' => 'Akun diaktifkan',
        'password_reset_issued' => 'Kredensial direset',
        'audit_exported' => 'Audit diekspor',
    ];

    /**
     * @var array<string, string>
     */
    private const ENTITY_LABELS = [
        'users' => 'Akun pengguna',
        'applications' => 'Lamaran',
        'job_openings' => 'Lowongan',
        'activity_logs' => 'Log aktivitas',
        'documents' => 'Dokumen',
    ];

    /**
     * @var array<string, string>
     */
    private const METADATA_LABELS = [
        'name' => 'Nama',
        'email' => 'Email',
        'role' => 'Role',
        'target_role' => 'Role target',
        'changed_fields' => 'Kolom berubah',
        'reason' => 'Alasan',
        'status' => 'Status',
        'title' => 'Judul',
        'type' => 'Jenis',
        'is_active' => 'Aktif',
        'rows_loaded' => 'Baris dimuat',
    ];

    public function index(IndexAuditRequest $request): View
    {
        $filters = [
            'time' => $request->validated('time') ?: 'all',
            'category' => $request->validated('category'),
            'search' => $request->validated('search'),
        ];

        $logs = $this->filteredQuery($filters)
            ->with('user:id,name,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ActivityLog $log): ActivityLog => $this->present($log));

        return view('operator.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
        ]);
    }

    public function export(IndexAuditRequest $request): StreamedResponse
    {
        $filters = [
            'time' => $request->validated('time') ?: 'all',
            'category' => $request->validated('category'),
            'search' => $request->validated('search'),
        ];

        $exportLog = DB::transaction(fn (): ActivityLog => ActivityLog::create([
            'user_id' => $request->user()->getKey(),
            'category' => 'admin',
            'action' => 'audit_exported',
            'entity_type' => 'activity_logs',
            'ip_address' => $request->ip(),
            'metadata' => [
                'time' => $filters['time'],
                'category' => $filters['category'],
                'row_limit' => self::EXPORT_LIMIT,
            ],
        ]));

        $logs = $this->filteredQuery($filters)
            ->leftJoin('users as actors', 'activity_logs.user_id', '=', 'actors.id')
            ->where('activity_logs.id', '!=', $exportLog->getKey())
            ->select([
                'activity_logs.*',
                'actors.name as actor_name',
                'actors.role as actor_role',
            ])
            ->orderByDesc('activity_logs.created_at')
            ->orderByDesc('activity_logs.id')
            ->limit(self::EXPORT_LIMIT);

        return response()->streamDownload(function () use ($logs): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new RuntimeException('Unable to open the audit export stream.');
            }

            try {
                $this->writeCsvRow($stream, [
                    'Waktu',
                    'Pelaku',
                    'Role Pelaku',
                    'Modul',
                    'Aksi',
                    'Detail',
                    'IP',
                ]);

                foreach ($logs->cursor() as $log) {
                    $this->writeCsvRow($stream, [
                        $log->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '',
                        $log->actor_name ?? 'Sistem/Anonim',
                        $log->actor_role ?? '',
                        $this->categoryLabel($log->category),
                        $this->actionLabel($log->action),
                        $this->detail($log),
                        $log->ip_address ?? '',
                    ]);
                }
            } finally {
                fclose($stream);
            }
        }, 'audit-trail-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array{time: string, category: ?string, search: ?string}  $filters
     * @return Builder<ActivityLog>
     */
    private function filteredQuery(array $filters): Builder
    {
        $query = ActivityLog::query();

        if ($filters['time'] === '1h') {
            $query->where('created_at', '>=', now('Asia/Jakarta')->subHour()->utc());
        } elseif ($filters['time'] === 'today') {
            $jakartaNow = now('Asia/Jakarta');
            $query->whereBetween('created_at', [
                $jakartaNow->copy()->startOfDay()->utc(),
                $jakartaNow->copy()->endOfDay()->utc(),
            ]);
        } elseif ($filters['time'] === '7d') {
            $query->where('created_at', '>=', now('Asia/Jakarta')->subDays(7)->utc());
        }

        if ($filters['category'] !== null) {
            $query->where('category', $filters['category']);
        }

        if ($filters['search'] !== null && $filters['search'] !== '') {
            $search = Str::lower($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->whereRaw('LOWER(action) LIKE ?', ['%'.$search.'%'])
                    ->orWhereRaw('LOWER(ip_address) LIKE ?', ['%'.$search.'%'])
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->whereRaw('LOWER(name) LIKE ?', ['%'.$search.'%'])
                            ->orWhereRaw('LOWER(email) LIKE ?', ['%'.$search.'%']);
                    });
            });
        }

        return $query;
    }

    private function present(ActivityLog $log): ActivityLog
    {
        $log->setAttribute('category_label', $this->categoryLabel($log->category));
        $log->setAttribute('action_label', $this->actionLabel($log->action));
        $log->setAttribute('metadata_summary', $this->metadataSummary($log->metadata));
        $log->setAttribute('detail_summary', $this->detail($log));

        return $log;
    }

    private function categoryLabel(string $category): string
    {
        return self::CATEGORY_LABELS[$category] ?? Str::headline($category);
    }

    private function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? Str::headline($action);
    }

    private function detail(ActivityLog $log): string
    {
        $details = [];

        if ($log->entity_type !== null) {
            $entityType = self::ENTITY_LABELS[$log->entity_type] ?? Str::headline($log->entity_type);
            $details[] = $entityType.($log->entity_id === null ? '' : ' #'.$log->entity_id);
        }

        foreach ($this->metadataSummary($log->metadata) as $label => $value) {
            $details[] = $label.': '.$value;
        }

        return implode(' · ', $details);
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, string>
     */
    private function metadataSummary(?array $metadata): array
    {
        $summary = [];

        foreach (self::METADATA_LABELS as $key => $label) {
            if (! array_key_exists($key, $metadata ?? [])) {
                continue;
            }

            $value = $metadata[$key];

            if (is_array($value)) {
                $value = implode(', ', array_map(
                    static fn (mixed $item): string => (string) $item,
                    array_filter($value, 'is_scalar'),
                ));
            } elseif (is_bool($value)) {
                $value = $value ? 'Ya' : 'Tidak';
            } elseif (! is_scalar($value)) {
                continue;
            }

            $summary[$label] = Str::limit((string) $value, 120);
        }

        return $summary;
    }

    /**
     * @param  resource  $stream
     * @param  list<string>  $cells
     */
    private function writeCsvRow($stream, array $cells): void
    {
        $safeCells = array_map(fn (string $cell): string => $this->escapeCsvCell($cell), $cells);

        if (fputcsv($stream, $safeCells, ',', '"', '') === false) {
            throw new RuntimeException('Unable to write the audit export row.');
        }
    }

    private function escapeCsvCell(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
