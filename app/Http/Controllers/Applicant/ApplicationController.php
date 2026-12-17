<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Filesystem\FilesystemAdapter;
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

        $application->load(['jobOpening', 'documents', 'statusHistory', 'applicant.profile']);

        $applicant = $application->applicant;
        $requiredDocuments = $this->requiredDocuments($applicant);
        $availableDocuments = $this->availableDocuments($applicant);
        $profileDocuments = $application->status === 'draft'
            ? $this->availableProfileDocuments($applicant, $availableDocuments)
            : [];

        $missingRequiredCount = 0;

        foreach ($requiredDocuments as $docType) {
            $attached = $application->documents->firstWhere('doc_type', $docType);
            $hasAttached = $attached !== null && FileStorage::resolvePrivateDisk($attached->file_path) !== null;
            $hasProfile = array_key_exists($docType, $profileDocuments);

            if (! $hasAttached && ! $hasProfile) {
                $missingRequiredCount++;
            }
        }

        return view('applicant.applications.show', [
            'application' => $application,
            'requiredDocuments' => $requiredDocuments,
            'availableDocuments' => $availableDocuments,
            'profileDocuments' => $profileDocuments,
            'missingRequiredCount' => $missingRequiredCount,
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

                    if ($document === null || FileStorage::resolvePrivateDisk($document->file_path) === null) {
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
            $this->deleteCopiedDocuments($copiedPaths);

            throw $exception;
        }

        if (! $submitted) {
            return redirect()
                ->route('applicant.applications.show', $application)
                ->withErrors(['documents' => 'Lengkapi seluruh berkas wajib sebelum mengirim lamaran.']);
        }

        return redirect()
            ->route('applicant.applications.show', $application)
            ->with('status', 'Lamaran berhasil dikirim.');
    }

    public function download(Request $request, ApplicationDocument $document): StreamedResponse
    {
        Gate::authorize('download', $document);

        $filePath = ltrim(trim((string) $document->file_path), '/');
        $disk = FileStorage::resolvePrivateDisk($filePath);
        abort_unless($disk !== null && $filePath !== '', 404, 'Berkas dokumen tidak ditemukan di penyimpanan.');

        $rawName = basename((string) ($document->original_name ?: $filePath));
        $downloadName = preg_replace('/[\r\n"\\\\\/]+/', '_', $rawName);

        if (! is_string($downloadName) || trim($downloadName) === '') {
            $downloadName = basename($filePath);
        }

        $user = $request->user();

        if ($user instanceof User) {
            ActivityLog::create([
                'user_id' => $user->getKey(),
                'category' => 'document',
                'action' => 'application_document_downloaded',
                'entity_type' => 'application_documents',
                'entity_id' => $document->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => [
                    'application_id' => $document->application_id,
                    'doc_type' => $document->doc_type,
                ],
            ]);
        }

        return $disk->download($filePath, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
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
     * @param  array<int, string>  $documentTypes
     * @return array<string, array{file_path: string, original_name: string}>
     */
    private function availableProfileDocuments(User $applicant, array $documentTypes): array
    {
        $profileDocuments = $applicant->profile?->careerProfileData()['docs'] ?? [];
        $resolved = [];

        foreach ($documentTypes as $documentType) {
            $candidate = $profileDocuments[$documentType] ?? null;
            $sourcePath = $candidate['file_path'] ?? null;

            if (! is_string($sourcePath) || FileStorage::resolvePrivateDisk($sourcePath) === null) {
                continue;
            }

            $originalName = $candidate['original_name'] ?? null;
            $resolved[$documentType] = [
                'file_path' => $sourcePath,
                'original_name' => is_string($originalName) && trim($originalName) !== ''
                    ? $originalName
                    : basename($sourcePath),
            ];
        }

        return $resolved;
    }

    /**
     * @param  array<int, array{disk: FilesystemAdapter, path: string}>  $copiedPaths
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
            $sourceDisk = FileStorage::resolvePrivateDisk(is_string($sourcePath) ? $sourcePath : null);

            if (! is_string($sourcePath) || $sourceDisk === null) {
                continue;
            }

            $extension = pathinfo($sourcePath, PATHINFO_EXTENSION);
            $destinationPath = 'applications/'.$application->getKey().'/'.Str::uuid()->toString().'.'.$extension;

            if (! $sourceDisk->copy($sourcePath, $destinationPath)) {
                throw new RuntimeException('Dokumen profil tidak dapat dilampirkan ke lamaran.');
            }

            $copiedPaths[] = ['disk' => $sourceDisk, 'path' => $destinationPath];
            $application->documents()->create([
                'doc_type' => $documentType,
                'file_path' => $destinationPath,
                'original_name' => $candidateDocument['original_name'] ?? null,
            ]);
        }
    }

    /**
     * @param  array<int, array{disk: FilesystemAdapter, path: string}>  $paths
     */
    private function deleteCopiedDocuments(array $paths): void
    {
        foreach ($paths as $entry) {
            if (! $entry['disk']->delete($entry['path'])) {
                report(new RuntimeException('Dokumen lamaran sementara tidak dapat dibersihkan.'));
            }
        }
    }
}
