<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantManagementController extends Controller
{
    /**
     * Tampilkan data pelamar program magang & posisi fulltime.
     */
    public function index(Request $request): View
    {
        $this->authorizePanel($request->user());

        $baseQuery = Application::query()->where('status', '!=', 'draft');

        $applicationMetrics = (clone $baseQuery)
            ->selectRaw(
                'COUNT(*) AS total_masuk,
                COUNT(CASE WHEN DATE(COALESCE(submitted_at, created_at)) = ? THEN 1 END) AS today_count,
                COUNT(CASE WHEN status IN (?, ?) THEN 1 END) AS menunggu_review,
                COUNT(CASE WHEN status = ? THEN 1 END) AS disetujui,
                COUNT(CASE WHEN status = ? THEN 1 END) AS wawancara,
                COUNT(CASE WHEN status IN (?, ?) THEN 1 END) AS decided_count',
                [now()->toDateString(), 'submitted', 'in_review', 'accepted', 'interview', 'accepted', 'rejected'],
            )
            ->firstOrFail();

        $totalMasuk = (int) $applicationMetrics->total_masuk;
        $todayCount = (int) $applicationMetrics->today_count;
        $menungguReview = (int) $applicationMetrics->menunggu_review;
        $disetujui = (int) $applicationMetrics->disetujui;
        $wawancara = (int) $applicationMetrics->wawancara;
        $decided = (int) $applicationMetrics->decided_count;
        $lolosPct = $decided > 0 ? number_format(($disetujui / $decided) * 100, 1).'% Lolos' : '0.0% Lolos';

        $metrics = [
            'total_masuk' => $totalMasuk,
            'total_today' => '+'.$todayCount.' Hari Ini',
            'menunggu_review' => $menungguReview,
            'disetujui' => $disetujui,
            'lolos_pct' => $lolosPct,
            'wawancara' => $wawancara,
        ];

        $magangApplicants = Application::query()
            ->where('status', '!=', 'draft')
            ->whereHas('jobOpening', fn ($q) => $q->where('type', 'magang'))
            ->with(['applicant.profile', 'applicant.internDetail', 'jobOpening'])
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10, ['*'], 'magang_page')
            ->withQueryString();

        $fulltimeApplicants = Application::query()
            ->where('status', '!=', 'draft')
            ->whereHas('jobOpening', fn ($q) => $q->where('type', 'kerja'))
            ->with(['applicant.profile', 'jobOpening'])
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10, ['*'], 'fulltime_page')
            ->withQueryString();

        return view('admin.pendaftar', [
            'metrics' => $metrics,
            'magangApplicants' => $magangApplicants,
            'fulltimeApplicants' => $fulltimeApplicants,
        ]);
    }

    /**
     * Update status persetujuan berkas pelamar.
     */
    public function updateStatus(Request $request, Application $application): RedirectResponse
    {
        $this->authorizePanel($request->user());
        abort_if($application->status === 'draft', 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'in_review', 'interview', 'accepted', 'rejected'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'];

        if ($newStatus === 'accepted') {
            if (! $application->canTransitionTo('accepted')) {
                return back()->with('error', 'Lamaran ini tidak dapat langsung disetujui pada status saat ini.');
            }

            $application->accept($request->user(), $validated['admin_note'] ?? null);

            return back()->with('success', 'Pelamar berhasil disetujui.');
        }

        if ($newStatus === 'rejected') {
            if (! $application->canTransitionTo('rejected')) {
                return back()->with('error', 'Lamaran ini tidak dapat ditolak pada status saat ini.');
            }

            $application->reject($request->user(), $validated['admin_note'] ?? null);

            return back()->with('success', 'Lamaran berhasil ditolak.');
        }

        DB::transaction(function () use ($request, $application, $validated, $newStatus): void {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->getKey());
            $oldStatus = $locked->status;

            $locked->forceFill([
                'status' => $newStatus,
                'reviewed_by' => $request->user()?->getKey(),
                'reviewed_at' => now(),
                'admin_note' => $validated['admin_note'] ?? $locked->admin_note,
            ])->save();

            ApplicationStatusHistory::create([
                'application_id' => $locked->getKey(),
                'changed_by' => $request->user()?->getKey(),
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'note' => $validated['admin_note'] ?? null,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()?->getKey(),
                'category' => 'application',
                'action' => 'status_updated',
                'entity_type' => 'applications',
                'entity_id' => $locked->id,
                'ip_address' => $request->ip(),
                'metadata' => ['from' => $oldStatus, 'to' => $newStatus],
            ]);
        });

        return back()->with('success', "Status berkas lamaran berhasil diubah menjadi: {$newStatus}.");
    }

    /**
     * Ekspor rekap pendaftar magang & fulltime ke CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizePanel($request->user());

        $rows = Application::query()
            ->where('status', '!=', 'draft')
            ->with(['applicant.profile', 'applicant.internDetail', 'jobOpening'])
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $filename = 'rekap-pendaftar-ewf-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nama Pelamar', 'Email', 'Kategori', 'Lowongan', 'Universitas', 'Jurusan', 'Status', 'Tanggal Masuk']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->applicant?->profile?->full_name ?? $row->applicant?->name ?? '-',
                    $row->applicant?->email ?? '-',
                    $row->jobOpening?->type ?? '-',
                    $row->jobOpening?->title ?? '-',
                    $row->applicant?->internDetail?->university ?? '-',
                    $row->applicant?->internDetail?->major ?? '-',
                    $row->status,
                    ($row->submitted_at ?? $row->created_at)?->format('Y-m-d H:i') ?? '-',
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
