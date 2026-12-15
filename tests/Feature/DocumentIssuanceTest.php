<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\DocumentNumberCounter;
use App\Models\InternDetail;
use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\JobOpening;
use App\Models\Profile;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class DocumentIssuanceTest extends TestCase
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

    public function test_role_based_access_control_for_admin_and_intern_document_routes(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $internWithPlacement = $this->createUser('magang');
        $internWithoutPlacement = $this->createUser('magang');
        $karyawan = $this->createUser('karyawan');
        $nullRoleWithPlacement = $this->createUser(null);

        $this->createPlacementForUser($internWithPlacement, 'magang', 'accepted');
        $this->createPlacementForUser($nullRoleWithPlacement, 'magang', 'accepted');

        // Guest redirected to login
        $this->get(route('admin.documents.index'))->assertRedirect(route('login'));
        $this->get(route('magang.documents.index'))->assertRedirect(route('login'));

        // Admin routes: only admin allowed; operator/magang/karyawan get 403
        $this->actingAs($admin)->get(route('admin.documents.index'))->assertOk();
        $this->actingAs($operator)->get(route('admin.documents.index'))->assertForbidden();
        $this->actingAs($internWithPlacement)->get(route('admin.documents.index'))->assertForbidden();
        $this->actingAs($karyawan)->get(route('admin.documents.index'))->assertForbidden();

        // Intern routes: based on InternPlacement ownership (even if role is null); operator & non-placement get 403
        $this->actingAs($internWithPlacement)->get(route('magang.documents.index'))->assertOk();
        $this->actingAs($nullRoleWithPlacement)->get(route('magang.documents.index'))->assertOk();
        $this->actingAs($operator)->get(route('magang.documents.index'))->assertForbidden();
        $this->actingAs($internWithoutPlacement)->get(route('magang.documents.index'))->assertForbidden();
        $this->actingAs($karyawan)->get(route('magang.documents.index'))->assertForbidden();
    }

    public function test_owner_vs_other_intern_and_release_at_schedule_gate_and_revocation(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0));

        $admin = $this->createUser('admin');
        $owner = $this->createUser('magang');
        $otherIntern = $this->createUser('magang');

        $ownerPlacement = $this->createPlacementForUser($owner, 'magang', 'accepted');
        $this->createPlacementForUser($otherIntern, 'magang', 'accepted');

        // Create draft & issue with future release_at (+2 days)
        $this->actingAs($admin)
            ->post(route('admin.documents.store'), [
                'placement_id' => $ownerPlacement->getKey(),
                'type' => 'loa',
                'divisi' => 'Riset Pasar',
                'mentor' => 'Budi Santoso',
            ])
            ->assertRedirect();

        $document = IssuedDocument::query()->latest('id')->firstOrFail();
        $this->assertSame('requested', $document->display_status);

        $releaseAt = now()->addDays(2);
        $this->actingAs($admin)
            ->post(route('admin.documents.issue', $document), [
                'release_at' => $releaseAt->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('admin.documents.index'));

        $document->refresh();
        $this->assertSame('scheduled', $document->display_status);
        $this->assertSame('001/LoA/EWF-SBY/XII/2026', $document->doc_number);

        // Before release_at: hidden from owner & 403 on show
        $this->actingAs($owner)
            ->get(route('magang.documents.index'))
            ->assertOk()
            ->assertDontSee($document->doc_number);
        $this->actingAs($owner)
            ->get(route('magang.documents.show', $document))
            ->assertForbidden();

        // Reschedule to +1 day
        $newReleaseAt = now()->addDay();
        $this->actingAs($admin)
            ->patch(route('admin.documents.schedule', $document), [
                'release_at' => $newReleaseAt->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('admin.documents.index'));

        // After release_at passes: visible to owner, still 403 to other intern
        Carbon::setTestNow(now()->addDays(2));
        $document->refresh();
        $this->assertSame('issued', $document->display_status);

        $this->actingAs($owner)
            ->get(route('magang.documents.index'))
            ->assertOk()
            ->assertSee($document->doc_number);

        $this->actingAs($owner)
            ->get(route('magang.documents.show', $document))
            ->assertOk()
            ->assertSee($document->doc_number);

        $this->actingAs($otherIntern)
            ->get(route('magang.documents.show', $document))
            ->assertForbidden();

        // Revoke document: immediately disappears from owner and returns 403
        $this->actingAs($admin)
            ->post(route('admin.documents.revoke', $document), [
                'revocation_reason' => 'Perubahan tanggal mulai magang.',
            ])
            ->assertRedirect(route('admin.documents.index'));

        $document->refresh();
        $this->assertSame('revoked', $document->display_status);

        $this->actingAs($owner)
            ->get(route('magang.documents.index'))
            ->assertOk()
            ->assertDontSee($document->doc_number);

        $this->actingAs($owner)
            ->get(route('magang.documents.show', $document))
            ->assertForbidden();

        // Verify activity logs recorded under category 'document'
        $actions = ActivityLog::query()
            ->where('category', 'document')
            ->where('entity_type', 'issued_documents')
            ->where('entity_id', $document->getKey())
            ->pluck('action')
            ->all();

        $this->assertContains('document_drafted', $actions);
        $this->assertContains('document_issued', $actions);
        $this->assertContains('document_rescheduled', $actions);
        $this->assertContains('document_viewed', $actions);
        $this->assertContains('document_revoked', $actions);
    }

    public function test_sequential_numbering_per_type_and_year_no_reuse_and_no_gap_on_rollback(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 9, 0, 0));

        $admin = $this->createUser('admin');
        $intern = $this->createUser('magang');
        $placement = $this->createPlacementForUser($intern, 'magang', 'accepted');
        $service = app(DocumentService::class);

        $loa1 = $service->createDraft($placement, 'loa', [], $admin);
        $loa1 = $service->issue($loa1, $admin);
        $this->assertSame('001/LoA/EWF-SBY/XI/2026', $loa1->doc_number);

        // Revoke loa1 — its number must NEVER be reused
        $service->revoke($loa1, $admin, 'Salah divisi');

        $loa2 = $service->createDraft($placement, 'loa', [], $admin);
        $loa2 = $service->issue($loa2, $admin);
        $this->assertSame('002/LoA/EWF-SBY/XI/2026', $loa2->doc_number);

        // Different type in same year has independent counter starting at 001
        $form1 = $service->createDraft($placement, 'form_penerimaan', [], $admin);
        $form1 = $service->issue($form1, $admin);
        $this->assertSame('001/FORM/EWF-SBY/XI/2026', $form1->doc_number);

        // Simulate transaction rollback during issuance -> counter must NOT advance (no gap)
        $loa3 = $service->createDraft($placement, 'loa', [], $admin);
        try {
            DB::transaction(function () use ($service, $loa3, $admin): void {
                $service->issue($loa3, $admin);

                throw new RuntimeException('Simulated failure after issue');
            });
        } catch (RuntimeException) {
            // expected rollback
        }

        $this->assertSame(
            2,
            DocumentNumberCounter::query()->where('type', 'loa')->where('year', 2026)->value('last_number'),
        );

        // Real issue after rollback gets 003 (no gap!)
        $loa3 = $service->issue($loa3->refresh(), $admin);
        $this->assertSame('003/LoA/EWF-SBY/XI/2026', $loa3->doc_number);

        // Next year resets counter per type+year
        Carbon::setTestNow(Carbon::create(2027, 1, 5, 9, 0, 0));
        $loa2027 = $service->createDraft($placement, 'loa', [], $admin);
        $loa2027 = $service->issue($loa2027, $admin);
        $this->assertSame('001/LoA/EWF-SBY/I/2027', $loa2027->doc_number);
    }

    public function test_issuance_is_rejected_when_company_profile_is_incomplete(): void
    {
        Config::set('company.address', '');

        $admin = $this->createUser('admin');
        $intern = $this->createUser('magang');
        $placement = $this->createPlacementForUser($intern, 'magang', 'accepted');
        $service = app(DocumentService::class);

        $draft = $service->createDraft($placement, 'loa', [], $admin);

        try {
            $service->issue($draft, $admin);
            $this->fail('Expected ValidationException when company profile is incomplete.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('company', $exception->errors());
        }

        $draft->refresh();
        $this->assertSame('requested', $draft->status);
        $this->assertNull($draft->doc_number);
        $this->assertSame(0, DocumentNumberCounter::query()->count());
    }

    public function test_letter_escapes_script_tags_and_excludes_nik_and_phone_from_snapshot_letter_and_logs(): void
    {
        $admin = $this->createUser('admin');
        $intern = $this->createUser('magang');
        $secretNik = '3578010203040009';
        $secretPhone = '081299887766';

        Profile::create([
            'user_id' => $intern->getKey(),
            'full_name' => 'Peserta <script>alert("xss")</script>',
            'nik_encrypted' => $secretNik,
            'phone_encrypted' => $secretPhone,
        ]);

        InternDetail::create([
            'user_id' => $intern->getKey(),
            'university' => 'Universitas Contoh',
            'major' => 'Sistem Informasi',
            'student_id_number' => '21081010001',
            'semester' => 6,
        ]);

        $placement = $this->createPlacementForUser($intern, 'magang', 'accepted');
        $service = app(DocumentService::class);

        $draft = $service->createDraft($placement, 'loa', [
            'nik' => $secretNik,
            'phone' => $secretPhone,
            'hp' => $secretPhone,
            'catatan' => 'Catatan <script>alert(1)</script>',
        ], $admin);

        $issued = $service->issue($draft, $admin);

        // Snapshot must NOT contain NIK or phone
        $snapshotJson = json_encode($issued->data_snapshot, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($secretNik, $snapshotJson);
        $this->assertStringNotContainsString($secretPhone, $snapshotJson);
        $this->assertArrayNotHasKey('nik', $issued->data_snapshot);
        $this->assertArrayNotHasKey('phone', $issued->data_snapshot);
        $this->assertArrayNotHasKey('hp', $issued->data_snapshot);

        // Rendered letter must escape <script> and NOT contain NIK or phone
        $response = $this->actingAs($intern)->get(route('magang.documents.show', $issued));
        $response->assertOk();
        $html = $response->getContent();

        $this->assertIsString($html);
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString($secretNik, $html);
        $this->assertStringNotContainsString($secretPhone, $html);

        // Activity logs must NOT contain NIK or phone
        $logsJson = json_encode(ActivityLog::query()->pluck('metadata')->all(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($secretNik, $logsJson);
        $this->assertStringNotContainsString($secretPhone, $logsJson);
    }

    public function test_placement_from_non_magang_or_non_accepted_application_is_rejected(): void
    {
        $admin = $this->createUser('admin');
        $karyawan = $this->createUser('karyawan');
        $internPending = $this->createUser('magang');

        $nonMagangPlacement = $this->createPlacementForUser($karyawan, 'kerja', 'accepted');
        $pendingMagangPlacement = $this->createPlacementForUser($internPending, 'magang', 'submitted');

        $service = app(DocumentService::class);

        try {
            $service->createDraft($nonMagangPlacement, 'loa', [], $admin);
            $this->fail('Expected ValidationException for non-magang placement.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('placement_id', $exception->errors());
        }

        try {
            $service->createDraft($pendingMagangPlacement, 'loa', [], $admin);
            $this->fail('Expected ValidationException for non-accepted placement.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('placement_id', $exception->errors());
        }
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

    private function createPlacementForUser(User $user, string $jobType, string $appStatus): InternPlacement
    {
        $job = JobOpening::create([
            'title' => 'Lowongan '.$jobType,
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
            'status' => 'active',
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
