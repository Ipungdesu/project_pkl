<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\KarirController;
use App\Http\Requests\Admin\StoreJobOpeningRequest;
use App\Http\Requests\Admin\UpdateJobOpeningRequest;
use App\Models\ActivityLog;
use App\Models\JobOpening;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class JobOpeningController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePanel($request->user());

        $jobOpenings = JobOpening::query()
            ->withCount('applications')
            ->latest('id')
            ->paginate(15);

        return view('admin.jobs.index', [
            'jobOpenings' => $jobOpenings,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizePanel($request->user());

        return view('admin.jobs.create', [
            'jobOpening' => new JobOpening([
                'is_active' => true,
                'position_count' => 1,
            ]),
        ]);
    }

    public function store(StoreJobOpeningRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $image = $validated['image'] ?? null;

        if (! $image instanceof UploadedFile) {
            throw new RuntimeException('Gambar lowongan harus diunggah.');
        }

        $imagePath = $this->storeImage($image);
        unset($validated['image']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['created_by'] = $request->user()->getKey();

        try {
            $jobOpening = DB::transaction(function () use ($request, $validated, $imagePath): JobOpening {
                $jobOpening = JobOpening::create([
                    ...$validated,
                    'image_path' => $imagePath,
                ]);

                ActivityLog::create([
                    'user_id' => $request->user()->getKey(),
                    'category' => 'admin',
                    'action' => 'job_created',
                    'entity_type' => 'job_openings',
                    'entity_id' => $jobOpening->getKey(),
                    'ip_address' => $request->ip(),
                    'metadata' => ['title' => $jobOpening->title, 'type' => $jobOpening->type],
                ]);

                return $jobOpening;
            });
        } catch (Throwable $exception) {
            $this->deleteStoredImage($imagePath);

            throw $exception;
        }

        KarirController::clearCache();

        return redirect()->route('admin.jobs.index')->with('status', 'Lowongan berhasil dibuat.');
    }

    public function edit(Request $request, JobOpening $jobOpening): View
    {
        $this->authorizePanel($request->user());

        return view('admin.jobs.edit', [
            'jobOpening' => $jobOpening,
        ]);
    }

    public function update(UpdateJobOpeningRequest $request, JobOpening $jobOpening): RedirectResponse
    {
        $validated = $request->validated();
        $image = $validated['image'] ?? null;
        unset($validated['image']);
        $validated['is_active'] = $request->boolean('is_active');
        $oldImagePath = $jobOpening->image_path;
        $newImagePath = $image instanceof UploadedFile ? $this->storeImage($image) : null;

        if ($newImagePath !== null) {
            $validated['image_path'] = $newImagePath;
        }

        try {
            DB::transaction(function () use ($request, $jobOpening, $validated): void {
                $jobOpening->update($validated);

                ActivityLog::create([
                    'user_id' => $request->user()->getKey(),
                    'category' => 'admin',
                    'action' => 'job_updated',
                    'entity_type' => 'job_openings',
                    'entity_id' => $jobOpening->getKey(),
                    'ip_address' => $request->ip(),
                    'metadata' => ['title' => $jobOpening->title],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                $this->deleteStoredImage($newImagePath);
            }

            throw $exception;
        }

        if ($newImagePath !== null && $oldImagePath !== null && $oldImagePath !== $newImagePath) {
            $this->deleteStoredImage($oldImagePath);
        }

        KarirController::clearCache();

        return redirect()->route('admin.jobs.index')->with('status', 'Lowongan berhasil diperbarui.');
    }

    public function toggle(Request $request, JobOpening $jobOpening): RedirectResponse
    {
        $this->authorizePanel($request->user());

        $jobOpening->update(['is_active' => ! $jobOpening->is_active]);

        ActivityLog::create([
            'user_id' => $request->user()->getKey(),
            'category' => 'admin',
            'action' => 'job_toggled',
            'entity_type' => 'job_openings',
            'entity_id' => $jobOpening->getKey(),
            'ip_address' => $request->ip(),
            'metadata' => ['is_active' => $jobOpening->is_active],
        ]);

        KarirController::clearCache();

        return redirect()->route('admin.jobs.index')->with('status', 'Status aktif lowongan berhasil diubah.');
    }

    public function destroy(Request $request, JobOpening $jobOpening): RedirectResponse
    {
        $this->authorizePanel($request->user());

        if ($jobOpening->applications()->exists()) {
            return redirect()->route('admin.jobs.index')
                ->withErrors(['job' => 'Lowongan yang sudah memiliki lamaran tidak dapat dihapus. Nonaktifkan lowongan.']);
        }

        return redirect()->route('admin.jobs.index')
            ->withErrors(['job' => 'Penghapusan lowongan tidak diizinkan. Nonaktifkan lowongan.']);
    }

    private function authorizePanel(?User $user): void
    {
        abort_unless($user && $user->isAdmin(), 403);
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->storePublicly('job-openings', FileStorage::publicDiskName());

        if (! is_string($path)) {
            throw new RuntimeException('Gambar lowongan gagal disimpan.');
        }

        return $path;
    }

    private function deleteStoredImage(string $path): void
    {
        try {
            if (! FileStorage::publicDisk()->delete($path)) {
                Log::warning('Gambar lowongan gagal dihapus dari storage.', ['path' => $path]);
            }
        } catch (Throwable $exception) {
            Log::warning('Gambar lowongan gagal dihapus dari storage.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
