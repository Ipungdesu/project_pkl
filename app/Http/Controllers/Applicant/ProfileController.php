<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\IssuedDocument;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\StreamedResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    public function careerWizard(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User && in_array($user->role, [null, 'magang', 'karyawan'], true),
            403,
        );

        return view('karir.profil-lengkapi', [
            'careerProfileData' => $this->careerProfileFor($user),
        ]);
    }

    public function careerProfile(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User && in_array($user->role, [null, 'magang', 'karyawan'], true),
            403,
        );

        return view('karir.profil', [
            'careerProfileData' => $this->careerProfileFor($user),
        ]);
    }

    public function careerData(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User && in_array($user->role, [null, 'magang', 'karyawan'], true),
            403,
        );

        return response()->json([
            'profile' => $this->careerProfileFor($user),
        ]);
    }

    public function issuedDocuments(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isMagang(), 403);

        $documents = IssuedDocument::query()
            ->where('status', 'issued')
            ->whereHas('placement.application', function ($query) use ($user): void {
                $query
                    ->where('applicant_id', $user->getKey())
                    ->where('status', 'accepted')
                    ->whereHas('jobOpening', fn ($jobQuery) => $jobQuery->where('type', 'magang'));
            })
            ->with([
                'placement.application.applicant.profile',
                'placement.application.jobOpening:id,title,type',
                'issuer:id,name',
            ])
            ->latest('issued_at')
            ->latest('id')
            ->get();

        $loa = $documents
            ->where('type', 'loa')
            ->map(fn (IssuedDocument $document): array => $this->issuedDocumentPayload($document))
            ->values();

        $sertifikat = $documents
            ->where('type', 'sertifikat')
            ->filter(fn (IssuedDocument $document): bool => $document->placement?->status === 'completed')
            ->map(fn (IssuedDocument $document): array => $this->issuedDocumentPayload($document))
            ->values();

        return response()->json([
            'loa' => $loa,
            'sertifikat' => $sertifikat,
        ]);
    }

    public function previewIssuedDocument(IssuedDocument $issuedDocument): JsonResponse
    {
        Gate::authorize('view', $issuedDocument);
        abort_unless(in_array($issuedDocument->type, ['loa', 'sertifikat'], true), 404);
        abort_unless($issuedDocument->status === 'issued', 404);
        $issuedDocument->loadMissing([
            'placement.application.applicant.profile',
            'placement.application.jobOpening:id,title,type',
            'issuer:id,name',
        ]);
        $application = $issuedDocument->placement?->application;
        abort_unless(
            $application?->status === 'accepted'
                && $application->jobOpening?->type === 'magang',
            404,
        );
        if ($issuedDocument->type === 'sertifikat') {
            abort_unless($issuedDocument->placement?->status === 'completed', 404);
        }

        return response()->json($this->issuedDocumentPayload($issuedDocument));
    }

    public function downloadIssuedDocument(IssuedDocument $issuedDocument): StreamedResponse
    {
        Gate::authorize('view', $issuedDocument);
        abort_unless(in_array($issuedDocument->type, ['loa', 'sertifikat'], true), 404);
        abort_unless($issuedDocument->status === 'issued', 404);
        $issuedDocument->loadMissing(['placement.application.jobOpening']);
        $application = $issuedDocument->placement?->application;
        abort_unless(
            $application?->status === 'accepted'
                && $application->jobOpening?->type === 'magang',
            404,
        );
        if ($issuedDocument->type === 'sertifikat') {
            abort_unless($issuedDocument->placement?->status === 'completed', 404);
        }
        abort_unless(is_string($issuedDocument->file_path) && trim($issuedDocument->file_path) !== '', 404);

        $disk = Storage::disk('local');
        if (! $disk->exists($issuedDocument->file_path)) {
            $disk = Storage::disk('public');
        }
        abort_unless($disk->exists($issuedDocument->file_path), 404);

        $extension = pathinfo($issuedDocument->file_path, PATHINFO_EXTENSION);
        $label = $issuedDocument->type === 'loa' ? 'LoA' : 'Sertifikat';
        $filename = trim((string) $issuedDocument->doc_number) !== ''
            ? $label.'-'.$issuedDocument->doc_number.'.'.$extension
            : $label.'.'.$extension;

        return $disk->download($issuedDocument->file_path, $filename);
    }

    public function edit(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return redirect()->route('profil');
    }

    public function updateTrack(): JsonResponse
    {
        return response()->json([
            'message' => 'Jalur karir dipilih saat pendaftaran dan tidak dapat diubah.',
        ], 410);
    }

    public function saveCareerData(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User && in_array($user->role, [null, 'magang', 'karyawan'], true),
            403,
        );

        $validated = $request->validate([
            'profile' => ['required', 'array:track,selesai,step,started,avatar,bio,edu,skills,org,work,noWork,social'],
            'profile.track' => [
                'sometimes',
                'nullable',
                Rule::in($user->role === null ? ['magang', 'kerja'] : [$user->isMagang() ? 'magang' : 'kerja']),
            ],
            'profile.selesai' => ['sometimes', 'boolean'],
            'profile.step' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'profile.started' => ['sometimes', 'boolean'],
            'profile.avatar' => ['sometimes', 'nullable', 'string', 'max:400000'],
            'profile.bio' => ['sometimes', 'array:nama,nik,jk,tempatLahir,lahir,hp,alamat,kota,daruratNama,darurat,jenjang'],
            'profile.bio.nama' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.bio.nik' => ['sometimes', 'nullable', 'digits:16'],
            'profile.bio.jk' => ['sometimes', 'nullable', Rule::in(['Laki-Laki', 'Perempuan'])],
            'profile.bio.tempatLahir' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.bio.lahir' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'profile.bio.hp' => ['sometimes', 'nullable', 'regex:/^08\d{7,12}$/'],
            'profile.bio.alamat' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'profile.bio.kota' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.bio.daruratNama' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.bio.darurat' => ['sometimes', 'nullable', 'regex:/^08\d{7,12}$/'],
            'profile.bio.jenjang' => ['sometimes', 'nullable', 'string', 'max:50'],
            'profile.edu' => ['sometimes', 'array', 'max:3'],
            'profile.edu.*' => ['array:jenjang,inst,prodi,kota,ipk,mulai,lulus,now,nim,semester'],
            'profile.edu.*.jenjang' => ['sometimes', 'nullable', 'string', 'max:50'],
            'profile.edu.*.inst' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.edu.*.prodi' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.edu.*.kota' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.edu.*.ipk' => ['sometimes', 'nullable', 'numeric', 'between:0,4'],
            'profile.edu.*.mulai' => ['sometimes', 'nullable', 'integer', 'between:1990,'.(now()->year + 6)],
            'profile.edu.*.lulus' => ['sometimes', 'nullable', 'integer', 'between:1990,'.(now()->year + 6)],
            'profile.edu.*.now' => ['sometimes', 'boolean'],
            'profile.edu.*.nim' => ['sometimes', 'nullable', 'string', 'max:100'],
            'profile.edu.*.semester' => ['sometimes', 'nullable', 'integer', 'between:1,14'],
            'profile.skills' => ['sometimes', 'array', 'max:10'],
            'profile.skills.*' => ['required', 'string', 'max:100'],
            'profile.org' => ['sometimes', 'array', 'max:3'],
            'profile.org.*' => ['array:nama,jabatan,periode'],
            'profile.org.*.nama' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.org.*.jabatan' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.org.*.periode' => ['sometimes', 'nullable', 'string', 'max:100'],
            'profile.work' => ['sometimes', 'array', 'max:3'],
            'profile.work.*' => ['array:usaha,posisi,mulai,selesai,now,desk'],
            'profile.work.*.usaha' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.work.*.posisi' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profile.work.*.mulai' => ['sometimes', 'nullable', 'date_format:Y-m'],
            'profile.work.*.selesai' => ['sometimes', 'nullable', 'date_format:Y-m'],
            'profile.work.*.now' => ['sometimes', 'boolean'],
            'profile.work.*.desk' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'profile.noWork' => ['sometimes', 'boolean'],
            'profile.social' => ['sometimes', 'array:ig,x,tiktok,linkedin,facebook'],
            'profile.social.ig' => ['sometimes', 'nullable', 'url', 'max:255'],
            'profile.social.x' => ['sometimes', 'nullable', 'url', 'max:255'],
            'profile.social.tiktok' => ['sometimes', 'nullable', 'url', 'max:255'],
            'profile.social.linkedin' => ['sometimes', 'nullable', 'url', 'max:255'],
            'profile.social.facebook' => ['sometimes', 'nullable', 'url', 'max:255'],
        ]);

        $profileData = $validated['profile'];
        $profile = $user->profile()->firstOrNew([], ['full_name' => $user->name]);
        $bio = $profileData['bio'] ?? [];
        $education = $profileData['edu'] ?? [];
        $isComplete = (bool) ($profileData['selesai'] ?? false);

        if ($isComplete) {
            if (! in_array($user->role, ['magang', 'karyawan'], true) && ! in_array($profileData['track'] ?? null, ['magang', 'kerja'], true)) {
                throw ValidationException::withMessages(['profile.track' => 'Pilih jalur karir terlebih dahulu.']);
            }

            $requiredBioFields = [
                'nama' => 'Nama lengkap wajib diisi.',
                'jk' => 'Jenis kelamin wajib dipilih.',
                'tempatLahir' => 'Tempat lahir wajib diisi.',
                'lahir' => 'Tanggal lahir wajib diisi.',
                'hp' => 'Nomor HP wajib diisi.',
                'alamat' => 'Alamat wajib diisi.',
                'kota' => 'Domisili wajib diisi.',
                'daruratNama' => 'Nama kontak darurat wajib diisi.',
                'darurat' => 'Nomor kontak darurat wajib diisi.',
            ];

            foreach ($requiredBioFields as $field => $message) {
                if (! filled($bio[$field] ?? null) && ! ($field === 'hp' && filled($profile->phone_encrypted))) {
                    throw ValidationException::withMessages(["profile.bio.{$field}" => $message]);
                }
            }

            if (! filled($bio['nik'] ?? null) && ! filled($profile->nik_hash)) {
                throw ValidationException::withMessages(['profile.bio.nik' => 'NIK wajib diisi.']);
            }

            $educationLevel = collect($education)->first(fn (array $item): bool => filled($item['jenjang'] ?? null));

            if (! filled($educationLevel['jenjang'] ?? null) && ! filled($profile->last_education)) {
                throw ValidationException::withMessages(['profile.edu' => 'Jenjang pendidikan wajib dipilih.']);
            }

            $track = $profileData['track'] ?? ($user->isMagang() ? 'magang' : 'kerja');
            $storedDocuments = $profile->careerProfileData()['docs'] ?? [];
            $requiredDocuments = $track === 'magang' ? ['cv', 'proposal_magang', 'ktp'] : ['cv', 'ktp'];

            foreach ($requiredDocuments as $documentType) {
                $path = $storedDocuments[$documentType]['file_path'] ?? null;

                if (! is_string($path) || ! Storage::disk('local')->exists($path)) {
                    throw ValidationException::withMessages([
                        'profile.documents' => 'Unggah seluruh dokumen wajib sebelum menyimpan profil.',
                    ]);
                }
            }
        }

        try {
            DB::transaction(function () use ($profile, $profileData, $bio, $education, $isComplete, $user): void {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
                $selectedTrack = $profileData['track'] ?? null;

                if ($lockedUser->role === null && in_array($selectedTrack, ['magang', 'kerja'], true)) {
                    $lockedUser->forceFill([
                        'role' => $selectedTrack === 'magang' ? 'magang' : 'karyawan',
                    ])->save();
                } elseif (
                    $selectedTrack !== null
                    && $selectedTrack !== ($lockedUser->isMagang() ? 'magang' : 'kerja')
                ) {
                    throw ValidationException::withMessages([
                        'profile.track' => 'Jalur karir tidak dapat diubah setelah dipilih.',
                    ]);
                }

                if (array_key_exists('nama', $bio)) {
                    $profile->full_name = $bio['nama'];
                }

                if (array_key_exists('tempatLahir', $bio)) {
                    $profile->birth_place = $bio['tempatLahir'];
                }

                if (array_key_exists('lahir', $bio)) {
                    $profile->birth_date = $bio['lahir'];
                }

                if (array_key_exists('alamat', $bio)) {
                    $profile->address = $bio['alamat'];
                }

                $educationLevel = collect($education)->first(fn (array $item): bool => filled($item['jenjang'] ?? null));

                if (filled($educationLevel['jenjang'] ?? null)) {
                    $profile->last_education = $educationLevel['jenjang'];
                }

                if (filled($bio['nik'] ?? null)) {
                    $nikHash = hash_hmac('sha256', (string) $bio['nik'], (string) config('app.key'));
                    $duplicateNikExists = Profile::query()
                        ->where('nik_hash', $nikHash)
                        ->whereKeyNot($profile->getKey())
                        ->exists();

                    if ($duplicateNikExists) {
                        throw ValidationException::withMessages(['profile.bio.nik' => 'NIK ini telah terdaftar pada akun lain.']);
                    }

                    $profile->nik_encrypted = $bio['nik'];
                }

                if (filled($bio['hp'] ?? null)) {
                    $profile->phone_encrypted = $bio['hp'];
                }

                $careerData = $profile->careerProfileData();
                $careerData = array_replace($careerData, Arr::except($profileData, [
                    'bio',
                    'track',
                    'selesai',
                    'docs',
                ]));

                if (array_key_exists('bio', $profileData)) {
                    $safeBio = Arr::only($bio, ['jk', 'kota', 'daruratNama', 'darurat']);
                    if (array_key_exists('darurat', $safeBio) && filled($safeBio['darurat'])) {
                        $safeBio['darurat'] = Crypt::encryptString((string) $safeBio['darurat']);
                    }
                    $careerData['bio'] = array_replace($careerData['bio'] ?? [], $safeBio);
                }

                $careerData['selesai'] = $isComplete || (bool) ($careerData['selesai'] ?? false);
                $profile->save();
                $profile->storeCareerProfileData($careerData);

                if ($lockedUser->isMagang() && $education !== []) {
                    $currentEducation = collect($education)->first(fn (array $item): bool => (bool) ($item['now'] ?? false));

                    if ($currentEducation !== null) {
                        $lockedUser->internDetail()->updateOrCreate([], [
                            'university' => $currentEducation['inst'] ?? '',
                            'major' => $currentEducation['prodi'] ?? '',
                            'student_id_number' => $currentEducation['nim'] ?? null,
                            'semester' => $currentEducation['semester'] ?? null,
                        ]);
                    }
                }

                ActivityLog::create([
                    'user_id' => $user->getKey(),
                    'category' => 'application',
                    'action' => $isComplete ? 'career_profile_completed' : 'career_profile_saved',
                    'entity_type' => 'profiles',
                    'entity_id' => $profile->getKey(),
                ]);
            });
        } catch (QueryException $exception) {
            $isDuplicateNik = ($exception->errorInfo[0] ?? null) === '23505'
                && str_contains($exception->getMessage(), 'profiles_nik_hash_unique');

            if (! $isDuplicateNik) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'profile.bio.nik' => 'NIK ini telah terdaftar pada akun lain.',
            ]);
        }

        return response()->json(['status' => 'saved']);
    }

    public function storeCareerDocument(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->role === null) {
            throw ValidationException::withMessages([
                'track' => 'Pilih jalur karir terlebih dahulu sebelum mengunggah dokumen.',
            ]);
        }

        abort_unless(in_array($user->role, ['magang', 'karyawan'], true), 403);

        $availableDocuments = $user->isMagang()
            ? ['cv', 'proposal_magang', 'ktp', 'surat_pengantar']
            : ['cv', 'ktp'];
        $validated = $request->validate([
            'doc_type' => ['required', Rule::in($availableDocuments)],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $profile = $user->profile()->firstOrNew([], ['full_name' => $user->name]);
        $careerData = $profile->exists ? $profile->careerProfileData() : [];
        $previousPath = $careerData['docs'][$validated['doc_type']]['file_path'] ?? null;
        $path = null;

        try {
            $path = $request->file('file')->storeAs(
                'candidate-documents/'.$user->getKey(),
                Str::uuid()->toString().'.'.$request->file('file')->extension(),
                'local',
            );

            if (! is_string($path)) {
                throw new RuntimeException('Berkas tidak dapat disimpan ke penyimpanan privat.');
            }

            DB::transaction(function () use ($profile, $careerData, $validated, $path, $request, $user): void {
                $profile->save();
                $careerData['docs'][$validated['doc_type']] = [
                    'file_path' => $path,
                    'original_name' => basename($request->file('file')->getClientOriginalName()),
                ];
                $profile->storeCareerProfileData($careerData);

                ActivityLog::create([
                    'user_id' => $user->getKey(),
                    'category' => 'document',
                    'action' => 'candidate_document_uploaded',
                    'entity_type' => 'profiles',
                    'entity_id' => $profile->getKey(),
                    'ip_address' => $request->ip(),
                    'metadata' => ['doc_type' => $validated['doc_type']],
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($path) && ! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('Berkas gagal dibersihkan setelah penyimpanan dibatalkan.'));
            }

            throw $exception;
        }

        if (is_string($previousPath) && $previousPath !== $path && ! Storage::disk('local')->delete($previousPath)) {
            report(new RuntimeException('Berkas kandidat lama tidak dapat dihapus setelah penggantian.'));
        }

        $user->unsetRelation('profile');
        $user->load('profile');
        $documents = $this->documentsFor($user);

        return response()->json([
            'status' => 'uploaded',
            'documents' => $documents,
            'documentsComplete' => $user->hasRequiredApplicantDocuments(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $profile = $user->profile()->first();
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, \Closure $fail) use ($profile): void {
                    $query = Profile::query()->where(
                        'nik_hash',
                        hash_hmac('sha256', (string) $value, (string) config('app.key')),
                    );

                    if ($profile !== null) {
                        $query->whereKeyNot($profile->getKey());
                    }

                    if ($query->exists()) {
                        $fail('NIK ini telah terdaftar pada akun lain.');
                    }
                },
            ],
            'phone' => ['required', 'string', 'max:30'],
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'address' => ['required', 'string', 'max:2000'],
            'last_education' => ['required', 'string', 'max:100'],
            'university' => [$user->isMagang() ? 'required' : 'exclude', 'string', 'max:255'],
            'major' => [$user->isMagang() ? 'required' : 'exclude', 'string', 'max:255'],
            'student_id_number' => [$user->isMagang() ? 'required' : 'exclude', 'string', 'max:100'],
            'semester' => [$user->isMagang() ? 'required' : 'exclude', 'integer', 'between:1,14'],
        ]);

        try {
            DB::transaction(function () use ($request, $user, $validated): void {
                $profile = $user->profile()->firstOrNew();
                $profile->fill([
                    'full_name' => $validated['full_name'],
                    'birth_place' => $validated['birth_place'],
                    'birth_date' => $validated['birth_date'],
                    'address' => $validated['address'],
                    'last_education' => $validated['last_education'],
                ]);
                $profile->nik_encrypted = $validated['nik'];
                $profile->phone_encrypted = $validated['phone'];
                $profile->save();

                if ($user->isMagang()) {
                    $user->internDetail()->updateOrCreate([], [
                        'university' => $validated['university'],
                        'major' => $validated['major'],
                        'student_id_number' => $validated['student_id_number'],
                        'semester' => $validated['semester'],
                    ]);
                }

                ActivityLog::create([
                    'user_id' => $user->getKey(),
                    'category' => 'application',
                    'action' => 'profile_updated',
                    'entity_type' => 'profiles',
                    'entity_id' => $profile->getKey(),
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (QueryException $exception) {
            $isDuplicateNik = ($exception->errorInfo[0] ?? null) === '23505'
                && str_contains($exception->getMessage(), 'profiles_nik_hash_unique');

            if (! $isDuplicateNik) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'nik' => 'NIK ini telah terdaftar pada akun lain.',
            ]);
        }

        return redirect()
            ->route('profil')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function issuedDocumentPayload(IssuedDocument $issuedDocument): array
    {
        $placement = $issuedDocument->placement;
        $application = $placement?->application;
        $applicant = $application?->applicant;
        $profile = $applicant?->profile;

        $fileAvailable = false;
        if (is_string($issuedDocument->file_path) && trim($issuedDocument->file_path) !== '') {
            $fileAvailable = Storage::disk('local')->exists($issuedDocument->file_path)
                || Storage::disk('public')->exists($issuedDocument->file_path);
        }

        $period = null;
        if ($placement?->start_date && $placement?->end_date) {
            $period = $placement->start_date->locale('id')->translatedFormat('d F Y')
                .' - '
                .$placement->end_date->locale('id')->translatedFormat('d F Y');
        }

        return [
            'id' => $issuedDocument->getKey(),
            'type' => $issuedDocument->type,
            'status' => $issuedDocument->status,
            'docNumber' => $issuedDocument->doc_number,
            'position' => $application?->jobOpening?->title,
            'recipientName' => $profile?->full_name ?? $applicant?->name,
            'period' => $period,
            'division' => $placement?->division,
            'mentorName' => $placement?->mentor_name,
            'startDate' => $placement?->start_date?->toDateString(),
            'endDate' => $placement?->end_date?->toDateString(),
            'issuedAt' => $issuedDocument->issued_at?->toISOString(),
            'issuedAtFormatted' => $issuedDocument->issued_at
                ? $issuedDocument->issued_at->locale('id')->translatedFormat('d F Y')
                : null,
            'issuerName' => $issuedDocument->issuer?->name,
            'fileAvailable' => $fileAvailable,
            'previewUrl' => route('applicant.issued-documents.preview', [
                'issuedDocument' => $issuedDocument->getKey(),
            ]),
            'downloadUrl' => route('applicant.issued-documents.download', [
                'issuedDocument' => $issuedDocument->getKey(),
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function careerProfileFor(User $user): array
    {
        $user->loadMissing(['profile', 'internDetail']);
        $profile = $user->profile;
        $careerData = $profile?->careerProfileData() ?? [];
        $bio = $careerData['bio'] ?? [];

        if (filled($bio['darurat'] ?? null)) {
            $bio['darurat'] = Crypt::decryptString($bio['darurat']);
        }

        $careerData['track'] = match ($user->role) {
            'magang' => 'magang',
            'karyawan' => 'kerja',
            default => null,
        };
        $careerData['bio'] = array_merge($bio, [
            'nama' => $profile?->full_name ?? $user->name,
            'nik' => '',
            'tempatLahir' => $profile?->birth_place ?? '',
            'lahir' => $profile?->birth_date?->format('Y-m-d') ?? '',
            'hp' => '',
            'alamat' => $profile?->address ?? '',
            'jenjang' => $profile?->last_education ?? '',
        ]);
        $careerData['nikPersisted'] = filled($profile?->nik_hash);
        $careerData['phonePersisted'] = filled($profile?->phone_encrypted);
        $careerData['maskedNik'] = $profile?->maskedNik();
        $careerData['maskedPhone'] = $profile?->maskedPhone();
        $careerData['selesai'] = (bool) ($careerData['selesai'] ?? false)
            && $user->hasCompleteApplicantProfile()
            && $user->hasRequiredApplicantDocuments();
        $careerData['documents'] = $this->documentsFor($user);
        $careerData['documentsComplete'] = $user->hasRequiredApplicantDocuments();
        unset($careerData['docs']);

        if ($user->isMagang() && $user->internDetail !== null && ! isset($careerData['edu'])) {
            $careerData['edu'] = [[
                'jenjang' => '',
                'inst' => $user->internDetail->university,
                'prodi' => $user->internDetail->major,
                'kota' => '',
                'ipk' => '',
                'mulai' => '',
                'lulus' => '',
                'now' => true,
                'nim' => $user->internDetail->student_id_number,
                'semester' => $user->internDetail->semester,
            ]];
        }

        return $careerData;
    }

    /**
     * @return array<string, array{uploaded: bool, original_name: string|null}>
     */
    private function documentsFor(User $user): array
    {
        $user->loadMissing('profile');
        $careerData = $user->profile?->careerProfileData() ?? [];
        $storedDocuments = $careerData['docs'] ?? [];
        $documentTypes = $user->isMagang()
            ? ['cv', 'proposal_magang', 'ktp', 'surat_pengantar']
            : ($user->isKaryawan() ? ['cv', 'ktp'] : []);
        $documents = [];

        foreach ($documentTypes as $documentType) {
            $document = $storedDocuments[$documentType] ?? [];
            $path = $document['file_path'] ?? null;
            $uploaded = is_string($path) && Storage::disk('local')->exists($path);
            $documents[$documentType] = [
                'uploaded' => $uploaded,
                'original_name' => $uploaded ? ($document['original_name'] ?? null) : null,
            ];
        }

        return $documents;
    }
}
