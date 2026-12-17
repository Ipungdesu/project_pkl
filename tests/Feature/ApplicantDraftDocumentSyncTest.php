<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\JobOpening;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicantDraftDocumentSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createInMemorySchema();
        Storage::fake('local');
        Config::set('filesystems.app_private_disk', 'local');
    }

    public function test_magang_draft_automatically_detects_uploaded_profile_documents_in_history_and_detail(): void
    {
        $intern = $this->createMagangUser();
        $profile = Profile::create([
            'user_id' => $intern->getKey(),
            'full_name' => $intern->name,
        ]);

        $docs = [];
        foreach (['cv' => 'cv-terbaru.pdf', 'proposal_magang' => 'proposal-magang.pdf', 'ktp' => 'ktp-asli.pdf'] as $type => $filename) {
            $path = 'candidate-documents/'.$intern->getKey().'/'.$filename;
            Storage::disk('local')->put($path, '%PDF-1.4 '.$type);
            $docs[$type] = ['file_path' => $path, 'original_name' => $filename];
        }
        $profile->storeCareerProfileData(['docs' => $docs]);

        $application = $this->createDraftMagangApplication($intern);

        $this->actingAs($intern)
            ->get(route('lamaran.riwayat'))
            ->assertOk()
            ->assertSee('Dokumen telah diperbarui · Siap dikirim')
            ->assertSee('Tinjau & Kirim')
            ->assertSee('Draft dibuat');

        $this->actingAs($intern)
            ->get(route('applicant.applications.show', $application))
            ->assertOk()
            ->assertSee('Tersedia di Profil')
            ->assertSee('ktp-asli.pdf')
            ->assertSee('cv-terbaru.pdf')
            ->assertSee('proposal-magang.pdf')
            ->assertSee('Seluruh dokumen wajib telah diperbarui dan siap dikirim.')
            ->assertDontSee('Wajib diunggah')
            ->assertDontSee('Lengkapi dokumen wajib dari menu Profil sebelum mengirim lamaran.');
    }

    public function test_magang_draft_shows_missing_document_indicator_when_profile_documents_are_incomplete(): void
    {
        $intern = $this->createMagangUser();
        $profile = Profile::create([
            'user_id' => $intern->getKey(),
            'full_name' => $intern->name,
        ]);

        $cvPath = 'candidate-documents/'.$intern->getKey().'/cv-only.pdf';
        Storage::disk('local')->put($cvPath, '%PDF-1.4 cv');
        $profile->storeCareerProfileData([
            'docs' => [
                'cv' => ['file_path' => $cvPath, 'original_name' => 'cv-only.pdf'],
            ],
        ]);

        $application = $this->createDraftMagangApplication($intern);

        $this->actingAs($intern)
            ->get(route('lamaran.riwayat'))
            ->assertOk()
            ->assertSee('Dokumen wajib 1/3')
            ->assertSee('Lengkapi Lamaran');

        $this->actingAs($intern)
            ->get(route('applicant.applications.show', $application))
            ->assertOk()
            ->assertSee('Tersedia di Profil')
            ->assertSee('cv-only.pdf')
            ->assertSee('Wajib diunggah')
            ->assertSee('Lengkapi dokumen wajib dari menu Profil sebelum mengirim lamaran.');
    }

    private function createMagangUser(): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->forceFill([
            'role' => 'magang',
            'status' => 'active',
        ])->save();

        return $user->fresh();
    }

    private function createDraftMagangApplication(User $intern): Application
    {
        $job = JobOpening::create([
            'title' => 'Magang Riset Pasar',
            'type' => 'magang',
            'description' => 'Deskripsi magang',
            'is_active' => true,
        ]);

        return Application::create([
            'applicant_id' => $intern->getKey(),
            'job_opening_id' => $job->getKey(),
            'status' => 'draft',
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

        Schema::create('application_status_history', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }
}
