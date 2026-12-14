<?php

namespace Tests\Feature\Admin;

use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CalonNasabah;
use App\Models\DocumentTemplate;
use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\JobOpening;
use App\Models\User;
use Tests\Feature\Models\PostgresFeatureTestCase;

class AdminPanelTest extends PostgresFeatureTestCase
{
    public function test_admin_and_operator_can_open_applications_index_after_login(): void
    {
        config(['otp.login_enabled' => false, 'otp.login_roles' => []]);

        foreach (['admin', 'operator'] as $index => $role) {
            $user = User::factory()->create([
                'email' => "application-index-{$role}-{$index}@example.test",
            ]);
            $user->forceFill(['role' => $role, 'status' => 'active'])->save();

            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($role.'.dashboard'));

            $this->get(route('admin.applications.index'))->assertOk();
            $this->post(route('logout'));
        }
    }

    public function test_admin_and_operator_route_access_respects_dashboard_and_job_permissions(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $operator = $this->userWithRole('operator');
        $operator->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'magang', 'Lowongan Admin');
        $magangApplicant = $this->createApplicantWithProfile('magang', '3578000000001001', '081234560001');
        $application = $this->createApplicationRecord($magangApplicant, $jobOpening, 'submitted');
        $placement = InternPlacement::create([
            'application_id' => $application->id,
            'status' => 'active',
        ]);

        $operatorAccessibleGetRoutes = [
            route('admin.applications.index'),
            route('admin.applications.show', $application),
            route('admin.employees.index'),
            route('admin.interns.index'),
            route('admin.interns.placements.edit', $placement),
        ];
        $adminOnlyGetRoutes = [
            route('admin.jobs.index'),
            route('admin.jobs.create'),
            route('admin.jobs.edit', $jobOpening),
            route('admin.dashboard'),
        ];

        foreach (['magang', 'karyawan'] as $role) {
            $user = $this->userWithRole($role);
            $user->forceFill(['status' => 'active'])->save();
            $this->actingAs($user);

            foreach ([...$operatorAccessibleGetRoutes, ...$adminOnlyGetRoutes] as $url) {
                $this->get($url)->assertForbidden();
            }
        }

        foreach ([$admin, $operator] as $panelUser) {
            $this->actingAs($panelUser);

            foreach ($operatorAccessibleGetRoutes as $url) {
                $this->get($url)->assertOk();
            }
        }

        $this->actingAs($admin);

        foreach ($adminOnlyGetRoutes as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($operator);

        foreach ($adminOnlyGetRoutes as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_dashboard_and_applicant_summaries_keep_status_counts_accurate(): void
    {
        $today = now()->toDateString();
        $baseApplications = Application::query()->where('status', '!=', 'draft');
        $baseMagangApplications = (clone $baseApplications)
            ->whereHas('jobOpening', fn ($query) => $query->where('type', 'magang'));
        $dashboardBaseline = [
            'total' => (clone $baseMagangApplications)->count(),
            'today' => (clone $baseMagangApplications)
                ->whereRaw('DATE(COALESCE(submitted_at, created_at)) = ?', [$today])
                ->count(),
            'pending' => (clone $baseMagangApplications)->whereIn('status', ['submitted', 'in_review'])->count(),
            'accepted' => (clone $baseMagangApplications)->where('status', 'accepted')->count(),
            'decided' => (clone $baseMagangApplications)->whereIn('status', ['accepted', 'rejected'])->count(),
            'kerja' => (clone $baseApplications)
                ->whereHas('jobOpening', fn ($query) => $query->where('type', 'kerja'))
                ->count(),
        ];
        $applicantBaseline = [
            'total' => (clone $baseApplications)->count(),
            'today' => (clone $baseApplications)
                ->whereRaw('DATE(COALESCE(submitted_at, created_at)) = ?', [$today])
                ->count(),
            'pending' => (clone $baseApplications)->whereIn('status', ['submitted', 'in_review'])->count(),
            'accepted' => (clone $baseApplications)->where('status', 'accepted')->count(),
            'interview' => (clone $baseApplications)->where('status', 'interview')->count(),
            'decided' => (clone $baseApplications)->whereIn('status', ['accepted', 'rejected'])->count(),
        ];

        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $magangJob = $this->createJobOpening($admin, 'magang', 'Summary Magang');
        $karyawanJob = $this->createJobOpening($admin, 'kerja', 'Summary Karyawan');

        foreach (['submitted', 'in_review', 'accepted', 'rejected'] as $status) {
            $applicant = $this->userWithRole('magang');
            $application = $this->createApplicationRecord($applicant, $magangJob, $status);

            if ($status === 'submitted') {
                $application->forceFill(['submitted_at' => now()])->save();
            }
        }

        $karyawanApplicant = $this->userWithRole('karyawan');
        $this->createApplicationRecord($karyawanApplicant, $karyawanJob, 'interview');
        $draftApplicant = $this->userWithRole('magang');
        $this->createApplicationRecord($draftApplicant, $magangJob, 'draft');

        $this->actingAs($admin);

        $dashboardResponse = $this->get(route('admin.dashboard', ['type' => 'magang']));
        $dashboardResponse->assertOk();
        $dashboardMetrics = $dashboardResponse->viewData('kpi');
        $composition = $dashboardResponse->viewData('composition');

        $this->assertSame($dashboardBaseline['total'] + 4, $dashboardMetrics['total_pelamar']);
        $this->assertSame('+'.($dashboardBaseline['today'] + 1).' Hari Ini', $dashboardMetrics['pelamar_today']);
        $this->assertSame($dashboardBaseline['pending'] + 2, $dashboardMetrics['pelamar_pending']);
        $this->assertSame(
            number_format((($dashboardBaseline['accepted'] + 1) / ($dashboardBaseline['decided'] + 2)) * 100, 1).'%',
            $dashboardMetrics['conversion_rate'],
        );
        $this->assertSame($dashboardBaseline['total'] + 4, $composition['magang_count']);
        $this->assertSame($dashboardBaseline['kerja'] + 1, $composition['kerja_count']);

        $applicantResponse = $this->get(route('admin.pendaftar.index'));
        $applicantResponse->assertOk();
        $applicantMetrics = $applicantResponse->viewData('metrics');

        $this->assertSame($applicantBaseline['total'] + 5, $applicantMetrics['total_masuk']);
        $this->assertSame('+'.($applicantBaseline['today'] + 1).' Hari Ini', $applicantMetrics['total_today']);
        $this->assertSame($applicantBaseline['pending'] + 2, $applicantMetrics['menunggu_review']);
        $this->assertSame($applicantBaseline['accepted'] + 1, $applicantMetrics['disetujui']);
        $this->assertSame($applicantBaseline['interview'] + 1, $applicantMetrics['wawancara']);
        $this->assertSame(
            number_format((($applicantBaseline['accepted'] + 1) / ($applicantBaseline['decided'] + 2)) * 100, 1).'% Lolos',
            $applicantMetrics['lolos_pct'],
        );
    }

    public function test_certificate_summary_counts_issued_requested_and_placement_statuses(): void
    {
        $baseCertificates = IssuedDocument::query()->where('type', 'sertifikat');
        $certificateBaseline = [
            'total' => (clone $baseCertificates)->count(),
            'ready' => (clone $baseCertificates)->where('status', 'requested')->count(),
            'issued' => (clone $baseCertificates)->where('status', 'issued')->count(),
            'revoked' => (clone $baseCertificates)->where('status', 'revoked')->count(),
            'issued_this_month' => (clone $baseCertificates)
                ->where('status', 'issued')
                ->whereBetween('issued_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
        ];
        $placementBaseline = [
            'total' => InternPlacement::query()->count(),
            'active' => InternPlacement::query()->where('status', 'active')->count(),
            'completed' => InternPlacement::query()->where('status', 'completed')->count(),
        ];

        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'magang', 'Certificate Summary');
        $template = DocumentTemplate::create([
            'type' => 'sertifikat',
            'name' => 'Certificate Summary Template',
            'html_template' => '<p>{{nama}}</p>',
        ]);

        $placements = [];
        foreach (['active', 'completed', 'completed'] as $status) {
            $applicant = $this->userWithRole('magang');
            $application = $this->createApplicationRecord($applicant, $jobOpening, 'accepted');
            $placements[] = InternPlacement::create([
                'application_id' => $application->id,
                'status' => $status,
            ]);
        }

        $issuedCertificate = IssuedDocument::create([
            'placement_id' => $placements[0]->id,
            'template_id' => $template->id,
            'issued_by' => $admin->id,
            'type' => 'sertifikat',
            'status' => 'issued',
            'issued_at' => now(),
        ]);
        IssuedDocument::create([
            'placement_id' => $placements[1]->id,
            'template_id' => $template->id,
            'issued_by' => $admin->id,
            'type' => 'sertifikat',
            'status' => 'requested',
        ]);
        IssuedDocument::create([
            'placement_id' => $placements[2]->id,
            'template_id' => $template->id,
            'issued_by' => $admin->id,
            'type' => 'sertifikat',
            'status' => 'revoked',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.sertifikat.index'));

        $response->assertOk();
        $metrics = $response->viewData('metrics');
        $this->assertSame($certificateBaseline['issued'] + 1, $metrics['total_terbit']);
        $this->assertSame('+'.($certificateBaseline['issued_this_month'] + 1).' Bln Ini', $metrics['terbit_month']);
        $this->assertSame($certificateBaseline['ready'] + 1, $metrics['siap_terbit']);
        $this->assertSame($placementBaseline['active'] + 1, $metrics['sedang_berjalan']);
        $this->assertSame(
            number_format((($placementBaseline['completed'] + 2) / ($placementBaseline['total'] + 3)) * 100, 1).'%',
            $metrics['kelulusan_rate'],
        );
        $this->assertSame($placementBaseline['total'] + 3, $metrics['total_placements']);

        $this->get(route('admin.sertifikat.print', $issuedCertificate))
            ->assertOk()
            ->assertSee('Cetak / Simpan PDF');
    }

    public function test_prospect_summary_counts_all_records_and_this_month_registrations(): void
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $baselineTotal = CalonNasabah::query()->count();
        $baselineThisMonth = CalonNasabah::query()
            ->whereBetween('tanggal_registrasi', [$monthStart, $monthEnd])
            ->count();

        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        CalonNasabah::create([
            'nama' => 'Prospect This Month',
            'telepon' => '081234567890',
            'tanggal_registrasi' => today(),
            'status' => 'baru',
            'created_by' => $admin->id,
        ]);
        CalonNasabah::create([
            'nama' => 'Prospect Previous Month',
            'telepon' => '081234567891',
            'tanggal_registrasi' => today()->subMonth(),
            'status' => 'baru',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.calon-nasabah.index'));

        $response->assertOk();
        $this->assertSame($baselineTotal + 2, $response->viewData('totalStats'));
        $this->assertSame($baselineThisMonth + 1, $response->viewData('newCount'));
    }

    public function test_admin_index_cache_refreshes_csrf_and_bypasses_flashed_responses(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $this->actingAs($admin);

        $indexUrl = route('admin.calon-nasabah.index', ['search' => '081234567802']);
        $this->get($indexUrl)->assertOk()->assertDontSee('Cache Visibility Prospect');

        CalonNasabah::create([
            'nama' => 'Cache Visibility Prospect',
            'telepon' => '081234567802',
            'tanggal_registrasi' => today(),
            'status' => 'baru',
            'created_by' => $admin->id,
        ]);

        $this->withSession(['_token' => 'fresh-admin-csrf-token']);
        $this->get($indexUrl)
            ->assertOk()
            ->assertDontSee('Cache Visibility Prospect')
            ->assertSee('fresh-admin-csrf-token');

        $this->withSession([
            '_flash.old' => ['success'],
            'success' => 'Data diperbarui',
            '_token' => 'fresh-admin-csrf-token',
        ]);
        $this->get($indexUrl)->assertOk()->assertSee('Cache Visibility Prospect');
    }

    public function test_draft_applications_are_not_listed_and_cannot_be_viewed(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $draftJob = $this->createJobOpening($admin, 'magang', 'Lowongan Draft');
        $submittedJob = $this->createJobOpening($admin, 'magang', 'Lowongan Submitted');
        $applicant = $this->createApplicantWithProfile('magang', '3578000000001002', '081234560002');
        $draft = $this->createApplicationRecord($applicant, $draftJob, 'draft');
        $submitted = $this->createApplicationRecord($applicant, $submittedJob, 'submitted');

        $this->actingAs($admin);

        $this->get(route('admin.applications.index'))
            ->assertOk()
            ->assertViewHas('applications', function ($applications) use ($draft, $submitted) {
                return $applications->contains('id', $submitted->id)
                    && ! $applications->contains('id', $draft->id);
            });

        $this->get(route('admin.applications.show', $draft))->assertNotFound();
        $this->get(route('admin.applications.show', $submitted))->assertOk();
    }

    public function test_valid_and_invalid_status_transitions(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'magang', 'Lowongan Transisi');
        $applicant = $this->createApplicantWithProfile('magang', '3578000000001003', '081234560003');
        $application = $this->createApplicationRecord($applicant, $jobOpening, 'submitted');

        $this->actingAs($admin);

        $this->post(route('admin.applications.transition', $application), [
            'status' => 'in_review',
            'admin_note' => 'Mulai review',
        ])->assertRedirect(route('admin.applications.show', $application));

        $application->refresh();
        $this->assertSame('in_review', $application->status);

        $this->post(route('admin.applications.transition', $application), [
            'status' => 'interview',
        ])->assertRedirect(route('admin.applications.show', $application));
        $this->assertSame('interview', $application->fresh()->status);

        $invalidJobOpening = $this->createJobOpening($admin, 'magang', 'Lowongan Transisi Invalid');
        $invalidApplication = $this->createApplicationRecord($applicant, $invalidJobOpening, 'interview');
        $this->post(route('admin.applications.transition', $invalidApplication), [
            'status' => 'in_review',
        ])->assertSessionHasErrors('status');
        $this->assertSame('interview', $invalidApplication->fresh()->status);
    }

    public function test_accept_creates_intern_placement_for_magang_and_not_for_karyawan(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $magangJob = $this->createJobOpening($admin, 'magang', 'Magang Accept');
        $magangApplicant = $this->createApplicantWithProfile('magang', '3578000000001004', '081234560004');
        $magangApplication = $this->createApplicationRecord($magangApplicant, $magangJob, 'submitted');

        $karyawanJob = $this->createJobOpening($admin, 'kerja', 'Kerja Accept');
        $karyawanApplicant = $this->createApplicantWithProfile('karyawan', '3578000000001005', '081234560005');
        $karyawanApplication = $this->createApplicationRecord($karyawanApplicant, $karyawanJob, 'submitted');

        $this->actingAs($admin);

        $this->post(route('admin.applications.transition', $magangApplication), [
            'status' => 'accepted',
            'admin_note' => 'Diterima magang',
        ])->assertRedirect(route('admin.applications.show', $magangApplication));

        $magangApplication->refresh();
        $this->assertSame('accepted', $magangApplication->status);
        $this->assertDatabaseHas('intern_placements', [
            'application_id' => $magangApplication->id,
            'status' => 'active',
        ]);

        $this->post(route('admin.applications.transition', $karyawanApplication), [
            'status' => 'accepted',
            'admin_note' => 'Diterima kerja',
        ])->assertRedirect(route('admin.applications.show', $karyawanApplication));

        $karyawanApplication->refresh();
        $this->assertSame('accepted', $karyawanApplication->status);
        $this->assertDatabaseMissing('intern_placements', [
            'application_id' => $karyawanApplication->id,
        ]);
    }

    public function test_reject_requires_note_and_records_status_without_duplicate_history(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'kerja', 'Lowongan Reject');
        $applicant = $this->createApplicantWithProfile('karyawan', '3578000000001006', '081234560006');
        $application = $this->createApplicationRecord($applicant, $jobOpening, 'submitted');

        $this->actingAs($admin);

        $historyBefore = ApplicationStatusHistory::query()
            ->where('application_id', $application->id)
            ->count();

        $this->post(route('admin.applications.reject', $application), [
            'admin_note' => '',
        ])->assertSessionHasErrors('admin_note');
        $this->assertSame('submitted', $application->fresh()->status);

        $this->post(route('admin.applications.reject', $application), [
            'admin_note' => 'Tidak memenuhi kualifikasi',
        ])->assertRedirect(route('admin.applications.show', $application));

        $application->refresh();
        $this->assertSame('rejected', $application->status);
        $this->assertSame('Tidak memenuhi kualifikasi', $application->admin_note);

        $historyAfter = ApplicationStatusHistory::query()
            ->where('application_id', $application->id)
            ->where('from_status', 'submitted')
            ->where('to_status', 'rejected')
            ->count();

        $this->assertSame(1, $historyAfter);
        $this->assertSame($historyBefore + 1, ApplicationStatusHistory::query()->where('application_id', $application->id)->count());

        $transitionJobOpening = $this->createJobOpening($admin, 'kerja', 'Lowongan Transition History');
        $transitionApp = $this->createApplicationRecord($applicant, $transitionJobOpening, 'submitted');
        $beforeTransition = ApplicationStatusHistory::query()->where('application_id', $transitionApp->id)->count();
        $this->post(route('admin.applications.transition', $transitionApp), [
            'status' => 'in_review',
        ])->assertRedirect(route('admin.applications.show', $transitionApp));
        $inReviewHistory = ApplicationStatusHistory::query()
            ->where('application_id', $transitionApp->id)
            ->where('from_status', 'submitted')
            ->where('to_status', 'in_review')
            ->count();
        $this->assertSame(1, $inReviewHistory);
        $this->assertSame($beforeTransition + 1, ApplicationStatusHistory::query()->where('application_id', $transitionApp->id)->count());
    }

    public function test_nik_is_masked_by_default_and_reveal_is_recorded(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'magang', 'Lowongan NIK');
        $nik = '3578123456789012';
        $applicant = $this->createApplicantWithProfile('magang', $nik, '081234560007');
        $application = $this->createApplicationRecord($applicant, $jobOpening, 'submitted');

        $maskedNik = $applicant->profile->fresh()->maskedNik();

        $this->actingAs($admin);

        $this->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee($maskedNik)
            ->assertDontSee($nik);

        $this->post(route('admin.applications.reveal-nik', $application))
            ->assertRedirect(route('admin.applications.show', $application));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'category' => 'security',
            'action' => 'nik_revealed',
            'entity_type' => 'applications',
            'entity_id' => $application->id,
        ]);

        $this->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee($nik);
    }

    public function test_whatsapp_number_is_normalized_and_contact_is_logged(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'kerja', 'Lowongan WA');

        $applicantZero = $this->createApplicantWithProfile('karyawan', '3578000000001008', '081234560008');
        $appZero = $this->createApplicationRecord($applicantZero, $jobOpening, 'submitted');

        $this->actingAs($admin);
        $responseZero = $this->get(route('admin.applications.whatsapp', $appZero));
        $responseZero->assertRedirect();
        $this->assertStringContainsString('https://wa.me/6281234560008', $responseZero->headers->get('Location'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'category' => 'admin',
            'action' => 'whatsapp_contacted',
            'entity_type' => 'applications',
            'entity_id' => $appZero->id,
        ]);

        $applicantEight = $this->createApplicantWithProfile('karyawan', '3578000000001009', '81234560009');
        $appEight = $this->createApplicationRecord($applicantEight, $jobOpening, 'submitted');
        $responseEight = $this->get(route('admin.applications.whatsapp', $appEight));
        $responseEight->assertRedirect();
        $this->assertStringContainsString('https://wa.me/6281234560009', $responseEight->headers->get('Location'));
    }

    public function test_job_opening_with_applications_cannot_be_deleted(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'kerja', 'Lowongan Tidak Bisa Dihapus');
        $applicant = $this->createApplicantWithProfile('karyawan', '3578000000001010', '081234560010');
        $this->createApplicationRecord($applicant, $jobOpening, 'submitted');

        $this->actingAs($admin);

        $this->delete(route('admin.jobs.destroy', $jobOpening))
            ->assertRedirect(route('admin.jobs.index'))
            ->assertSessionHasErrors('job');

        $this->assertDatabaseHas('job_openings', ['id' => $jobOpening->id]);
    }

    public function test_intern_placement_dates_are_validated(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->forceFill(['status' => 'active'])->save();
        $jobOpening = $this->createJobOpening($admin, 'magang', 'Lowongan Placement');
        $applicant = $this->createApplicantWithProfile('magang', '3578000000001011', '081234560011');
        $application = $this->createApplicationRecord($applicant, $jobOpening, 'submitted');
        $placement = InternPlacement::create([
            'application_id' => $application->id,
            'status' => 'active',
        ]);

        $this->actingAs($admin);

        $this->put(route('admin.interns.placements.update', $placement), [
            'division' => 'IT',
            'mentor_name' => 'Mentor',
            'start_date' => '2026-05-10',
            'end_date' => '2026-05-01',
            'status' => 'active',
        ])->assertSessionHasErrors('end_date');

        $this->put(route('admin.interns.placements.update', $placement), [
            'division' => 'IT',
            'mentor_name' => 'Mentor',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-10',
            'status' => 'completed',
        ])->assertRedirect(route('admin.interns.index'));

        $placement->refresh();
        $this->assertSame('IT', $placement->division);
        $this->assertSame('Mentor', $placement->mentor_name);
        $this->assertSame('completed', $placement->status);
    }

    private function createJobOpening(User $creator, string $type, string $title): JobOpening
    {
        return JobOpening::create([
            'created_by' => $creator->id,
            'title' => $title,
            'type' => $type,
            'description' => 'Deskripsi '.$title,
            'is_active' => true,
        ]);
    }

    private function createApplicantWithProfile(string $role, string $nik, string $phone): User
    {
        $user = $this->userWithRole($role);
        $user->forceFill(['status' => 'active'])->save();
        $user->profile()->create([
            'full_name' => 'Pelamar '.$user->id,
            'nik_encrypted' => $nik,
            'phone_encrypted' => $phone,
            'birth_place' => 'Jakarta',
            'birth_date' => '2000-01-01',
            'address' => 'Jakarta',
            'last_education' => 'S1',
        ]);

        if ($role === 'magang') {
            $user->internDetail()->create([
                'university' => 'Universitas Contoh',
                'major' => 'Informatika',
                'student_id_number' => (string) $user->id,
                'semester' => 6,
            ]);
        }

        return $user;
    }

    private function createApplicationRecord(User $applicant, JobOpening $jobOpening, string $status): Application
    {
        return Application::create([
            'applicant_id' => $applicant->id,
            'job_opening_id' => $jobOpening->id,
            'status' => $status,
            'submitted_at' => $status === 'draft' ? null : now()->subDay(),
        ]);
    }
}
