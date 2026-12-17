<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DocumentTemplate;
use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CertificateController extends Controller
{
    /**
     * Tampilkan manajemen & penerbitan sertifikat peserta magang.
     */
    public function index(Request $request): View
    {
        $this->authorizePanel($request->user());

        $filters = $request->validate([
            'tab' => ['nullable', 'in:semua,siap,terbit,revoked'],
            'search' => ['nullable', 'string', 'max:255'],
            'duration' => ['nullable', 'in:all,3,6'],
        ]);

        $statusTab = $filters['tab'] ?? 'semua';
        $search = trim((string) ($filters['search'] ?? ''));
        $duration = $filters['duration'] ?? 'all';

        $baseQuery = IssuedDocument::query()->where('type', 'sertifikat');
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $certificateCounts = (clone $baseQuery)
            ->selectRaw(
                'COUNT(*) AS total,
                COUNT(CASE WHEN status = ? THEN 1 END) AS ready,
                COUNT(CASE WHEN status = ? THEN 1 END) AS issued,
                COUNT(CASE WHEN status = ? THEN 1 END) AS revoked,
                COUNT(CASE WHEN status = ? AND issued_at BETWEEN ? AND ? THEN 1 END) AS issued_this_month',
                ['requested', 'issued', 'revoked', 'issued', $monthStart, $monthEnd],
            )
            ->firstOrFail();
        $counts = [
            'semua' => (int) $certificateCounts->total,
            'siap' => (int) $certificateCounts->ready,
            'terbit' => (int) $certificateCounts->issued,
            'revoked' => (int) $certificateCounts->revoked,
        ];
        $issuedThisMonth = (int) $certificateCounts->issued_this_month;

        $placementCounts = InternPlacement::query()
            ->selectRaw(
                'COUNT(*) AS total,
                COUNT(CASE WHEN status = ? THEN 1 END) AS active,
                COUNT(CASE WHEN status = ? THEN 1 END) AS completed',
                ['active', 'completed'],
            )
            ->firstOrFail();
        $totalPlacements = (int) $placementCounts->total;
        $activePlacements = (int) $placementCounts->active;
        $completedPlacements = (int) $placementCounts->completed;

        $metrics = [
            'total_terbit' => $counts['terbit'],
            'terbit_month' => '+'.$issuedThisMonth.' Bln Ini',
            'siap_terbit' => $counts['siap'],
            'sedang_berjalan' => $activePlacements,
            'kelulusan_rate' => $totalPlacements > 0
                ? number_format(($completedPlacements / $totalPlacements) * 100, 1).'%'
                : '0.0%',
            'total_placements' => $totalPlacements,
        ];

        $certificates = $this->filteredCertificatesQuery($statusTab, $search, $duration)
            ->with([
                'placement.application.applicant.profile',
                'placement.application.applicant.internDetail',
                'placement.application.jobOpening:id,title',
                'issuer:id,name',
                'template:id,name',
            ])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $availablePlacements = InternPlacement::query()
            ->with([
                'application.applicant.profile',
                'application.applicant.internDetail',
                'application.jobOpening:id,title',
            ])
            ->whereIn('status', ['active', 'completed'])
            ->whereDoesntHave('issuedDocuments', function (Builder $query): void {
                $query->where('type', 'sertifikat')
                    ->whereIn('status', ['requested', 'issued']);
            })
            ->latest('id')
            ->get();

        $templates = DocumentTemplate::query()
            ->where('type', 'sertifikat')
            ->latest('id')
            ->get();

        return view('admin.sertifikat', [
            'metrics' => $metrics,
            'counts' => $counts,
            'certificates' => $certificates,
            'availablePlacements' => $availablePlacements,
            'templates' => $templates,
            'activeTemplates' => $templates->where('is_active', true)->values(),
            'statusTab' => $statusTab,
            'search' => $search,
            'duration' => $duration,
        ]);
    }

    /**
     * Buat pengajuan / draft sertifikat baru dari data penempatan magang.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizePanel($request->user());

        $validated = $request->validate([
            'placement_id' => ['required', 'integer', 'exists:intern_placements,id'],
            'template_id' => [
                'nullable',
                'integer',
                Rule::exists('document_templates', 'id')->where(fn ($q) => $q->where('type', 'sertifikat')),
            ],
            'issue_now' => ['nullable', 'boolean'],
        ]);

        $placement = InternPlacement::query()->findOrFail($validated['placement_id']);

        $alreadyExists = IssuedDocument::query()
            ->where('placement_id', $placement->getKey())
            ->where('type', 'sertifikat')
            ->whereIn('status', ['requested', 'issued'])
            ->exists();

        if ($alreadyExists) {
            return back()->with('error', 'Peserta magang ini sudah memiliki sertifikat aktif atau sedang menunggu penerbitan.');
        }

        $issueNow = $request->boolean('issue_now');
        $templateId = $validated['template_id'] ?? null;

        $doc = DB::transaction(function () use ($request, $placement, $templateId, $issueNow): IssuedDocument {
            $doc = IssuedDocument::create([
                'placement_id' => $placement->getKey(),
                'template_id' => $templateId,
                'issued_by' => $issueNow ? $request->user()?->getKey() : null,
                'type' => 'sertifikat',
                'status' => $issueNow ? 'issued' : 'requested',
                'requested_at' => now(),
                'issued_at' => $issueNow ? now() : null,
            ]);

            if ($issueNow) {
                $docNumber = $this->generateCertificateNumber($doc->id);
                $doc->forceFill(['doc_number' => $docNumber])->save();
            }

            ActivityLog::create([
                'user_id' => $request->user()?->getKey(),
                'category' => 'document',
                'action' => $issueNow ? 'certificate_issued' : 'certificate_requested',
                'entity_type' => 'issued_documents',
                'entity_id' => $doc->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => [
                    'placement_id' => $placement->getKey(),
                    'template_id' => $templateId,
                    'doc_number' => $doc->doc_number,
                ],
            ]);

            return $doc;
        });

        $message = $issueNow
            ? "Sertifikat resmi {$doc->doc_number} berhasil dibuat dan diterbitkan."
            : 'Draft sertifikat berhasil ditambahkan ke daftar Siap Diterbitkan.';

        return redirect()->route('admin.sertifikat.index')->with('success', $message);
    }

    /**
     * Simpan template sertifikat baru berbasis gambar background & TTD opsional.
     */
    public function storeTemplate(Request $request): RedirectResponse
    {
        $this->authorizePanel($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'background_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'signature_image' => ['nullable', 'image', 'mimes:png,webp,jpg,jpeg', 'max:4096'],
            'city' => ['nullable', 'string', 'max:60'],
        ]);

        $backgroundFile = $validated['background_image'];
        if (! $backgroundFile instanceof UploadedFile) {
            throw new RuntimeException('Gambar template sertifikat wajib diunggah.');
        }

        $backgroundPath = $backgroundFile->storePublicly('certificate-templates', FileStorage::publicDiskName());
        if (! is_string($backgroundPath)) {
            throw new RuntimeException('Gambar template gagal disimpan.');
        }

        $signaturePath = null;
        if (($validated['signature_image'] ?? null) instanceof UploadedFile) {
            $storedSig = $validated['signature_image']->storePublicly('certificate-templates', FileStorage::publicDiskName());
            $signaturePath = is_string($storedSig) ? $storedSig : null;
        }

        $config = [
            'mode' => 'image_overlay',
            'background_path' => $backgroundPath,
            'signature_path' => $signaturePath,
            'city' => trim((string) ($validated['city'] ?? '')) ?: 'Surabaya',
        ];

        try {
            $template = DB::transaction(function () use ($request, $validated, $config): DocumentTemplate {
                $template = DocumentTemplate::create([
                    'type' => 'sertifikat',
                    'name' => trim($validated['name']),
                    'html_template' => json_encode($config, JSON_THROW_ON_ERROR),
                    'is_active' => true,
                ]);

                ActivityLog::create([
                    'user_id' => $request->user()?->getKey(),
                    'category' => 'document',
                    'action' => 'certificate_template_created',
                    'entity_type' => 'document_templates',
                    'entity_id' => $template->getKey(),
                    'ip_address' => $request->ip(),
                    'metadata' => ['name' => $template->name],
                ]);

                return $template;
            });
        } catch (Throwable $exception) {
            FileStorage::publicDisk()->delete($backgroundPath);
            if ($signaturePath !== null) {
                FileStorage::publicDisk()->delete($signaturePath);
            }

            throw $exception;
        }

        return redirect()->route('admin.sertifikat.index')
            ->with('success', "Template sertifikat \"{$template->name}\" berhasil ditambahkan.");
    }

    /**
     * Aktifkan atau nonaktifkan template sertifikat.
     */
    public function toggleTemplate(Request $request, DocumentTemplate $template): RedirectResponse
    {
        $this->authorizePanel($request->user());
        abort_if($template->type !== 'sertifikat', 404);

        $template->forceFill(['is_active' => ! $template->is_active])->save();

        $statusLabel = $template->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Template \"{$template->name}\" berhasil {$statusLabel}.");
    }

    /**
     * Hapus template sertifikat custom (sertifikat lama otomatis kembali ke default).
     */
    public function destroyTemplate(Request $request, DocumentTemplate $template): RedirectResponse
    {
        $this->authorizePanel($request->user());
        abort_if($template->type !== 'sertifikat', 404);

        $config = $template->config();
        $name = $template->name;

        DB::transaction(function () use ($request, $template, $name): void {
            $template->delete();

            ActivityLog::create([
                'user_id' => $request->user()?->getKey(),
                'category' => 'document',
                'action' => 'certificate_template_deleted',
                'entity_type' => 'document_templates',
                'entity_id' => $template->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => ['name' => $name],
            ]);
        });

        foreach (['background_path', 'signature_path'] as $key) {
            $path = $config[$key] ?? null;
            if (is_string($path) && $path !== '') {
                FileStorage::publicDisk()->delete($path);
            }
        }

        return back()->with('success', "Template \"{$name}\" berhasil dihapus.");
    }

    /**
     * Terbitkan sertifikat digital resmi untuk peserta magang.
     */
    public function issue(Request $request, IssuedDocument $issuedDocument): RedirectResponse
    {
        $this->authorizePanel($request->user());
        abort_if($issuedDocument->type !== 'sertifikat', 404);

        if ($issuedDocument->status === 'issued') {
            return back()->with('error', 'Sertifikat ini sudah diterbitkan sebelumnya.');
        }

        if ($issuedDocument->status === 'revoked') {
            return back()->with('error', 'Sertifikat yang sudah dicabut tidak dapat diterbitkan ulang.');
        }

        $docNumber = DB::transaction(function () use ($request, $issuedDocument): string {
            $locked = IssuedDocument::query()->lockForUpdate()->findOrFail($issuedDocument->getKey());
            $docNumber = $locked->doc_number ?: $this->generateCertificateNumber($locked->id);

            $locked->forceFill([
                'status' => 'issued',
                'doc_number' => $docNumber,
                'issued_by' => $request->user()?->getKey(),
                'issued_at' => now(),
            ])->save();

            ActivityLog::create([
                'user_id' => $request->user()?->getKey(),
                'category' => 'document',
                'action' => 'certificate_issued',
                'entity_type' => 'issued_documents',
                'entity_id' => $locked->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => ['doc_number' => $docNumber],
            ]);

            return $docNumber;
        });

        return back()->with('success', "Sertifikat resmi {$docNumber} berhasil diterbitkan.");
    }

    /**
     * Terbitkan seluruh sertifikat berstatus Siap Terbit secara bersamaan.
     */
    public function issueAll(Request $request): RedirectResponse
    {
        $this->authorizePanel($request->user());

        $issuedCount = DB::transaction(function () use ($request): int {
            $pendingDocs = IssuedDocument::query()
                ->where('type', 'sertifikat')
                ->where('status', 'requested')
                ->lockForUpdate()
                ->get();

            foreach ($pendingDocs as $doc) {
                $docNumber = $doc->doc_number ?: $this->generateCertificateNumber($doc->id);

                $doc->forceFill([
                    'status' => 'issued',
                    'doc_number' => $docNumber,
                    'issued_by' => $request->user()?->getKey(),
                    'issued_at' => now(),
                ])->save();

                ActivityLog::create([
                    'user_id' => $request->user()?->getKey(),
                    'category' => 'document',
                    'action' => 'certificate_issued',
                    'entity_type' => 'issued_documents',
                    'entity_id' => $doc->getKey(),
                    'ip_address' => $request->ip(),
                    'metadata' => ['doc_number' => $docNumber, 'batch' => true],
                ]);
            }

            return $pendingDocs->count();
        });

        if ($issuedCount === 0) {
            return back()->with('error', 'Tidak ada sertifikat berstatus Siap Terbit untuk diterbitkan.');
        }

        return back()->with('success', "{$issuedCount} sertifikat resmi berhasil diterbitkan.");
    }

    /**
     * Tampilkan halaman cetak / simpan PDF e-sertifikat resmi.
     */
    public function print(Request $request, IssuedDocument $issuedDocument): View
    {
        $this->authorizePanel($request->user());
        abort_if($issuedDocument->type !== 'sertifikat', 404);

        $issuedDocument->load([
            'placement.application.applicant.profile',
            'placement.application.applicant.internDetail',
            'issuer:id,name',
            'template',
        ]);

        return view('admin.sertifikat-print', [
            'certificate' => $issuedDocument,
        ]);
    }

    /**
     * Ekspor rekap data sertifikat ke format CSV (kompatibel Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizePanel($request->user());

        $statusTab = (string) $request->input('tab', 'semua');
        $search = trim((string) $request->input('search', ''));
        $duration = (string) $request->input('duration', 'all');

        $rows = $this->filteredCertificatesQuery($statusTab, $search, $duration)
            ->with([
                'placement.application.applicant.profile',
                'placement.application.applicant.internDetail',
                'placement.application.jobOpening:id,title',
                'issuer:id,name',
            ])
            ->latest('id')
            ->get();

        $filename = 'rekap-sertifikat-magang-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No. Sertifikat',
                'Nama Peserta',
                'NIM',
                'Universitas',
                'Divisi',
                'Mentor',
                'Tanggal Mulai',
                'Tanggal Selesai',
                'Status',
                'Tanggal Terbit',
                'Diterbitkan Oleh',
            ]);

            foreach ($rows as $doc) {
                $applicant = $doc->placement?->application?->applicant;
                $profile = $applicant?->profile;
                $internDetail = $applicant?->internDetail;

                fputcsv($handle, [
                    $doc->doc_number ?? 'Draft #'.$doc->id,
                    $profile?->full_name ?? $applicant?->name ?? 'Peserta Magang',
                    $internDetail?->student_id_number ?? '-',
                    $internDetail?->university ?? '-',
                    $doc->placement?->division ?: ($doc->placement?->application?->jobOpening?->title ?: '-'),
                    $doc->placement?->mentor_name ?? '-',
                    $doc->placement?->start_date?->format('Y-m-d') ?? '-',
                    $doc->placement?->end_date?->format('Y-m-d') ?? '-',
                    $doc->status,
                    $doc->issued_at?->format('Y-m-d H:i') ?? '-',
                    $doc->issuer?->name ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredCertificatesQuery(string $statusTab, string $search, string $duration): Builder
    {
        return IssuedDocument::query()
            ->where('type', 'sertifikat')
            ->when($statusTab === 'siap', fn (Builder $query) => $query->where('status', 'requested'))
            ->when($statusTab === 'terbit', fn (Builder $query) => $query->where('status', 'issued'))
            ->when($statusTab === 'revoked', fn (Builder $query) => $query->where('status', 'revoked'))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('doc_number', 'ilike', "%{$search}%")
                        ->orWhereHas('placement', function (Builder $placementQuery) use ($search): void {
                            $placementQuery->where('division', 'ilike', "%{$search}%")
                                ->orWhere('mentor_name', 'ilike', "%{$search}%")
                                ->orWhereHas('application.applicant', function (Builder $applicantQuery) use ($search): void {
                                    $applicantQuery->where('name', 'ilike', "%{$search}%")
                                        ->orWhere('email', 'ilike', "%{$search}%")
                                        ->orWhereHas('profile', fn (Builder $profileQuery) => $profileQuery->where('full_name', 'ilike', "%{$search}%"))
                                        ->orWhereHas('internDetail', fn (Builder $detailQuery) => $detailQuery
                                            ->where('student_id_number', 'ilike', "%{$search}%")
                                            ->orWhere('university', 'ilike', "%{$search}%"));
                                });
                        });
                });
            })
            ->when(in_array($duration, ['3', '6'], true), function (Builder $query) use ($duration): void {
                $months = (int) $duration;
                $query->whereHas('placement', function (Builder $placementQuery) use ($months): void {
                    $placementQuery->whereNotNull('start_date')
                        ->whereNotNull('end_date');

                    if ($months === 3) {
                        $placementQuery->whereRaw('(end_date - start_date) <= 120');
                    } else {
                        $placementQuery->whereRaw('(end_date - start_date) > 120');
                    }
                });
            });
    }

    private function generateCertificateNumber(int $id): string
    {
        return 'EWF-CERT/'.date('Y').'/'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    private function authorizePanel(?User $user): void
    {
        abort_unless($user && ($user->isAdmin() || $user->isOperator()), 403);
    }
}
