<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ApplicationDocumentDownloadSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createInMemorySchema();
    }

    public function test_admin_can_download_local_document_when_remote_private_disk_fails(): void
    {
        Storage::fake('local');
        Config::set('filesystems.app_private_disk', 'broken_private');
        Storage::extend('broken_s3', function () {
            throw new RuntimeException('NoSuchBucket');
        });
        Config::set('filesystems.disks.broken_private', ['driver' => 'broken_s3']);

        $admin = $this->createUser('admin');
        $owner = $this->createUser('magang');
        $document = $this->createDocumentFor($owner, 'ktp', 'ktp-pelamar.pdf', '%PDF-1.4 ktp-bytes');

        $response = $this->actingAs($admin)
            ->get(route('application-documents.download', $document));

        $response->assertDownload('ktp-pelamar.pdf');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->assertTrue(
            ActivityLog::query()
                ->where('user_id', $admin->getKey())
                ->where('action', 'application_document_downloaded')
                ->where('entity_type', 'application_documents')
                ->where('entity_id', $document->getKey())
                ->exists()
        );
    }

    public function test_operator_and_owner_can_download_document(): void
    {
        Storage::fake('local');
        Config::set('filesystems.app_private_disk', 'local');

        $operator = $this->createUser('operator');
        $owner = $this->createUser('karyawan');
        $document = $this->createDocumentFor($owner, 'cv', 'cv-pelamar.pdf', '%PDF-1.4 cv-bytes');

        $this->actingAs($operator)
            ->get(route('application-documents.download', $document))
            ->assertDownload('cv-pelamar.pdf');

        $this->actingAs($owner)
            ->get(route('application-documents.download', $document))
            ->assertDownload('cv-pelamar.pdf');
    }

    public function test_unauthorized_users_and_guests_cannot_download_applicant_documents(): void
    {
        Storage::fake('local');
        Config::set('filesystems.app_private_disk', 'local');

        $owner = $this->createUser('magang');
        $otherMagang = $this->createUser('magang');
        $otherKaryawan = $this->createUser('karyawan');
        $noRoleUser = $this->createUser(null);
        $suspendedAdmin = $this->createUser('admin', 'suspended');
        $suspendedOwner = $this->createUser('magang', 'suspended');

        $document = $this->createDocumentFor($owner, 'ktp', 'ktp-rahasia.pdf', '%PDF-1.4 ktp-secret');
        $suspendedOwnerDocument = $this->createDocumentFor($suspendedOwner, 'ktp', 'ktp-suspended.pdf', '%PDF-1.4 ktp-suspended');

        $this->get(route('application-documents.download', $document))
            ->assertRedirect(route('login'));

        $this->actingAs($otherMagang)
            ->get(route('application-documents.download', $document))
            ->assertForbidden();

        $this->actingAs($otherKaryawan)
            ->get(route('application-documents.download', $document))
            ->assertForbidden();

        $this->actingAs($noRoleUser)
            ->get(route('application-documents.download', $document))
            ->assertForbidden();

        $this->actingAs($suspendedAdmin)
            ->get(route('application-documents.download', $document))
            ->assertForbidden();

        $this->actingAs($suspendedOwner)
            ->get(route('application-documents.download', $suspendedOwnerDocument))
            ->assertForbidden();
    }

    public function test_missing_physical_document_returns_not_found_instead_of_server_error(): void
    {
        Storage::fake('local');
        Config::set('filesystems.app_private_disk', 'local');

        $admin = $this->createUser('admin');
        $owner = $this->createUser('magang');
        $document = $this->createDocumentFor($owner, 'ktp', 'ktp-missing.pdf', null);

        $this->actingAs($admin)
            ->get(route('application-documents.download', $document))
            ->assertNotFound();
    }

    private function createUser(?string $role, string $status = 'active'): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->forceFill([
            'role' => $role,
            'status' => $status,
        ])->save();

        return $user->fresh();
    }

    private function createDocumentFor(
        User $owner,
        string $docType,
        string $originalName,
        ?string $contents,
    ): ApplicationDocument {
        $job = JobOpening::create([
            'title' => 'Lowongan Test',
            'type' => $owner->isMagang() ? 'magang' : 'kerja',
            'description' => 'Deskripsi lowongan',
            'is_active' => true,
        ]);

        $application = Application::create([
            'applicant_id' => $owner->getKey(),
            'job_opening_id' => $job->getKey(),
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $path = 'applications/'.$application->getKey().'/'.$originalName;

        if ($contents !== null) {
            Storage::disk('local')->put($path, $contents);
        }

        return $application->documents()->create([
            'doc_type' => $docType,
            'file_path' => $path,
            'original_name' => $originalName,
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

        Schema::create('application_documents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->string('doc_type');
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('category');
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }
}
