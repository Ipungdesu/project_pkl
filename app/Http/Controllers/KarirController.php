<?php

namespace App\Http\Controllers;

use App\Models\JobOpening;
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

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'tipe' => ['nullable', Rule::in(['kerja', 'magang'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $type = $filters['tipe'] ?? '';
        $page = max(1, (int) $request->query('page', 1));
        $cacheKey = 'career.catalog.v1.'.hash('sha256', json_encode([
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
            'host' => $request->getSchemeAndHttpHost(),
            'id' => $id,
        ], JSON_THROW_ON_ERROR));
        $jobData = $this->rememberCareerValue($cacheKey, function () use ($id): array {
            $jobOpening = JobOpening::query()
                ->select(self::JOB_COLUMNS)
                ->where('is_active', true)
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

    public function history(): View
    {
        return view('karir.riwayat-lamaran');
    }

    public function activeJobIds(): JsonResponse
    {
        $ids = $this->rememberCareerValue(
            'career.active-job-ids.v1',
            fn (): array => JobOpening::query()
                ->where('is_active', true)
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
        $jobOpenings = JobOpening::query()
            ->select(self::JOB_COLUMNS)
            ->where('is_active', true)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$term]);
                });
            })
            ->when($type !== '', fn (Builder $query) => $query->where('type', $type))
            ->latest('created_at')
            ->latest('id')
            ->paginate(self::PAGE_SIZE, self::JOB_COLUMNS, 'page', $page);

        return [
            'items' => $jobOpenings->getCollection()
                ->map(static fn (JobOpening $jobOpening): array => KarirJobPresenter::present($jobOpening))
                ->all(),
            'total' => $jobOpenings->total(),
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
}
