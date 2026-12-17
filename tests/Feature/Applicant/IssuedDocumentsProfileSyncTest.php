<?php

namespace Tests\Feature\Applicant;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\InternDetail;
use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\JobOpening;
use App\Models\Profile;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IssuedDocumentsProfileSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createInMemorySchema();
        $this->fillCompleteCompanyProfile();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_loa_lifecycle_syncs_with_intern_profile_and_official_print_view(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0));

        $admin = $this->createUser('admin');
        $intern = $this->createUser('magang');
        $otherIntern = $this->createUser('magang');

        Profile::create([
            'user_id' => $intern->getKey(),
            'full_name' => 'Rina Kartika',
        ]);
        InternDetail::create([
            'user_id' => $intern->getKey(),
            'university' => 'Universitas Airlangga',
            'major' => 'Sistem Informasi',
            'student_id_number' => '18220001',
            'semester' => 6,
        ]);

        $placement = $this->createPlacementForUser($intern, 'magang', 'accepted', 'active');
        $this->createPlacementForUser($otherIntern, 'magang', 'accepted', 'active');

        // 1. Before any document is created
        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('status.loa', 'none')
            ->assertJsonCount(0, 'loa');

        // 2. Admin creates draft LoA with custom snapshot data
        $this->actingAs($admin)
            ->post(route('admin.documents.store'), [
                'placement_id' => $placement->getKey(),
                'type' => 'loa',
                'divisi' => 'Riset & Analisis',
                'mentor' => 'Budi Santoso',
                'tanggal_mulai' => '2027-01-05',
                'tanggal_selesai' => '2027-04-05',
            ])
            ->assertRedirect();

        $loa = IssuedDocument::query()->where('type', 'loa')->latest('id')->firstOrFail();

        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('status.loa', 'pending')
            ->assertJsonCount(0, 'loa');

        $this->actingAs($intern)
            ->get(route('applicant.issued-documents.print', $loa))
            ->assertForbidden();

        // 3. Admin issues LoA with future release_at -> still pending & hidden from intern
        $this->actingAs($admin)
            ->post(route('admin.documents.issue', $loa), [
                'release_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('admin.documents.index'));

        $loa->refresh();

        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('status.loa', 'pending')
            ->assertJsonCount(0, 'loa')
            ->assertDontSee($loa->doc_number);

        $this->actingAs($intern)
            ->get(route('applicant.issued-documents.print', $loa))
            ->assertForbidden();

        // 4. After release_at passes -> synced immediately on intern profile
        Carbon::setTestNow(now()->addDays(3));

        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('status.loa', 'issued')
            ->assertJsonCount(1, 'loa')
            ->assertJsonPath('loa.0.docNumber', $loa->doc_number)
            ->assertJsonPath('loa.0.recipientName', 'Rina Kartika')
            ->assertJsonPath('loa.0.division', 'Riset & Analisis')
            ->assertJsonPath('loa.0.mentorName', 'Budi Santoso')
            ->assertJsonPath('loa.0.printUrl', route('applicant.issued-documents.print', $loa));

        // Intern can open the official LoA print/PDF page
        $this->actingAs($intern)
            ->get(route('applicant.issued-documents.print', $loa).'?autoprint=1')
            ->assertOk()
            ->assertSee($loa->doc_number)
            ->assertSee('Rina Kartika')
            ->assertSee('Riset &amp; Analisis', false)
            ->assertSee('window.print()', false);

        $this->assertTrue(
            ActivityLog::query()
                ->where('user_id', $intern->getKey())
                ->where('action', 'document_viewed')
                ->where('entity_id', $loa->getKey())
                ->exists()
        );

        // Other intern is forbidden
        $this->actingAs($otherIntern)
            ->get(route('applicant.issued-documents.print', $loa))
            ->assertForbidden();

        // 5. Admin revokes LoA -> immediately removed from intern profile
        $this->actingAs($admin)
            ->post(route('admin.documents.revoke', $loa), [
                'revocation_reason' => 'Perubahan jadwal magang.',
            ])
            ->assertRedirect(route('admin.documents.index'));

        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('status.loa', 'none')
            ->assertJsonCount(0, 'loa');

        $this->actingAs($intern)
            ->get(route('applicant.issued-documents.print', $loa))
            ->assertForbidden();
    }

    public function test_admin_certificate_issuance_syncs_with_intern_profile_even_for_active_placement(): void
    {
        $admin = $this->createUser('admin');
        $intern = $this->createUser('magang');

        Profile::create([
            'user_id' => $intern->getKey(),
            'full_name' => 'Dimas Pratama',
        ]);

        $placement = $this->createPlacementForUser($intern, 'magang', 'accepted', 'active');

        // Admin creates draft certificate (not issued yet)
        $this->actingAs($admin)
            ->post(route('admin.sertifikat.store'), [
                'placement_id' => $placement->getKey(),
                'issue_now' => false,
            ])
            ->assertRedirect(route('admin.sertifikat.index'));

        $certificate = IssuedDocument::query()->where('type', 'sertifikat')->latest('id')->firstOrFail();

        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('status.sertifikat', 'pending')
            ->assertJsonCount(0, 'sertifikat');

        // Admin issues certificate while placement is still active
        $this->actingAs($admin)
            ->post(route('admin.sertifikat.issue', $certificate))
            ->assertRedirect();

        $certificate->refresh();

        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('status.sertifikat', 'issued')
            ->assertJsonCount(1, 'sertifikat')
            ->assertJsonPath('sertifikat.0.docNumber', $certificate->doc_number)
            ->assertJsonPath('sertifikat.0.recipientName', 'Dimas Pratama')
            ->assertJsonPath('sertifikat.0.printUrl', route('applicant.issued-documents.print', $certificate));

        $this->actingAs($intern)
            ->get(route('applicant.issued-documents.print', $certificate).'?autoprint=1')
            ->assertOk()
            ->assertSee('Dimas Pratama')
            ->assertSee($certificate->doc_number)
            ->assertSee('Kembali ke Profil')
            ->assertSee('window.print()', false);
    }

    public function test_intern_can_download_uploaded_issued_document_file_with_sanitized_filename(): void
    {
        Storage::fake(FileStorage::privateDiskName());

        $intern = $this->createUser('magang');
        $placement = $this->createPlacementForUser($intern, 'magang', 'accepted', 'active');

        $filePath = 'issued-documents/loa-sample.pdf';
        FileStorage::privateDisk()->put($filePath, '%PDF-1.4 sample content');

        $loa = IssuedDocument::create([
            'placement_id' => $placement->getKey(),
            'type' => 'loa',
            'doc_number' => '001/LoA/EWF-SBY/XII/2026',
            'status' => 'issued',
            'file_path' => $filePath,
            'issued_at' => now(),
        ]);

        $this->actingAs($intern)
            ->getJson(route('applicant.issued-documents.index'))
            ->assertOk()
            ->assertJsonPath('loa.0.fileAvailable', true);

        $this->actingAs($intern)
            ->get(route('applicant.issued-documents.download', $loa))
            ->assertOk()
            ->assertDownload('LoA-001-LoA-EWF-SBY-XII-2026.pdf');
    }

    private function fillCompleteCompanyProfile(): void
    {
        Config::set('company', [
            'name' => 'PT Equityworld Futures',
            'branch' => 'Cabang Surabaya',
            'address' => 'Jl. Contoh No. 1, Surabaya',
            'phone' => '031-0000000',
            'email' => 'hrd@example.test',
            'letter_city' => 'Surabaya',
            'signatory_name' => 'Nama Penandatangan',
            'signatory_title' => 'Kepala Cabang',
        ]);
    }

    private function createUser(?string $role): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user->forceFill([
            'role' => $role,
            'status' => 'active',
        ])->save();

        return $user;
    }

    private function createPlacementForUser(
        User $user,
        string $jobType,
        string $appStatus,
        string $placementStatus = 'active',
    ): InternPlacement {
        $job = JobOpening::create([
            'title' => 'Magang Operasional',
            'type' => $jobType,
            'description' => 'Deskripsi lowongan',
            'is_active' => true,
            'position_count' => 1,
        ]);

        $application = Application::create([
            'applicant_id' => $user->getKey(),
            'job_opening_id' => $job->getKey(),
            'status' => $appStatus,
        ]);

        return InternPlacement::create([
            'application_id' => $application->getKey(),
            'division' => 'Divisi Operasional',
            'mentor_name' => 'Mentor Uji',
            'start_date' => '2026-12-20',
            'end_date' => '2027-03-20',
            'status' => $placementStatus,
        ]);
    }

    private function createInMemorySchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->nullable();
            $table->string('status')->default('active');
            $table->unsignedSmallInteger('failed_login_count')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('full_name');
            $table->text('nik_encrypted')->nullable();
            $table->string('nik_hash', 64)->nullable();
            $table->text('phone_encrypted')->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();
            $table->string('last_education')->nullable();
            $table->string('photo_path')->nullable();
            $table->longText('career_data')->nullable();
            $table->timestamps();
        });

        Schema::create('intern_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('university');
            $table->string('major');
            $table->string('student_id_number')->nullable();
            $table->unsignedTinyInteger('semester')->nullable();
            $table->timestamps();
        });

        Schema::create('job_openings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('title');
            $table->string('type');
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->date('deadline')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('position_count')->default(1);
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('applicant_id');
            $table->unsignedBigInteger('job_opening_id');
            $table->string('status')->default('draft');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('intern_placements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('application_id')->unique();
            $table->string('division')->nullable();
            $table->string('mentor_name')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('document_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->longText('html_template')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('issued_documents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('placement_id');
            $table->unsignedBigInteger('template_id')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->string('type');
            $table->string('doc_number')->nullable()->unique();
            $table->string('status')->default('requested');
            $table->string('file_path')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('release_at')->nullable();
            $table->json('data_snapshot')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedBigInteger('revoked_by')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('document_number_counters', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['type', 'year']);
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('category');
            $table->string('action', 100);
            $table->string('entity_type', 100)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }
}
