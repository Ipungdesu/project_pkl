<?php

namespace App\Http\Controllers;

use App\Models\JobOpening;
use App\Support\KarirJobPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KarirController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'tipe' => ['nullable', Rule::in(['kerja', 'magang'])],
        ]);
        $search = trim($filters['q'] ?? '');

        $jobOpenings = JobOpening::query()
            ->where('is_active', true)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$term]);
                });
            })
            ->when($filters['tipe'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->latest('created_at')
            ->latest('id')
            ->paginate(6)
            ->withQueryString()
            ->through(fn (JobOpening $jobOpening): array => KarirJobPresenter::present($jobOpening));

        return view('karir', [
            'jobOpenings' => $jobOpenings,
            'filters' => $filters,
            'resultCount' => $jobOpenings->total(),
        ]);
    }

    public function show(int $id): View|Response
    {
        $jobOpening = JobOpening::query()
            ->where('is_active', true)
            ->find($id);

        if ($jobOpening === null) {
            return response()->view('karir.not-found', status: 404);
        }

        return view('karir.lowongan-detail', [
            'job' => KarirJobPresenter::present($jobOpening),
        ]);
    }

    public function history(): View
    {
        $activeJobIds = JobOpening::query()
            ->where('is_active', true)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return view('karir.riwayat-lamaran', compact('activeJobIds'));
    }
}
