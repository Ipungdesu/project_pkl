<?php

namespace App\Http\Controllers\Intern;

use App\Http\Controllers\Controller;
use App\Models\IssuedDocument;
use App\Models\User;
use App\Services\DocumentService;
use App\Support\CompanyProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function __construct(public DocumentService $documentService) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', IssuedDocument::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $documents = IssuedDocument::query()
            ->select([
                'id',
                'placement_id',
                'type',
                'doc_number',
                'status',
                'issued_at',
                'release_at',
                'revoked_at',
                'data_snapshot',
            ])
            ->whereIn('type', DocumentService::MANAGED_TYPES)
            ->visibleToIntern()
            ->whereHas('placement.application', fn (Builder $query) => $query->where('applicant_id', $user->getKey()))
            ->latest('issued_at')
            ->latest('id')
            ->get();

        return view('intern.documents.index', [
            'documents' => $documents,
            'typeLabels' => DocumentService::TYPE_LABELS,
        ]);
    }

    public function show(Request $request, IssuedDocument $issuedDocument): View
    {
        abort_unless(in_array($issuedDocument->type, DocumentService::MANAGED_TYPES, true), 404);

        $issuedDocument->loadMissing('placement.application');
        Gate::authorize('view', $issuedDocument);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->documentService->recordViewed($issuedDocument, $user, $request->ip());

        return view($this->documentService->templateViewFor($issuedDocument->type), [
            'document' => $issuedDocument,
            'company' => CompanyProfile::all(),
            'isPreview' => false,
            'backUrl' => route('magang.documents.index'),
        ]);
    }
}
