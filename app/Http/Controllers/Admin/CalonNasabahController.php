<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CalonNasabah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CalonNasabahController extends Controller
{
    /**
     * Tampilkan data calon nasabah EWF.
     */
    public function index(Request $request): View
    {
        $this->authorizePanel($request->user());

        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'terbaru');

        $query = CalonNasabah::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('telepon', 'ilike', "%{$search}%");
            });
        }

        match ($sort) {
            'terlama' => $query->orderBy('tanggal_registrasi', 'asc')->orderBy('id', 'asc'),
            'abjad' => $query->orderBy('nama', 'asc'),
            default => $query->orderBy('tanggal_registrasi', 'desc')->orderBy('id', 'desc'),
        };

        $calonNasabahs = $query->paginate(15)->withQueryString();

        $nasabahMetrics = CalonNasabah::query()
            ->selectRaw(
                'COUNT(*) AS total_stats,
                COUNT(CASE WHEN tanggal_registrasi BETWEEN ? AND ? THEN 1 END) AS new_count',
                [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            )
            ->firstOrFail();
        $totalStats = (int) $nasabahMetrics->total_stats;
        $newCount = (int) $nasabahMetrics->new_count;

        return view('admin.calon-nasabah', [
            'calonNasabahs' => $calonNasabahs,
            'search' => $search,
            'sort' => $sort,
            'totalStats' => $totalStats,
            'newCount' => $newCount,
        ]);
    }

    /**
     * Simpan pendaftaran calon nasabah baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizePanel($request->user());

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'telepon' => ['required', 'string', 'max:50'],
            'tanggal' => ['required', 'date'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $nasabah = CalonNasabah::create([
            'nama' => $validated['nama'],
            'telepon' => $validated['telepon'],
            'tanggal_registrasi' => $validated['tanggal'],
            'status' => $validated['status'] ?? 'Reguler',
            'created_by' => $request->user()?->getKey(),
        ]);

        ActivityLog::create([
            'user_id' => $request->user()?->getKey(),
            'category' => 'compliance',
            'action' => 'calon_nasabah_created',
            'entity_type' => 'calon_nasabahs',
            'entity_id' => $nasabah->id,
            'ip_address' => $request->ip(),
            'metadata' => ['nama' => $nasabah->nama, 'telepon' => $nasabah->telepon],
        ]);

        return redirect()->route('admin.calon-nasabah.index')
            ->with('success', "Data calon nasabah {$nasabah->nama} berhasil didaftarkan ke sistem EWF.");
    }

    /**
     * Ekspor data calon nasabah ke CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizePanel($request->user());

        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'terbaru');

        $query = CalonNasabah::query();
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'ilike', "%{$search}%")
                    ->orWhere('telepon', 'ilike', "%{$search}%");
            });
        }

        match ($sort) {
            'terlama' => $query->orderBy('tanggal_registrasi', 'asc')->orderBy('id', 'asc'),
            'abjad' => $query->orderBy('nama', 'asc'),
            default => $query->orderBy('tanggal_registrasi', 'desc')->orderBy('id', 'desc'),
        };

        $rows = $query->get();
        $filename = 'calon-nasabah-ewf-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nama Calon Nasabah', 'No. Telepon', 'Tanggal Registrasi', 'Status']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->nama,
                    $row->telepon,
                    $row->tanggal_registrasi?->format('Y-m-d') ?? '-',
                    $row->status ?? 'Reguler',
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
