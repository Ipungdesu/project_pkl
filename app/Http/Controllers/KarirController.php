<?php

namespace App\Http\Controllers;

use App\Models\JobOpening;
use App\Models\User;
use App\Support\FileStorage;
use App\Support\KarirJobPresenter;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KarirController extends Controller
{
    private const PAGE_SIZE = 6;

    private const CACHE_VERSION_KEY = 'career.cache.version';

    public static function clearCache(): void
    {
        $store = Cache::store('file');
        $current = (int) $store->get(self::CACHE_VERSION_KEY, 1);
        $store->forever(self::CACHE_VERSION_KEY, $current + 1);
    }

    private const JOB_COLUMNS = [
        'id',
        'title',
        'type',
        'description',
        'requirements',
        'deadline',
        'position_count',
        'image_path',
        'created_at',
    ];

    public function index(Request $request): View|Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'tipe' => ['nullable', Rule::in(['kerja', 'magang'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $type = $filters['tipe'] ?? '';
        $page = max(1, (int) $request->query('page', 1));
        $cacheKey = 'career.catalog.v1.'.hash('sha256', json_encode([
            'v' => $this->cacheVersion(),
            'disk' => FileStorage::publicDiskName(),
            'host' => $request->getSchemeAndHttpHost(),
            'q' => $search,
            'type' => $type,
            'page' => $page,
        ], JSON_THROW_ON_ERROR));
        $catalog = $this->rememberCareerValue(
            $cacheKey,
            fn (): array => $this->loadCatalog($search, $type, $page),
        );

        $jobOpenings = new LengthAwarePaginator(
            $catalog['items'],
            $catalog['total'],
            self::PAGE_SIZE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
        $jobOpenings->withQueryString()->fragment('daftar-lowongan');

        $viewData = [
            'jobOpenings' => $jobOpenings,
            'filters' => $filters,
            'resultCount' => $jobOpenings->total(),
        ];
        $isCatalogFragment = $request->header('X-Career-Fragment') === 'catalog';

        return response()
            ->view($isCatalogFragment ? 'karir._katalog' : 'karir', $viewData)
            ->header('Vary', 'X-Career-Fragment');
    }

    // SAAT MERGE: penolakan lamaran lintas jalur WAJIB juga dilakukan di server (tipe lowongan harus sama dengan auth()->user()->role). Pop up ini hanya UI, bukan pengaman.
    public function show(Request $request, int $id): View|Response
    {
        $cacheKey = 'career.job.v1.'.hash('sha256', json_encode([
            'v' => $this->cacheVersion(),
            'disk' => FileStorage::publicDiskName(),
            'host' => $request->getSchemeAndHttpHost(),
            'id' => $id,
        ], JSON_THROW_ON_ERROR));
        $jobData = $this->rememberCareerValue($cacheKey, function () use ($id): array {
            $jobOpening = JobOpening::open()
                ->select(self::JOB_COLUMNS)
                ->find($id);

            return $jobOpening === null
                ? ['found' => false]
                : ['found' => true, 'job' => KarirJobPresenter::present($jobOpening)];
        });

        if (! $jobData['found']) {
            return response()->view('karir.not-found', status: 404);
        }

        return view('karir.lowongan-detail', [
            'job' => $jobData['job'],
        ]);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $user->loadMissing('profile');

        $applications = $user->applications()
            ->with(['jobOpening', 'documents'])
            ->latest('id')
            ->get();

        $requiredDocuments = $user->isMagang()
            ? ['cv', 'proposal_magang', 'ktp']
            : ['cv', 'ktp'];
        $profileDocs = $user->profile?->careerProfileData()['docs'] ?? [];
        $availableProfileTypes = [];

        foreach ($requiredDocuments as $docType) {
            $path = $profileDocs[$docType]['file_path'] ?? null;

            if (is_string($path) && FileStorage::resolvePrivateDisk($path) !== null) {
                $availableProfileTypes[$docType] = true;
            }
        }

        $draftReadiness = [];

        foreach ($applications as $application) {
            if ($application->status !== 'draft') {
                continue;
            }

            $readyCount = 0;

            foreach ($requiredDocuments as $docType) {
                $attached = $application->documents->firstWhere('doc_type', $docType);
                $hasAttached = $attached !== null && FileStorage::resolvePrivateDisk($attached->file_path) !== null;

                if ($hasAttached || isset($availableProfileTypes[$docType])) {
                    $readyCount++;
                }
            }

            $requiredCount = count($requiredDocuments);
            $draftReadiness[$application->getKey()] = [
                'ready' => $readyCount >= $requiredCount,
                'ready_count' => $readyCount,
                'required_count' => $requiredCount,
            ];
        }

        return view('karir.riwayat-lamaran', [
            'applications' => $applications,
            'draftReadiness' => $draftReadiness,
        ]);
    }

    public function activeJobIds(): JsonResponse
    {
        $ids = $this->rememberCareerValue(
            'career.active-job-ids.v1.'.$this->cacheVersion(),
            fn (): array => JobOpening::open()
                ->orderBy('id')
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all(),
        );

        return response()->json(['ids' => $ids]);
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    private function loadCatalog(string $search, string $type, int $page): array
    {
        $query = JobOpening::open()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$term]);
                });
            })
            ->when($type !== '', fn (Builder $query) => $query->where('type', $type))
            ->latest('created_at')
            ->latest('id');

        $jobOpenings = (clone $query)
            ->select(self::JOB_COLUMNS)
            ->selectRaw('COUNT(*) OVER() AS catalog_total')
            ->offset(($page - 1) * self::PAGE_SIZE)
            ->limit(self::PAGE_SIZE)
            ->get();
        $total = $jobOpenings->isNotEmpty()
            ? (int) $jobOpenings->first()->getAttribute('catalog_total')
            : ($page > 1 ? (clone $query)->count() : 0);

        return [
            'items' => $jobOpenings
                ->map(static fn (JobOpening $jobOpening): array => KarirJobPresenter::present($jobOpening))
                ->all(),
            'total' => $total,
        ];
    }

    private function rememberCareerValue(string $key, Closure $callback): mixed
    {
        $ttl = max(0, (int) config('karir.cache_ttl_seconds', 30));

        if ($ttl === 0) {
            return $callback();
        }

        return Cache::store('file')->remember($key, $ttl, $callback);
    }

    private function cacheVersion(): int
    {
        return (int) Cache::store('file')->get(self::CACHE_VERSION_KEY, 1);
    }
}
