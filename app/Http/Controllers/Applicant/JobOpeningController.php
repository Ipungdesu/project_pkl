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

class JobOpeningController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $type = $user->isMagang() ? 'magang' : 'kerja';

        return redirect()->to(route('karir', ['tipe' => $type]).'#daftar-lowongan');
    }

    public function apply(Request $request, JobOpening $jobOpening): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User && in_array($user->role, [null, 'magang', 'karyawan'], true),
            403,
        );

        if (! $user->hasCompleteApplicantProfile()) {
            return redirect()
                ->route('karir')
                ->with('error', 'Lengkapi profil sebelum melamar lowongan.');
        }

        if (! JobOpening::open()->whereKey($jobOpening->getKey())->exists()) {
            return redirect()
                ->to(route('karir', ['tipe' => $jobOpening->type]).'#daftar-lowongan')
                ->with('error', 'Lowongan ini sudah tidak aktif atau melewati batas waktu.');
        }

        try {
            $result = DB::transaction(function () use ($user, $jobOpening): array {
                $applicant = User::query()->lockForUpdate()->findOrFail($user->getKey());
                $expectedType = $applicant->isMagang()
                    ? 'magang'
                    : ($applicant->isKaryawan() ? 'kerja' : $jobOpening->type);

                if (! JobOpening::open()->whereKey($jobOpening->getKey())->exists()) {
                    return ['status' => 'closed', 'type' => $expectedType];
                }

                if (Application::query()
                    ->where('applicant_id', $applicant->getKey())
                    ->where('job_opening_id', $jobOpening->getKey())
                    ->exists()) {
                    return ['status' => 'duplicate', 'type' => $expectedType];
                }

                if ($applicant->role === null) {
                    $applicant->forceFill([
                        'role' => $jobOpening->type === 'magang' ? 'magang' : 'karyawan',
                    ])->save();
                    $expectedType = $jobOpening->type;
                } elseif ($jobOpening->type !== $expectedType) {
                    return ['status' => 'mismatched', 'type' => $expectedType];
                }

                $application = Application::create([
                    'applicant_id' => $applicant->getKey(),
                    'job_opening_id' => $jobOpening->getKey(),
                    'status' => 'draft',
                ]);

                return ['status' => 'created', 'type' => $expectedType, 'application' => $application];
            });
        } catch (QueryException $exception) {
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
            ->with('status', 'Draft lamaran berhasil dibuat. Lengkapi berkas untuk mengirim lamaran.');
    }
}
