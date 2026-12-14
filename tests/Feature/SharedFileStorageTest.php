<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CarouselSlide;
use App\Models\DocumentTemplate;
use App\Models\GalleryItem;
use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\JobOpening;
use App\Models\Profile;
use App\Models\User;
use App\Support\KarirJobPresenter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SharedFileStorageTest extends TestCase
{
    private const FAKE_PUBLIC_URL = 'https://demo-project.supabase.co/storage/v1/object/public/ewf-public';

    protected function setUp(): void
    {
        parent::setUp();

        $this->createInMemorySchema();

        Config::set('filesystems.app_public_disk', 'app_public');
        Config::set('filesystems.app_private_disk', 'app_private');

        Storage::fake('public', ['url' => 'http://localhost:8000/storage']);
        Storage::fake('local');
        Storage::fake('app_public', ['url' => self::FAKE_PUBLIC_URL]);
        Storage::fake('app_private');
    }

    public function test_public_uploads_store_on_configured_public_disk_and_cleanup_on_replace_or_delete(): void
    {
        $admin = $this->createUserWithRole('admin');

        $firstImage = UploadedFile::fake()->image('lowongan-1.jpg', 800, 600);

        $this->actingAs($admin)
            ->post(route('admin.jobs.store'), [
                'title' => 'Staff Riset Pasar',
                'type' => 'kerja',
                'description' => 'Deskripsi lowongan.',
                'requirements' => 'Persyaratan lowongan.',
                'deadline' => now()->addDays(14)->toDateString(),
                'position_count' => 2,
                'is_active' => '1',
                'image' => $firstImage,
            ])
            ->assertRedirect(route('admin.jobs.index'));

        $jobOpening = JobOpening::query()->latest('id')->firstOrFail();
        $firstPath = (string) $jobOpening->image_path;

        Storage::disk('app_public')->assertExists($firstPath);
        Storage::disk('public')->assertMissing($firstPath);
        $this->assertSame(self::FAKE_PUBLIC_URL.'/'.$firstPath, $jobOpening->image_url);
        $this->assertSame($jobOpening->image_url, KarirJobPresenter::present($jobOpening)['imageUrl']);

        $secondImage = UploadedFile::fake()->image('lowongan-2.png', 800, 600);

        $this->actingAs($admin)
            ->put(route('admin.jobs.update', $jobOpening), [
                'title' => 'Staff Riset Pasar Senior',
                'type' => 'kerja',
                'description' => 'Deskripsi diperbarui.',
                'requirements' => 'Persyaratan diperbarui.',
                'deadline' => now()->addDays(20)->toDateString(),
                'position_count' => 3,
                'is_active' => '1',
                'image' => $secondImage,
            ])
            ->assertRedirect(route('admin.jobs.index'));

        $jobOpening->refresh();
        $secondPath = (string) $jobOpening->image_path;

        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('app_public')->assertMissing($firstPath);
        Storage::disk('app_public')->assertExists($secondPath);

        $bgImage = UploadedFile::fake()->image('cert-bg.jpg', 1200, 800);
        $sigImage = UploadedFile::fake()->image('cert-sig.png', 300, 120);

        $this->actingAs($admin)
            ->post(route('admin.sertifikat.templates.store'), [
                'name' => 'Template Uji Shared',
                'city' => 'Surabaya',
                'background_image' => $bgImage,
                'signature_image' => $sigImage,
            ])
            ->assertRedirect(route('admin.sertifikat.index'));

        $template = DocumentTemplate::query()->where('name', 'Template Uji Shared')->firstOrFail();
        $config = $template->config();
        $bgPath = (string) $config['background_path'];
        $sigPath = (string) $config['signature_path'];

        Storage::disk('app_public')->assertExists($bgPath);
        Storage::disk('app_public')->assertExists($sigPath);
        $this->assertSame(self::FAKE_PUBLIC_URL.'/'.$bgPath, $template->background_url);
        $this->assertSame(self::FAKE_PUBLIC_URL.'/'.$sigPath, $template->signature_url);

        $this->actingAs($admin)
            ->delete(route('admin.sertifikat.templates.destroy', $template))
            ->assertRedirect();

        Storage::disk('app_public')->assertMissing($bgPath);
        Storage::disk('app_public')->assertMissing($sigPath);
    }

    public function test_public_model_accessors_return_url_or_null_when_empty(): void
    {
        $job = new JobOpening(['image_path' => 'job-openings/a.jpg']);
        $emptyJob = new JobOpening(['image_path' => null]);

        $slide = new CarouselSlide(['image_path' => 'images/carousel/slide-1.jpg']);
        $emptySlide = new CarouselSlide(['image_path' => '']);

        $gallery = new GalleryItem(['image_path' => 'images/gallery/foto-1.jpg']);
        $emptyGallery = new GalleryItem(['image_path' => null]);

        $profile = new Profile(['photo_path' => 'profiles/avatar.png']);
        $emptyProfile = new Profile(['photo_path' => null]);

        $template = new DocumentTemplate([
            'html_template' => json_encode([
                'background_path' => 'certificate-templates/bg.jpg',
                'signature_path' => '',
            ], JSON_THROW_ON_ERROR),
        ]);

        $this->assertSame(self::FAKE_PUBLIC_URL.'/job-openings/a.jpg', $job->image_url);
        $this->assertNull($emptyJob->image_url);

        $this->assertSame(self::FAKE_PUBLIC_URL.'/images/carousel/slide-1.jpg', $slide->image_url);
        $this->assertNull($emptySlide->image_url);

        $this->assertSame(self::FAKE_PUBLIC_URL.'/images/gallery/foto-1.jpg', $gallery->image_url);
        $this->assertNull($emptyGallery->image_url);

        $this->assertSame(self::FAKE_PUBLIC_URL.'/profiles/avatar.png', $profile->photo_url);
        $this->assertNull($emptyProfile->photo_url);

        $this->assertSame(self::FAKE_PUBLIC_URL.'/certificate-templates/bg.jpg', $template->background_url);
        $this->assertNull($template->signature_url);
    }

    public function test_private_documents_attach_from_private_disk_and_enforce_policy_on_download(): void
    {
        $owner = $this->createUserWithRole('karyawan');
        $otherApplicant = $this->createUserWithRole('karyawan');
        $admin = $this->createUserWithRole('admin');

        $profile = Profile::create([
            'user_id' => $owner->getKey(),
            'full_name' => $owner->name,
        ]);

        // Verify the current profile document upload route (`applicant.profile.documents.store`)
        // accepts `doc_type` and `file` and cleans up the previous file on replacement.
        $firstCv = UploadedFile::fake()->create('cv-lama.pdf', 120, 'application/pdf');
        $this->actingAs($owner)
            ->postJson(route('applicant.profile.documents.store'), [
                'doc_type' => 'cv',
                'file' => $firstCv,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'uploaded');

        $profile->refresh();
        $firstProfileCvPath = (string) ($profile->careerProfileData()['docs']['cv']['file_path'] ?? '');
        $this->assertNotSame('', $firstProfileCvPath);

        $secondCv = UploadedFile::fake()->create('cv-baru.pdf', 140, 'application/pdf');
        $this->actingAs($owner)
            ->postJson(route('applicant.profile.documents.store'), [
                'doc_type' => 'cv',
                'file' => $secondCv,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'uploaded');

        $profile->refresh();
        $secondProfileCvPath = (string) ($profile->careerProfileData()['docs']['cv']['file_path'] ?? '');
        $this->assertNotSame($firstProfileCvPath, $secondProfileCvPath);

        // Place required profile documents on the configured private disk (`app_private`)
        // to verify ApplicationController::submit() and download() use FileStorage::privateDisk().
        $privateCvPath = 'candidate-documents/'.$owner->getKey().'/cv-private.pdf';
        $privateKtpPath = 'candidate-documents/'.$owner->getKey().'/ktp-private.pdf';
        Storage::disk('app_private')->put($privateCvPath, 'private-cv-bytes');
        Storage::disk('app_private')->put($privateKtpPath, 'private-ktp-bytes');

        $careerData = $profile->careerProfileData();
        $careerData['docs'] = [
            'cv' => ['file_path' => $privateCvPath, 'original_name' => 'cv-baru.pdf'],
            'ktp' => ['file_path' => $privateKtpPath, 'original_name' => 'ktp.pdf'],
        ];
        $profile->storeCareerProfileData($careerData);

        $job = JobOpening::create([
            'created_by' => $admin->getKey(),
            'title' => 'Staff Administrasi',
            'type' => 'kerja',
            'description' => 'Deskripsi',
            'is_active' => true,
            'position_count' => 1,
        ]);

        $application = Application::create([
            'applicant_id' => $owner->getKey(),
            'job_opening_id' => $job->getKey(),
            'status' => 'draft',
        ]);

        $this->actingAs($owner)
            ->post(route('applicant.applications.submit', $application))
            ->assertRedirect(route('applicant.applications.show', $application))
            ->assertSessionHas('status', 'Lamaran berhasil dikirim.');

        $document = ApplicationDocument::query()
            ->where('application_id', $application->getKey())
            ->where('doc_type', 'cv')
            ->firstOrFail();

        Storage::disk('app_private')->assertExists($document->file_path);
        Storage::disk('local')->assertMissing($document->file_path);
        Storage::disk('app_public')->assertMissing($document->file_path);
        $this->assertNull($document->getAttribute('file_url'));

        $this->actingAs($owner)
            ->get(route('application-documents.download', $document))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('application-documents.download', $document))
            ->assertOk();

        $this->actingAs($otherApplicant)
            ->get(route('application-documents.download', $document))
            ->assertForbidden();
    }

    public function test_sync_command_supports_dry_run_is_idempotent_reports_missing_and_hides_secrets(): void
    {
        $fakeSecretKey = 'SUPER_SECRET_S3_KEY_DO_NOT_LEAK_12345';
        $fakeAccessKey = 'ACCESS_KEY_DO_NOT_LEAK_67890';
        Config::set('filesystems.disks.app_public.key', $fakeAccessKey);
        Config::set('filesystems.disks.app_public.secret', $fakeSecretKey);
        Config::set('filesystems.disks.app_private.key', $fakeAccessKey);
        Config::set('filesystems.disks.app_private.secret', $fakeSecretKey);

        $admin = $this->createUserWithRole('admin');
        $intern = $this->createUserWithRole('magang');

        $existingPublicPath = 'job-openings/sync-test-existing.jpg';
        $missingPublicPath = 'job-openings/sync-test-missing.jpg';
        $existingTemplateBgPath = 'certificate-templates/sync-bg.jpg';
        $existingPrivatePath = 'applications/sync-test/cv.pdf';
        $missingPrivatePath = 'documents/sync-test-missing-cert.pdf';

        Storage::disk('public')->put($existingPublicPath, 'fake-jpg-binary');
        Storage::disk('public')->put($existingTemplateBgPath, 'fake-bg-binary');
        Storage::disk('local')->put($existingPrivatePath, 'fake-pdf-binary');

        $job1 = JobOpening::create([
            'created_by' => $admin->getKey(),
            'title' => 'Lowongan Sync 1',
            'type' => 'magang',
            'description' => 'Deskripsi',
            'is_active' => true,
            'position_count' => 1,
            'image_path' => $existingPublicPath,
        ]);

        JobOpening::create([
            'created_by' => $admin->getKey(),
            'title' => 'Lowongan Sync 2',
            'type' => 'magang',
            'description' => 'Deskripsi',
            'is_active' => true,
            'position_count' => 1,
            'image_path' => $missingPublicPath,
        ]);

        DocumentTemplate::create([
            'type' => 'sertifikat',
            'name' => 'Template Sync',
            'html_template' => json_encode([
                'mode' => 'image_overlay',
                'background_path' => $existingTemplateBgPath,
                'signature_path' => null,
            ], JSON_THROW_ON_ERROR),
            'is_active' => true,
        ]);

        $application = Application::create([
            'applicant_id' => $intern->getKey(),
            'job_opening_id' => $job1->getKey(),
            'status' => 'accepted',
        ]);

        ApplicationDocument::create([
            'application_id' => $application->getKey(),
            'doc_type' => 'cv',
            'file_path' => $existingPrivatePath,
            'original_name' => 'cv.pdf',
        ]);

        $placement = InternPlacement::create([
            'application_id' => $application->getKey(),
            'division' => 'IT',
            'status' => 'active',
        ]);

        IssuedDocument::create([
            'placement_id' => $placement->getKey(),
            'type' => 'sertifikat',
            'status' => 'issued',
            'file_path' => $missingPrivatePath,
        ]);

        // 1. Dry-run: must not write to shared disks, must report missing, must not leak secrets.
        $exitDry = Artisan::call('storage:sync-to-shared', ['--dry-run' => true]);
        $dryOutput = Artisan::output();

        $this->assertSame(0, $exitDry);
        Storage::disk('app_public')->assertMissing($existingPublicPath);
        Storage::disk('app_public')->assertMissing($existingTemplateBgPath);
        Storage::disk('app_private')->assertMissing($existingPrivatePath);
        $this->assertStringContainsString('DRY-RUN', $dryOutput);
        $this->assertStringContainsString('Disalin=3, Dilewati=0, Hilang=2', $dryOutput);
        $this->assertStringContainsString($missingPublicPath, $dryOutput);
        $this->assertStringContainsString($missingPrivatePath, $dryOutput);
        $this->assertStringNotContainsString($fakeAccessKey, $dryOutput);
        $this->assertStringNotContainsString($fakeSecretKey, $dryOutput);

        // 2. First live run: copies existing local files, preserves local files, reports missing.
        $exitFirst = Artisan::call('storage:sync-to-shared');
        $firstOutput = Artisan::output();

        $this->assertSame(0, $exitFirst);
        Storage::disk('app_public')->assertExists($existingPublicPath);
        Storage::disk('app_public')->assertExists($existingTemplateBgPath);
        Storage::disk('app_private')->assertExists($existingPrivatePath);
        Storage::disk('public')->assertExists($existingPublicPath);
        Storage::disk('local')->assertExists($existingPrivatePath);
        $this->assertSame('fake-jpg-binary', Storage::disk('app_public')->get($existingPublicPath));
        $this->assertSame('fake-bg-binary', Storage::disk('app_public')->get($existingTemplateBgPath));
        $this->assertSame('fake-pdf-binary', Storage::disk('app_private')->get($existingPrivatePath));
        $this->assertStringContainsString('Disalin=3, Dilewati=0, Hilang=2', $firstOutput);
        $this->assertStringContainsString($missingPublicPath, $firstOutput);
        $this->assertStringContainsString($missingPrivatePath, $firstOutput);
        $this->assertStringNotContainsString($fakeAccessKey, $firstOutput);
        $this->assertStringNotContainsString($fakeSecretKey, $firstOutput);

        // 3. Second live run (idempotent): skips previously copied files (Disalin=0, Dilewati=3).
        $exitSecond = Artisan::call('storage:sync-to-shared');
        $secondOutput = Artisan::output();

        $this->assertSame(0, $exitSecond);
        $this->assertStringContainsString('Disalin=0, Dilewati=3, Hilang=2', $secondOutput);
        $this->assertStringNotContainsString($fakeAccessKey, $secondOutput);
        $this->assertStringNotContainsString($fakeSecretKey, $secondOutput);
    }

    private function createUserWithRole(string $role): User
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
            $table->longText('html_template');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('issued_documents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('placement_id');
            $table->unsignedBigInteger('template_id')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->string('type');
            $table->string('doc_number')->nullable();
            $table->string('status')->default('requested');
            $table->string('file_path')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });

        Schema::create('carousel_slides', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image_path');
            $table->string('link_url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('gallery_items', function (Blueprint $table): void {
            $table->id();
            $table->string('caption')->nullable();
            $table->string('image_path');
            $table->date('taken_at')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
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
