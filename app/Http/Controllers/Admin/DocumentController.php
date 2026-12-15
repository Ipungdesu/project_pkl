<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IssueDocumentRequest;
use App\Http\Requests\Admin\RevokeDocumentRequest;
use App\Http\Requests\Admin\ScheduleDocumentRequest;
use App\Http\Requests\Admin\StoreDocumentRequest;
use App\Http\Requests\Admin\UpdateDocumentRequest;
use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\User;
use App\Services\DocumentService;
use App\Support\CompanyProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function __construct(public DocumentService $documentService) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage', IssuedDocument::class);

        $filters = $request->validate([
            'type' => ['nullable', 'in:loa,form_penerimaan'],
            'status' => ['nullable', 'in:requested,scheduled,issued,revoked'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $type = $filters['type'] ?? '';
        $status = $filters['status'] ?? '';
        $search = trim((string) ($filters['search'] ?? ''));

        $documents = IssuedDocument::query()
            ->whereIn('type', DocumentService::MANAGED_TYPES)
            ->when($type !== '', fn (Builder $query) => $query->where('type', $type))
            ->when($status !== '', function (Builder $query) use ($status): void {
                if ($status === 'requested') {
                    $query->where('status', 'requested')->whereNull('revoked_at');
                } elseif ($status === 'scheduled') {
                    $query->where('status', 'issued')
                        ->whereNull('revoked_at')
                        ->whereNotNull('release_at')
                        ->where('release_at', '>', now());
                } elseif ($status === 'issued') {
                    $query->visibleToIntern();
                } elseif ($status === 'revoked') {
                    $query->where(function (Builder $sub): void {
                        $sub->where('status', 'revoked')
                            ->orWhereNotNull('revoked_at');
                    });
                }
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $sub) use ($needle): void {
                    $sub->whereRaw('LOWER(COALESCE(doc_number, \'\')) LIKE ?', [$needle])
                        ->orWhereHas('placement.application.applicant', function (Builder $applicant) use ($needle): void {
                            $applicant->whereRaw('LOWER(name) LIKE ?', [$needle])
                                ->orWhereHas('profile', fn (Builder $profile) => $profile->whereRaw('LOWER(full_name) LIKE ?', [$needle]));
                        });
                });
            })
            ->with([
                'placement.application.applicant.profile',
                'placement.application.applicant.internDetail',
                'issuer:id,name',
                'revoker:id,name',
            ])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.documents.index', [
            'documents' => $documents,
            'filters' => [
                'type' => $type,
                'status' => $status,
                'search' => $search,
            ],
            'typeLabels' => DocumentService::TYPE_LABELS,
            'companyComplete' => CompanyProfile::isComplete(),
            'missingCompanyFields' => CompanyProfile::missingFields(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('manage', IssuedDocument::class);

        $placements = InternPlacement::query()
            ->whereHas('application', function (Builder $query): void {
                $query->where('status', 'accepted')
                    ->whereHas('jobOpening', fn (Builder $job) => $job->where('type', 'magang'));
            })
            ->with([
                'application.applicant.profile',
                'application.applicant.internDetail',
                'application.jobOpening:id,title,type',
            ])
            ->latest('id')
            ->get();

        return view('admin.documents.create', [
            'placements' => $placements,
            'typeLabels' => array_intersect_key(DocumentService::TYPE_LABELS, array_flip(DocumentService::MANAGED_TYPES)),
            'company' => CompanyProfile::all(),
            'companyComplete' => CompanyProfile::isComplete(),
            'missingCompanyFields' => CompanyProfile::missingFields(),
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        Gate::authorize('manage', IssuedDocument::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validated();
        $placement = InternPlacement::query()->findOrFail($validated['placement_id']);

        $document = $this->documentService->createDraft(
            $placement,
            (string) $validated['type'],
            $validated,
            $user,
            $request->ip(),
        );

        return redirect()
            ->route('admin.documents.edit', $document)
            ->with('success', 'Draft dokumen berhasil dibuat.');
    }

    public function edit(Request $request, IssuedDocument $issuedDocument): View|RedirectResponse
    {
        Gate::authorize('manage', IssuedDocument::class);
        $this->ensureManagedType($issuedDocument);

        if (! $issuedDocument->isEditable()) {
            return redirect()
                ->route('admin.documents.index')
                ->with('error', 'Dokumen yang sudah diterbitkan atau dicabut tidak dapat diedit.');
        }

        $issuedDocument->load([
            'placement.application.applicant.profile',
            'placement.application.applicant.internDetail',
        ]);

        return view('admin.documents.edit', [
            'document' => $issuedDocument,
            'snapshot' => is_array($issuedDocument->data_snapshot) ? $issuedDocument->data_snapshot : [],
            'typeLabels' => DocumentService::TYPE_LABELS,
            'companyComplete' => CompanyProfile::isComplete(),
            'missingCompanyFields' => CompanyProfile::missingFields(),
        ]);
    }

    public function update(UpdateDocumentRequest $request, IssuedDocument $issuedDocument): RedirectResponse
    {
        Gate::authorize('manage', IssuedDocument::class);
        $this->ensureManagedType($issuedDocument);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->documentService->updateDraft($issuedDocument, $request->validated(), $user);

        return redirect()
            ->route('admin.documents.edit', $issuedDocument)
            ->with('success', 'Draft dokumen berhasil diperbarui.');
    }

    public function issue(IssueDocumentRequest $request, IssuedDocument $issuedDocument): RedirectResponse
    {
        Gate::authorize('manage', IssuedDocument::class);
        $this->ensureManagedType($issuedDocument);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $releaseInput = $request->validated('release_at');
        $releaseAt = filled($releaseInput) ? Carbon::parse((string) $releaseInput) : null;

        $issued = $this->documentService->issue($issuedDocument, $user, $releaseAt, $request->ip());

        $message = $issued->display_status === 'scheduled'
            ? "Dokumen {$issued->doc_number} berhasil diterbitkan dan dijadwalkan rilis."
            : "Dokumen {$issued->doc_number} berhasil diterbitkan.";

        return redirect()
            ->route('admin.documents.index')
            ->with('success', $message);
    }

    public function schedule(ScheduleDocumentRequest $request, IssuedDocument $issuedDocument): RedirectResponse
    {
        Gate::authorize('manage', IssuedDocument::class);
        $this->ensureManagedType($issuedDocument);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $releaseInput = $request->validated('release_at');
        $releaseAt = filled($releaseInput) ? Carbon::parse((string) $releaseInput) : null;

        $this->documentService->reschedule($issuedDocument, $releaseAt, $user, $request->ip());

        return redirect()
            ->route('admin.documents.index')
            ->with('success', 'Jadwal rilis dokumen berhasil diperbarui.');
    }

    public function revoke(RevokeDocumentRequest $request, IssuedDocument $issuedDocument): RedirectResponse
    {
        Gate::authorize('manage', IssuedDocument::class);
        $this->ensureManagedType($issuedDocument);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->documentService->revoke(
            $issuedDocument,
            $user,
            (string) $request->validated('revocation_reason'),
            $request->ip(),
        );

        return redirect()
            ->route('admin.documents.index')
            ->with('success', 'Dokumen berhasil dicabut.');
    }

    public function preview(Request $request, IssuedDocument $issuedDocument): View
    {
        Gate::authorize('manage', IssuedDocument::class);
        $this->ensureManagedType($issuedDocument);

        return view($this->documentService->templateViewFor($issuedDocument->type), [
            'document' => $issuedDocument,
            'company' => CompanyProfile::all(),
            'isPreview' => true,
            'backUrl' => route('admin.documents.index'),
        ]);
    }

    public function print(Request $request, IssuedDocument $issuedDocument): View|RedirectResponse
    {
        Gate::authorize('manage', IssuedDocument::class);
        $this->ensureManagedType($issuedDocument);

        if ($issuedDocument->status !== 'issued' || $issuedDocument->revoked_at !== null) {
            return redirect()
                ->route('admin.documents.index')
                ->with('error', 'Hanya dokumen yang sudah diterbitkan dan aktif yang dapat dicetak.');
        }

        $user = $request->user();
        if ($user instanceof User) {
            $this->documentService->recordViewed($issuedDocument, $user, $request->ip());
        }

        return view($this->documentService->templateViewFor($issuedDocument->type), [
            'document' => $issuedDocument,
            'company' => CompanyProfile::all(),
            'isPreview' => false,
            'backUrl' => route('admin.documents.index'),
        ]);
    }

    private function ensureManagedType(IssuedDocument $issuedDocument): void
    {
        abort_unless(in_array($issuedDocument->type, DocumentService::MANAGED_TYPES, true), 404);
    }
}
