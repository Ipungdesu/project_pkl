<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\IssuedDocument;
use App\Models\Profile;
use App\Models\User;
use App\Services\DocumentService;
use App\Support\CompanyProfile;
use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use League\Flysystem\Local\LocalFilesystemAdapter;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
            ->whereIn('type', ['loa', 'sertifikat'])
            ->visibleToIntern()
            ->whereHas('placement.application', function (Builder $query) use ($user): void {
                $query->where('applicant_id', $user->getKey());
            })
            ->with([
                'placement.application.applicant.profile',
                'placement.application.jobOpening:id,title,type',
                'issuer:id,name',
                'template:id,name',
            ])
            ->latest('issued_at')
            ->latest('id')
            ->get();

        $pendingTypes = IssuedDocument::query()
            ->whereIn('type', ['loa', 'sertifikat'])
            ->whereNull('revoked_at')
            ->where(function (Builder $query): void {
                $query->where('status', 'requested')
                    ->orWhere(function (Builder $scheduled): void {
                        $scheduled->where('status', 'issued')
                            ->whereNotNull('release_at')
                            ->where('release_at', '>', now());
                    });
            })
            ->whereHas('placement.application', function (Builder $query) use ($user): void {
                $query->where('applicant_id', $user->getKey());
            })
            ->distinct()
            ->pluck('type')
            ->all();

        $loa = $documents
            ->where('type', 'loa')
            ->map(fn (IssuedDocument $document): array => $this->issuedDocumentPayload($document))
            ->values();

        $sertifikat = $documents
            ->where('type', 'sertifikat')
            ->map(fn (IssuedDocument $document): array => $this->issuedDocumentPayload($document))
            ->values();

        return response()->json([
            'loa' => $loa,
            'sertifikat' => $sertifikat,
            'status' => [
                'loa' => $loa->isNotEmpty()
                    ? 'issued'
                    : (in_array('loa', $pendingTypes, true) ? 'pending' : 'none'),
                'sertifikat' => $sertifikat->isNotEmpty()
                    ? 'issued'
                    : (in_array('sertifikat', $pendingTypes, true) ? 'pending' : 'none'),
            ],
        ]);
    }

    public function previewIssuedDocument(IssuedDocument $issuedDocument): JsonResponse
    {
        Gate::authorize('view', $issuedDocument);
        abort_unless(in_array($issuedDocument->type, ['loa', 'sertifikat'], true), 404);

        $issuedDocument->loadMissing([
            'placement.application.applicant.profile',
            'placement.application.jobOpening:id,title,type',
            'issuer:id,name',
            'template:id,name',
        ]);

        return response()->json($this->issuedDocumentPayload($issuedDocument));
    }

    public function printIssuedDocument(
        Request $request,
        IssuedDocument $issuedDocument,
        DocumentService $documentService,
    ): View {
        Gate::authorize('view', $issuedDocument);
        abort_unless(in_array($issuedDocument->type, ['loa', 'sertifikat'], true), 404);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $documentService->recordViewed($issuedDocument, $user, $request->ip());

        if ($issuedDocument->type === 'loa') {
            return view($documentService->templateViewFor('loa'), [
                'document' => $issuedDocument,
                'company' => CompanyProfile::all(),
                'isPreview' => false,
                'backUrl' => route('profil', ['menu' => 'loa']),
            ]);
        }

        $issuedDocument->loadMissing([
            'placement.application.applicant.profile',
            'placement.application.applicant.internDetail',
            'issuer:id,name',
            'template',
        ]);

        return view('admin.sertifikat-print', [
            'certificate' => $issuedDocument,
            'backUrl' => route('profil', ['menu' => 'sertifikat']),
            'backLabel' => 'Kembali ke Profil',
        ]);
    }

    public function downloadIssuedDocument(IssuedDocument $issuedDocument): StreamedResponse
    {
        Gate::authorize('view', $issuedDocument);
        abort_unless(in_array($issuedDocument->type, ['loa', 'sertifikat'], true), 404);

        $disk = $this->resolveDocumentDisk($issuedDocument->file_path, checkRemote: true);
        abort_unless($disk !== null && is_string($issuedDocument->file_path), 404);

        $extension = pathinfo($issuedDocument->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $label = $issuedDocument->type === 'loa' ? 'LoA' : 'Sertifikat';
        $safeNumber = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim((string) $issuedDocument->doc_number));
        $filename = is_string($safeNumber) && trim($safeNumber, '-') !== ''
            ? $label.'-'.trim($safeNumber, '-').'.'.$extension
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
                    'avatar',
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

    public function updatePhoto(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User && in_array($user->role, [null, 'magang', 'karyawan'], true),
            403,
        );

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:2048'],
        ], [
            'photo.required' => 'Pilih foto profil terlebih dahulu.',
            'photo.image' => 'Berkas yang diunggah harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, atau PNG.',
            'photo.extensions' => 'Format foto harus JPG, JPEG, atau PNG.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $photo = $validated['photo'];
        if (! $photo instanceof UploadedFile) {
            throw new RuntimeException('Foto profil tidak valid.');
        }

        $profile = $user->profile()->firstOrNew([], ['full_name' => $user->name]);
        $oldPath = $profile->photo_path;
        $newPath = $photo->storePublicly('avatars', FileStorage::publicDiskName());

        if (! is_string($newPath)) {
            throw new RuntimeException('Foto profil gagal disimpan ke storage.');
        }

        try {
            DB::transaction(function () use ($request, $user, $profile, $newPath): void {
                $profile->forceFill([
                    'photo_path' => $newPath,
                ])->save();

                ActivityLog::create([
                    'user_id' => $user->getKey(),
                    'category' => 'application',
                    'action' => 'profile_photo_updated',
                    'entity_type' => 'profiles',
                    'entity_id' => $profile->getKey(),
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (Throwable $exception) {
            $this->deleteStoredPublicFile($newPath);

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $newPath) {
            $this->deleteStoredPublicFile($oldPath);
        }

        $profile->refresh();

        return response()->json([
            'status' => 'uploaded',
            'photoUrl' => $profile->photoUrl,
        ]);
    }

    public function destroyPhoto(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User && in_array($user->role, [null, 'magang', 'karyawan'], true),
            403,
        );

        $profile = $user->profile()->first();
        $oldPath = $profile?->photo_path;

        if ($profile === null || $oldPath === null) {
            return response()->json([
                'status' => 'deleted',
                'photoUrl' => null,
            ]);
        }

        DB::transaction(function () use ($request, $user, $profile): void {
            $profile->forceFill([
                'photo_path' => null,
            ])->save();

            ActivityLog::create([
                'user_id' => $user->getKey(),
                'category' => 'application',
                'action' => 'profile_photo_removed',
                'entity_type' => 'profiles',
                'entity_id' => $profile->getKey(),
                'ip_address' => $request->ip(),
            ]);
        });

        $this->deleteStoredPublicFile($oldPath);

        return response()->json([
            'status' => 'deleted',
            'photoUrl' => null,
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
        $snapshot = is_array($issuedDocument->data_snapshot) ? $issuedDocument->data_snapshot : [];

        $fileAvailable = $this->resolveDocumentDisk($issuedDocument->file_path, checkRemote: false) !== null;

        $startDate = $this->parseDateValue($snapshot['tanggal_mulai'] ?? null) ?? $placement?->start_date;
        $endDate = $this->parseDateValue($snapshot['tanggal_selesai'] ?? null) ?? $placement?->end_date;

        $period = null;
        if ($startDate !== null && $endDate !== null) {
            $period = $startDate->locale('id')->translatedFormat('d F Y')
                .' - '
                .$endDate->locale('id')->translatedFormat('d F Y');
        }

        $recipientName = filled($snapshot['nama_tampil'] ?? null)
            ? (string) $snapshot['nama_tampil']
            : ($profile?->full_name ?? $applicant?->name);

        $division = filled($snapshot['divisi'] ?? null)
            ? (string) $snapshot['divisi']
            : $placement?->division;

        $mentorName = filled($snapshot['mentor'] ?? null)
            ? (string) $snapshot['mentor']
            : $placement?->mentor_name;

        return [
            'id' => $issuedDocument->getKey(),
            'type' => $issuedDocument->type,
            'status' => $issuedDocument->display_status,
            'docNumber' => $issuedDocument->doc_number,
            'position' => $application?->jobOpening?->title,
            'recipientName' => $recipientName,
            'period' => $period,
            'division' => $division,
            'mentorName' => $mentorName,
            'templateName' => $issuedDocument->template?->name,
            'startDate' => $startDate?->toDateString(),
            'endDate' => $endDate?->toDateString(),
            'issuedAt' => $issuedDocument->issued_at?->toISOString(),
            'issuedAtFormatted' => $issuedDocument->issued_at
                ? $issuedDocument->issued_at->locale('id')->translatedFormat('d F Y')
                : null,
            'issuerName' => $issuedDocument->issuer?->name,
            'fileAvailable' => $fileAvailable,
            'previewUrl' => route('applicant.issued-documents.preview', [
                'issuedDocument' => $issuedDocument->getKey(),
            ]),
            'printUrl' => route('applicant.issued-documents.print', [
                'issuedDocument' => $issuedDocument->getKey(),
            ]),
            'downloadUrl' => route('applicant.issued-documents.download', [
                'issuedDocument' => $issuedDocument->getKey(),
            ]),
        ];
    }

    private function resolveDocumentDisk(?string $filePath, bool $checkRemote = false): ?FilesystemAdapter
    {
        if (! is_string($filePath) || trim($filePath) === '') {
            return null;
        }

        $diskNames = array_values(array_unique([
            FileStorage::privateDiskName(),
            FileStorage::publicDiskName(),
            'local',
            'public',
        ]));

        foreach ($diskNames as $diskName) {
            try {
                /** @var FilesystemAdapter $disk */
                $disk = Storage::disk($diskName);

                if (! $checkRemote && ! ($disk->getAdapter() instanceof LocalFilesystemAdapter)) {
                    continue;
                }

                if ($disk->fileExists($filePath)) {
                    return $disk;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function parseDateValue(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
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
        $careerData['avatar'] = $profile?->photoUrl;
        $hasCompleteProfile = $user->hasCompleteApplicantProfile();
        $hasRequiredDocuments = $user->hasRequiredApplicantDocuments();

        $careerData['profileComplete'] = $hasCompleteProfile;
        $careerData['selesai'] = $hasCompleteProfile
            && ($hasRequiredDocuments || (bool) ($careerData['selesai'] ?? false));
        $careerData['documents'] = $this->documentsFor($user);
        $careerData['documentsComplete'] = $hasRequiredDocuments;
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

    private function deleteStoredPublicFile(string $path): void
    {
        if (! FileStorage::publicDisk()->delete($path)) {
            Log::warning('Foto profil pelamar gagal dihapus dari storage.', ['path' => $path]);
        }
    }
}
