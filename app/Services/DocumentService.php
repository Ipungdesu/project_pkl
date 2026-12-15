<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\DocumentNumberCounter;
use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\User;
use App\Support\CompanyProfile;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class DocumentService
{
    /**
     * @var array<string, string>
     */
    public const TYPE_CODES = [
        'loa' => 'LoA',
        'form_penerimaan' => 'FORM',
        'sertifikat' => 'SERT',
    ];

    /**
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        'loa' => 'Letter of Acceptance (LoA)',
        'form_penerimaan' => 'Form Penerimaan Magang',
        'sertifikat' => 'Sertifikat Magang',
    ];

    /**
     * @var list<string>
     */
    public const MANAGED_TYPES = ['loa', 'form_penerimaan'];

    /**
     * @var list<string>
     */
    public const SNAPSHOT_WHITELIST = [
        'nama_tampil',
        'kampus',
        'jurusan',
        'nim',
        'divisi',
        'mentor',
        'tanggal_mulai',
        'tanggal_selesai',
        'tanggal_surat',
        'penandatangan_nama',
        'penandatangan_jabatan',
        'catatan',
    ];

    /**
     * @var array<int, string>
     */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * @param  array<string, mixed>  $attrs
     */
    public function createDraft(
        InternPlacement $placement,
        string $type,
        array $attrs,
        User $admin,
        ?string $ipAddress = null,
    ): IssuedDocument {
        $this->ensureAdmin($admin);
        $this->ensureValidType($type);
        $this->ensureEligiblePlacement($placement);

        $snapshot = $this->buildSnapshot($placement, $attrs);

        return DB::transaction(function () use ($placement, $type, $snapshot, $admin, $ipAddress): IssuedDocument {
            $document = IssuedDocument::create([
                'placement_id' => $placement->getKey(),
                'type' => $type,
                'status' => 'requested',
                'requested_at' => now(),
                'data_snapshot' => $snapshot,
            ]);

            $this->logActivity($admin, 'document_drafted', $document, $ipAddress, [
                'type' => $type,
                'placement_id' => $placement->getKey(),
            ]);

            return $document;
        });
    }

    /**
     * @param  array<string, mixed>  $attrs
     */
    public function updateDraft(
        IssuedDocument $document,
        array $attrs,
        User $admin,
    ): IssuedDocument {
        $this->ensureAdmin($admin);

        return DB::transaction(function () use ($document, $attrs): IssuedDocument {
            $locked = IssuedDocument::query()->lockForUpdate()->findOrFail($document->getKey());

            if (! $locked->isEditable()) {
                throw ValidationException::withMessages([
                    'document' => 'Dokumen yang sudah diterbitkan atau dicabut tidak dapat diubah.',
                ]);
            }

            $locked->loadMissing([
                'placement.application.jobOpening',
                'placement.application.applicant.profile',
                'placement.application.applicant.internDetail',
            ]);

            $existing = is_array($locked->data_snapshot) ? $locked->data_snapshot : [];
            $merged = $this->mergeSnapshot($existing, $attrs);

            $locked->forceFill([
                'data_snapshot' => $merged,
            ])->save();

            return $locked->refresh();
        });
    }

    public function issue(
        IssuedDocument $document,
        User $admin,
        ?CarbonInterface $releaseAt = null,
        ?string $ipAddress = null,
    ): IssuedDocument {
        $this->ensureAdmin($admin);

        if (! CompanyProfile::isComplete()) {
            $missing = implode(', ', CompanyProfile::missingFields());

            throw ValidationException::withMessages([
                'company' => "Profil perusahaan untuk kop surat belum lengkap ({$missing}). Lengkapi konfigurasi COMPANY_* terlebih dahulu.",
            ]);
        }

        $this->validateReleaseAt($releaseAt);

        return DB::transaction(function () use ($document, $admin, $releaseAt, $ipAddress): IssuedDocument {
            $locked = IssuedDocument::query()->lockForUpdate()->findOrFail($document->getKey());

            if ($locked->status === 'revoked' || $locked->revoked_at !== null) {
                throw ValidationException::withMessages([
                    'document' => 'Dokumen yang sudah dicabut tidak dapat diterbitkan ulang. Buat draft baru jika diperlukan.',
                ]);
            }

            if ($locked->status === 'issued') {
                throw ValidationException::withMessages([
                    'document' => 'Dokumen ini sudah diterbitkan sebelumnya.',
                ]);
            }

            $locked->loadMissing([
                'placement.application.jobOpening',
                'placement.application.applicant.profile',
                'placement.application.applicant.internDetail',
            ]);

            if ($locked->placement === null) {
                throw ValidationException::withMessages([
                    'placement_id' => 'Data penempatan magang tidak ditemukan.',
                ]);
            }

            $this->ensureEligiblePlacement($locked->placement);
            $this->ensureValidType($locked->type);

            $issuedAt = now();
            $docNumber = $this->nextDocumentNumber($locked->type, $issuedAt);

            $locked->forceFill([
                'doc_number' => $docNumber,
                'status' => 'issued',
                'issued_by' => $admin->getKey(),
                'issued_at' => $issuedAt,
                'release_at' => $releaseAt,
            ])->save();

            $this->logActivity($admin, 'document_issued', $locked, $ipAddress, [
                'type' => $locked->type,
                'doc_number' => $docNumber,
                'scheduled' => $releaseAt !== null && $releaseAt->isFuture(),
            ]);

            return $locked->refresh();
        });
    }

    public function reschedule(
        IssuedDocument $document,
        ?CarbonInterface $releaseAt,
        User $admin,
        ?string $ipAddress = null,
    ): IssuedDocument {
        $this->ensureAdmin($admin);
        $this->validateReleaseAt($releaseAt);

        return DB::transaction(function () use ($document, $releaseAt, $admin, $ipAddress): IssuedDocument {
            $locked = IssuedDocument::query()->lockForUpdate()->findOrFail($document->getKey());

            if ($locked->status !== 'issued' || $locked->revoked_at !== null) {
                throw ValidationException::withMessages([
                    'document' => 'Hanya dokumen berstatus terbit yang dapat diubah jadwal rilisnya.',
                ]);
            }

            $locked->forceFill([
                'release_at' => $releaseAt,
            ])->save();

            $this->logActivity($admin, 'document_rescheduled', $locked, $ipAddress, [
                'type' => $locked->type,
                'doc_number' => $locked->doc_number,
                'release_at' => $releaseAt?->toIso8601String(),
            ]);

            return $locked->refresh();
        });
    }

    public function revoke(
        IssuedDocument $document,
        User $admin,
        string $reason,
        ?string $ipAddress = null,
    ): IssuedDocument {
        $this->ensureAdmin($admin);

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'revocation_reason' => 'Alasan pencabutan dokumen wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($document, $admin, $cleanReason, $ipAddress): IssuedDocument {
            $locked = IssuedDocument::query()->lockForUpdate()->findOrFail($document->getKey());

            if ($locked->status === 'revoked' || $locked->revoked_at !== null) {
                throw ValidationException::withMessages([
                    'document' => 'Dokumen ini sudah dicabut sebelumnya.',
                ]);
            }

            $locked->forceFill([
                'status' => 'revoked',
                'revoked_at' => now(),
                'revoked_by' => $admin->getKey(),
                'revocation_reason' => $cleanReason,
            ])->save();

            $this->logActivity($admin, 'document_revoked', $locked, $ipAddress, [
                'type' => $locked->type,
                'doc_number' => $locked->doc_number,
            ]);

            return $locked->refresh();
        });
    }

    public function recordViewed(IssuedDocument $document, User $viewer, ?string $ipAddress = null): void
    {
        $this->logActivity($viewer, 'document_viewed', $document, $ipAddress, [
            'type' => $document->type,
            'doc_number' => $document->doc_number,
            'viewer_role' => $viewer->role,
        ]);
    }

    public function templateViewFor(string $type): string
    {
        return match ($type) {
            'loa' => 'documents.letters.loa',
            default => throw new InvalidArgumentException("Template cetak untuk tipe dokumen [{$type}] belum tersedia."),
        };
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @return array<string, ?string>
     */
    private function buildSnapshot(InternPlacement $placement, array $attrs): array
    {
        $placement->loadMissing([
            'application.applicant.profile',
            'application.applicant.internDetail',
        ]);

        $applicant = $placement->application?->applicant;
        $profile = $applicant?->profile;
        $internDetail = $applicant?->internDetail;

        $defaults = [
            'nama_tampil' => $profile?->full_name ?: ($applicant?->name ?? ''),
            'kampus' => $internDetail?->university ?? '',
            'jurusan' => $internDetail?->major ?? '',
            'nim' => $internDetail?->student_id_number ?? '',
            'divisi' => $placement->division ?? '',
            'mentor' => $placement->mentor_name ?? '',
            'tanggal_mulai' => $placement->start_date?->toDateString(),
            'tanggal_selesai' => $placement->end_date?->toDateString(),
            'tanggal_surat' => now()->toDateString(),
            'penandatangan_nama' => CompanyProfile::get('signatory_name'),
            'penandatangan_jabatan' => CompanyProfile::get('signatory_title'),
            'catatan' => null,
        ];

        return $this->mergeSnapshot($defaults, $attrs);
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $attrs
     * @return array<string, ?string>
     */
    private function mergeSnapshot(array $base, array $attrs): array
    {
        /** @var array<string, ?string> $snapshot */
        $snapshot = [];

        foreach (self::SNAPSHOT_WHITELIST as $key) {
            $value = array_key_exists($key, $attrs) ? $attrs[$key] : ($base[$key] ?? null);
            if ($value === null) {
                $snapshot[$key] = null;

                continue;
            }

            $trimmed = trim((string) $value);
            $snapshot[$key] = $trimmed === '' ? null : $trimmed;
        }

        return $snapshot;
    }

    private function nextDocumentNumber(string $type, CarbonInterface $issuedAt): string
    {
        $year = (int) $issuedAt->year;
        $month = (int) $issuedAt->month;

        DB::table('document_number_counters')->insertOrIgnore([
            'type' => $type,
            'year' => $year,
            'last_number' => 0,
            'created_at' => $issuedAt,
            'updated_at' => $issuedAt,
        ]);

        $counter = DocumentNumberCounter::query()
            ->where('type', $type)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();

        $nextSequence = $counter->last_number + 1;
        $counter->forceFill(['last_number' => $nextSequence])->save();

        $typeCode = self::TYPE_CODES[$type];
        $romanMonth = self::ROMAN_MONTHS[$month];

        return sprintf('%03d/%s/EWF-SBY/%s/%d', $nextSequence, $typeCode, $romanMonth, $year);
    }

    private function ensureAdmin(User $user): void
    {
        if (! $user->isAdmin()) {
            throw new AuthorizationException('Hanya admin yang berwenang mengelola dokumen.');
        }
    }

    private function ensureValidType(string $type): void
    {
        if (! array_key_exists($type, self::TYPE_CODES)) {
            throw ValidationException::withMessages([
                'type' => 'Tipe dokumen tidak valid.',
            ]);
        }
    }

    private function ensureEligiblePlacement(InternPlacement $placement): void
    {
        $placement->loadMissing(['application.jobOpening']);
        $application = $placement->application;

        if (
            $application === null
            || $application->status !== 'accepted'
            || $application->jobOpening?->type !== 'magang'
        ) {
            throw ValidationException::withMessages([
                'placement_id' => 'Dokumen hanya dapat dibuat untuk penempatan dari lamaran magang yang berstatus diterima.',
            ]);
        }
    }

    private function validateReleaseAt(?CarbonInterface $releaseAt): void
    {
        if ($releaseAt !== null && $releaseAt->greaterThan(now()->addYear())) {
            throw ValidationException::withMessages([
                'release_at' => 'Jadwal rilis tidak boleh lebih dari 1 tahun ke depan.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function logActivity(
        User $actor,
        string $action,
        IssuedDocument $document,
        ?string $ipAddress,
        array $metadata = [],
    ): void {
        ActivityLog::create([
            'user_id' => $actor->getKey(),
            'category' => 'document',
            'action' => $action,
            'entity_type' => 'issued_documents',
            'entity_id' => $document->getKey(),
            'ip_address' => $ipAddress,
            'metadata' => $metadata,
        ]);
    }
}
