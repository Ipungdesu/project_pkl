<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ApplicationController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('lamaran.riwayat');
    }

    public function show(Application $application): View
    {
        Gate::authorize('view', $application);

        $application->load(['jobOpening', 'documents', 'statusHistory']);

        return view('applicant.applications.show', [
            'application' => $application,
            'requiredDocuments' => $this->requiredDocuments($application->applicant),
            'availableDocuments' => $this->availableDocuments($application->applicant),
        ]);
    }

    public function submit(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('update', $application);

        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $requiredDocuments = $this->requiredDocuments($user);
        $copiedPaths = [];

        try {
            $submitted = DB::transaction(function () use ($request, $user, $application, $requiredDocuments, &$copiedPaths): bool {
                $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->getKey());
                Gate::authorize('update', $lockedApplication);
                $applicant = User::query()->lockForUpdate()->findOrFail($user->getKey());

                $this->attachMissingProfileDocuments($lockedApplication, $applicant, $copiedPaths);
                $uploadedDocuments = $lockedApplication->documents()->get(['doc_type', 'file_path']);

                foreach ($requiredDocuments as $requiredDocument) {
                    $document = $uploadedDocuments->firstWhere('doc_type', $requiredDocument);

                    if ($document === null || ! Storage::disk('local')->exists($document->file_path)) {
                        return false;
                    }
                }

                $lockedApplication->update([
                    'status' => 'submitted',
                    'submitted_at' => now(),
                ]);

                ActivityLog::create([
                    'user_id' => $user->getKey(),
                    'category' => 'application',
                    'action' => 'application_submitted',
                    'entity_type' => 'applications',
                    'entity_id' => $lockedApplication->getKey(),
                    'ip_address' => $request->ip(),
                ]);

                return true;
            });
        } catch (Throwable $exception) {
            if (is_string($path) && ! FileStorage::privateDisk()->delete($path)) {
                report(new RuntimeException('Berkas gagal dibersihkan setelah penyimpanan dibatalkan.'));
            }

            throw $exception;
        }

        if ($previousPath !== null && ! FileStorage::privateDisk()->delete($previousPath)) {
            report(new RuntimeException('Berkas lama tidak dapat dihapus setelah penggantian.'));
        }

        return redirect()
            ->route('applicant.applications.show', $application)
            ->with('status', 'Berkas berhasil diunggah.');
    }

    public function submit(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('update', $application);

        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $requiredDocuments = $this->requiredDocuments($user);

        $submitted = DB::transaction(function () use ($request, $application, $requiredDocuments): bool {
            $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->getKey());
            Gate::authorize('update', $lockedApplication);

            $uploadedDocuments = $lockedApplication->documents()->get(['doc_type', 'file_path']);

            foreach ($requiredDocuments as $requiredDocument) {
                $document = $uploadedDocuments->firstWhere('doc_type', $requiredDocument);

                if ($document === null || ! FileStorage::privateDisk()->exists($document->file_path)) {
                    return false;
                }
            }

            $lockedApplication->update([
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->getKey(),
                'category' => 'application',
                'action' => 'application_submitted',
                'entity_type' => 'applications',
                'entity_id' => $lockedApplication->getKey(),
                'ip_address' => $request->ip(),
            ]);

            return true;
        });

        if (! $submitted) {
            return redirect()
                ->route('applicant.applications.show', $application)
                ->withErrors(['documents' => 'Lengkapi seluruh berkas wajib sebelum mengirim lamaran.']);
        }

        return redirect()
            ->route('applicant.applications.show', $application)
            ->with('status', 'Lamaran berhasil dikirim.');
    }

    public function download(ApplicationDocument $document): StreamedResponse
    {
        $document->loadMissing('application');
        Gate::authorize('view', $document->application);

        $disk = FileStorage::privateDisk();
        abort_unless($disk->exists($document->file_path), 404);

        return $disk->download(
            $document->file_path,
            $document->original_name ?? basename($document->file_path),
        );
    }

    /**
     * @return array<int, string>
     */
    private function requiredDocuments(User $user): array
    {
        return $user->isMagang()
            ? ['cv', 'proposal_magang', 'ktp']
            : ['cv', 'ktp'];
    }

    /**
     * @return array<int, string>
     */
    private function availableDocuments(User $user): array
    {
        return $user->isMagang()
            ? [...$this->requiredDocuments($user), 'surat_pengantar']
            : $this->requiredDocuments($user);
    }

    /**
     * @param  array<int, string>  $copiedPaths
     */
    private function attachMissingProfileDocuments(Application $application, User $applicant, array &$copiedPaths): void
    {
        $profileDocuments = $applicant->profile?->careerProfileData()['docs'] ?? [];
        $documentTypes = $this->availableDocuments($applicant);

        foreach ($documentTypes as $documentType) {
            if ($application->documents()->where('doc_type', $documentType)->exists()) {
                continue;
            }

            $candidateDocument = $profileDocuments[$documentType] ?? null;
            $sourcePath = $candidateDocument['file_path'] ?? null;

            if (! is_string($sourcePath) || ! Storage::disk('local')->exists($sourcePath)) {
                continue;
            }

            $extension = pathinfo($sourcePath, PATHINFO_EXTENSION);
            $destinationPath = 'applications/'.$application->getKey().'/'.Str::uuid()->toString().'.'.$extension;

            if (! Storage::disk('local')->copy($sourcePath, $destinationPath)) {
                throw new RuntimeException('Dokumen profil tidak dapat dilampirkan ke lamaran.');
            }

            $copiedPaths[] = $destinationPath;
            $application->documents()->create([
                'doc_type' => $documentType,
                'file_path' => $destinationPath,
                'original_name' => $candidateDocument['original_name'] ?? null,
            ]);
        }
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deleteCopiedDocuments(array $paths): void
    {
        foreach ($paths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('Dokumen lamaran sementara tidak dapat dibersihkan.'));
            }
        }
    }
}
