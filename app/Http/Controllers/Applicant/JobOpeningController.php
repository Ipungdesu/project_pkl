<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class JobOpeningController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->role === null) {
            return redirect()->route('profil.lengkapi');
        }

        $type = $user->isMagang() ? 'magang' : 'kerja';

        return redirect()->to(route('karir', ['tipe' => $type]).'#daftar-lowongan');
    }

    public function apply(Request $request, JobOpening $jobOpening): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->role === null) {
            return redirect()
                ->route('profil.lengkapi')
                ->with('error', 'Pilih jalur karir dan lengkapi profil sebelum melamar lowongan.');
        }

        abort_unless(in_array($user->role, ['magang', 'karyawan'], true), 403);

        if (! $user->hasCompleteApplicantProfile() || ! $user->hasRequiredApplicantDocuments()) {
            return redirect()
                ->route('profil.lengkapi')
                ->with('error', 'Lengkapi profil dan seluruh dokumen wajib sebelum melamar lowongan.');
        }

        if (! JobOpening::open()->whereKey($jobOpening->getKey())->exists()) {
            return redirect()
                ->to(route('karir', ['tipe' => $jobOpening->type]).'#daftar-lowongan')
                ->with('error', 'Lowongan ini sudah tidak aktif atau melewati batas waktu.');
        }

        $copiedPaths = [];

        try {
            $result = DB::transaction(function () use ($user, $jobOpening, &$copiedPaths): array {
                $applicant = User::query()->lockForUpdate()->findOrFail($user->getKey());
                $expectedType = $applicant->isMagang() ? 'magang' : 'kerja';

                if (! JobOpening::open()->whereKey($jobOpening->getKey())->exists()) {
                    return ['status' => 'closed', 'type' => $expectedType];
                }

                if (! $applicant->hasCompleteApplicantProfile()) {
                    return ['status' => 'profile_missing', 'type' => $expectedType];
                }

                if (! $applicant->hasRequiredApplicantDocuments()) {
                    return ['status' => 'documents_missing', 'type' => $expectedType];
                }

                if (Application::query()
                    ->where('applicant_id', $applicant->getKey())
                    ->where('job_opening_id', $jobOpening->getKey())
                    ->exists()) {
                    return ['status' => 'duplicate', 'type' => $expectedType];
                }

                if ($jobOpening->type !== $expectedType) {
                    return ['status' => 'mismatched', 'type' => $expectedType];
                }

                $application = Application::create([
                    'applicant_id' => $applicant->getKey(),
                    'job_opening_id' => $jobOpening->getKey(),
                    'status' => 'draft',
                ]);

                $profileDocuments = $applicant->profile->careerProfileData()['docs'] ?? [];
                $documentTypes = $applicant->isMagang()
                    ? ['cv', 'proposal_magang', 'ktp', 'surat_pengantar']
                    : ['cv', 'ktp'];

                foreach ($documentTypes as $documentType) {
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

                return ['status' => 'created', 'type' => $expectedType, 'application' => $application];
            });
        } catch (QueryException $exception) {
            $this->deleteCopiedDocuments($copiedPaths);
            $duplicateExists = Application::query()
                ->where('applicant_id', $user->getKey())
                ->where('job_opening_id', $jobOpening->getKey())
                ->exists();

            if (! $duplicateExists) {
                throw $exception;
            }

            return redirect()
                ->to(route('karir', ['tipe' => $jobOpening->type]).'#daftar-lowongan')
                ->with('error', 'Anda sudah pernah melamar lowongan ini.');
        } catch (Throwable $exception) {
            $this->deleteCopiedDocuments($copiedPaths);

            throw $exception;
        }

        if ($result['status'] === 'profile_missing') {
            return redirect()
                ->route('profil.lengkapi')
                ->with('error', 'Lengkapi profil sebelum melamar lowongan.');
        }

        if ($result['status'] === 'documents_missing') {
            return redirect()
                ->route('profil.lengkapi')
                ->with('error', 'Unggah seluruh dokumen wajib pada profil sebelum melamar lowongan.');
        }

        if ($result['status'] === 'closed') {
            return redirect()
                ->to(route('karir', ['tipe' => $jobOpening->type]).'#daftar-lowongan')
                ->with('error', 'Lowongan ini sudah tidak aktif atau melewati batas waktu.');
        }

        if ($result['status'] === 'duplicate') {
            return redirect()
                ->to(route('karir', ['tipe' => $result['type']]).'#daftar-lowongan')
                ->with('error', 'Anda sudah pernah melamar lowongan ini.');
        }

        if ($result['status'] === 'mismatched') {
            return redirect()
                ->to(route('karir', ['tipe' => $result['type']]).'#daftar-lowongan')
                ->with('error', 'Lowongan ini tidak sesuai dengan jalur akun Anda.');
        }

        $application = $result['application'];

        return redirect()
            ->route('applicant.applications.show', $application)
            ->with('status', 'Draft lamaran berhasil dibuat. Dokumen dari profil telah dilampirkan otomatis.');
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
