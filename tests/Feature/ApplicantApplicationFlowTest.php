<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\JobOpening;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Models\PostgresFeatureTestCase;

class ApplicantApplicationFlowTest extends PostgresFeatureTestCase
{
    public function test_profile_is_encrypted_and_duplicate_nik_is_rejected(): void
    {
        $firstApplicant = $this->createApplicant('karyawan', false);
        $secondApplicant = $this->createApplicant('karyawan', false);
        $nik = '3578001234567890';
        $phone = '081234567890';

        $this->actingAs($firstApplicant)
            ->put(route('applicant.profile.update'), $this->profilePayload($nik, $phone))
            ->assertRedirect(route('profil'))
            ->assertSessionHasNoErrors();

        $storedProfile = DB::table('profiles')->where('user_id', $firstApplicant->getKey())->first();

        $this->assertNotSame($nik, $storedProfile->nik_encrypted);
        $this->assertNotSame($phone, $storedProfile->phone_encrypted);
        $this->assertSame(hash_hmac('sha256', $nik, config('app.key')), $storedProfile->nik_hash);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $firstApplicant->getKey(),
            'category' => 'application',
            'action' => 'profile_updated',
            'entity_type' => 'profiles',
            'entity_id' => $storedProfile->id,
        ]);

        $this->actingAs($firstApplicant)
            ->get(route('applicant.profile.edit'))
            ->assertRedirect(route('profil'));

        $this->actingAs($secondApplicant)
            ->put(route('applicant.profile.update'), $this->profilePayload($nik, '081298765432'))
            ->assertSessionHasErrors('nik');

        $this->assertNull($secondApplicant->fresh()->profile);
    }

    public function test_magang_profile_saves_intern_details_while_karyawan_profile_does_not(): void
    {
        $intern = $this->createApplicant('magang', false);
        $employee = $this->createApplicant('karyawan', false);
        $internPayload = array_merge($this->profilePayload('3578001234567890', '081234567890'), [
            'university' => 'Universitas Contoh',
            'major' => 'Informatika',
            'student_id_number' => 'NIM-001',
            'semester' => 6,
        ]);

        $this->actingAs($intern)
            ->put(route('applicant.profile.update'), $internPayload)
            ->assertRedirect(route('profil'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('intern_details', [
            'user_id' => $intern->getKey(),
            'university' => 'Universitas Contoh',
            'major' => 'Informatika',
            'student_id_number' => 'NIM-001',
            'semester' => 6,
        ]);

        $this->actingAs($employee)
            ->put(route('applicant.profile.update'), $this->profilePayload('3578009876543210', '081298765432'))
            ->assertRedirect(route('profil'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('intern_details', ['user_id' => $employee->getKey()]);
    }

    public function test_career_profile_draft_persists_encrypted_identity_and_is_reloaded_from_the_server(): void
    {
        $applicant = $this->createApplicant('magang', false);
        $nik = '3578001234567890';
        $phone = '081234567890';
        $emergencyPhone = '081298765432';
        $payload = [
            'profile' => [
                'track' => 'magang',
                'step' => 1,
                'bio' => [
                    'nama' => 'Career Applicant',
                    'nik' => $nik,
                    'jk' => 'Perempuan',
                    'tempatLahir' => 'Surabaya',
                    'lahir' => '2000-01-01',
                    'hp' => $phone,
                    'alamat' => 'Alamat Pelamar',
                    'kota' => 'Surabaya',
                    'daruratNama' => 'Kontak Keluarga',
                    'darurat' => $emergencyPhone,
                ],
                'edu' => [[
                    'jenjang' => 'S1',
                    'inst' => 'Universitas Contoh',
                    'prodi' => 'Informatika',
                    'kota' => 'Surabaya',
                    'ipk' => 3.5,
                    'mulai' => 2022,
                    'lulus' => 2026,
                    'now' => true,
                    'nim' => 'NIM-001',
                    'semester' => 6,
                ]],
                'skills' => ['Excel'],
            ],
        ];

        $this->actingAs($applicant)
            ->putJson(route('applicant.profile.career-data.update'), $payload)
            ->assertOk()
            ->assertExactJson(['status' => 'saved']);

        $profile = Profile::query()->where('user_id', $applicant->getKey())->firstOrFail();
        $storedData = DB::table('profiles')->where('id', $profile->getKey())->first();
        $careerData = $profile->careerProfileData();

        $this->assertSame($nik, $profile->nik_encrypted);
        $this->assertSame($phone, $profile->phone_encrypted);
        $this->assertArrayNotHasKey('career_data', $profile->toArray());
        $this->assertStringNotContainsString($nik, $storedData->career_data);
        $this->assertStringNotContainsString($phone, $storedData->career_data);
        $this->assertSame('Universitas Contoh', $careerData['edu'][0]['inst']);
        $this->assertSame($emergencyPhone, Crypt::decryptString($careerData['bio']['darurat']));

        $this->get(route('profil'))
            ->assertOk()
            ->assertSee('Universitas Contoh')
            ->assertSee('3578********7890')
            ->assertDontSee($nik)
            ->assertDontSee($phone);
    }

    public function test_unassigned_applicant_can_load_their_profile_for_the_embedded_registration_flow(): void
    {
        $applicant = User::factory()->create();
        $applicant->forceFill(['role' => null, 'status' => 'active'])->save();
        $applicant->profile()->create(['full_name' => 'Unassigned Applicant']);

        $this->actingAs($applicant)
            ->getJson(route('applicant.profile.career-data.read'))
            ->assertOk()
            ->assertJson([
                'profile' => [
                    'track' => null,
                    'bio' => ['nama' => 'Unassigned Applicant'],
                ],
            ]);

        $this->get(route('profil.lengkapi'))
            ->assertOk()
            ->assertSee('id="ewfWizardPage"', false);
    }

    public function test_stale_completed_flag_does_not_hide_an_incomplete_applicant_profile(): void
    {
        $applicant = User::factory()->create();
        $applicant->forceFill(['role' => null, 'status' => 'active'])->save();
        $profile = $applicant->profile()->create([
            'full_name' => 'Applicant Missing Education',
            'nik_encrypted' => '3578001234567890',
            'phone_encrypted' => '081234567890',
            'birth_place' => 'Surabaya',
            'birth_date' => '2000-01-01',
            'address' => 'Alamat Pelamar',
        ]);
        $profile->storeCareerProfileData(['selesai' => true]);

        $this->actingAs($applicant)
            ->getJson(route('applicant.profile.career-data.read'))
            ->assertOk()
            ->assertJsonPath('profile.selesai', false);
    }

    public function test_profile_read_returns_complete_state_for_a_saved_applicant_profile(): void
    {
        $applicant = $this->createApplicant('karyawan');
        $applicant->forceFill(['role' => null])->save();
        $profile = $applicant->profile()->firstOrFail();
        $profile->storeCareerProfileData(['selesai' => true]);

        $this->actingAs($applicant)
            ->getJson(route('applicant.profile.career-data.read'))
            ->assertOk()
            ->assertJsonPath('profile.selesai', true)
            ->assertJsonPath('profile.nikPersisted', true);
    }

    public function test_unassigned_applicant_can_complete_basic_profile_and_choose_track_by_first_application(): void
    {
        $applicant = User::factory()->create();
        $applicant->forceFill(['role' => null, 'status' => 'active'])->save();
        $opening = $this->createOpening('magang', 'First internship opening');

        $this->actingAs($applicant)
            ->putJson(route('applicant.profile.career-data.update'), [
                'profile' => [
                    'track' => null,
                    'selesai' => true,
                    'bio' => [
                        'nama' => 'New Applicant',
                        'nik' => '3578001234567890',
                        'jk' => 'Perempuan',
                        'tempatLahir' => 'Surabaya',
                        'lahir' => '2000-01-01',
                        'hp' => '081234567890',
                        'alamat' => 'Alamat Pelamar',
                        'kota' => 'Surabaya',
                        'daruratNama' => 'Kontak Keluarga',
                        'darurat' => '081298765432',
                    ],
                    'edu' => [[
                        'jenjang' => 'S1',
                        'inst' => 'Universitas Contoh',
                        'prodi' => 'Sistem Informasi',
                        'kota' => 'Surabaya',
                        'ipk' => '3.50',
                        'mulai' => '2018',
                        'lulus' => '2022',
                        'now' => false,
                    ]],
                ],
            ])
            ->assertOk()
            ->assertExactJson(['status' => 'saved']);

        $this->assertNull($applicant->fresh()->role);
        $this->assertDatabaseHas('profiles', [
            'user_id' => $applicant->getKey(),
            'last_education' => 'S1',
        ]);

        $response = $this->post(route('applicant.jobs.apply', $opening));
        $application = Application::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('job_opening_id', $opening->getKey())
            ->firstOrFail();

        $response->assertRedirect(route('applicant.applications.show', $application));
        $this->assertSame('magang', $applicant->fresh()->role);
        $this->assertDatabaseHas('applications', [
            'id' => $application->getKey(),
            'status' => 'draft',
        ]);
    }

    public function test_first_worker_application_assigns_the_worker_role(): void
    {
        $applicant = $this->createApplicant('karyawan');
        $applicant->forceFill(['role' => null])->save();
        $opening = $this->createOpening('kerja', 'First worker opening');

        $response = $this->actingAs($applicant)
            ->post(route('applicant.jobs.apply', $opening));
        $application = Application::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('job_opening_id', $opening->getKey())
            ->firstOrFail();

        $response->assertRedirect(route('applicant.applications.show', $application));
        $this->assertSame('karyawan', $applicant->fresh()->role);
    }

    public function test_non_applicant_cannot_load_applicant_career_profile_data(): void
    {
        $operator = User::factory()->create();
        $operator->forceFill(['role' => 'operator', 'status' => 'active'])->save();

        $this->actingAs($operator)
            ->getJson(route('applicant.profile.career-data.read'))
            ->assertForbidden();
    }

    public function test_career_profile_cannot_be_marked_complete_without_required_data(): void
    {
        $applicant = $this->createApplicant('magang', false);

        $this->actingAs($applicant)
            ->putJson(route('applicant.profile.career-data.update'), [
                'profile' => [
                    'track' => 'magang',
                    'selesai' => true,
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('profile.bio.nama');

        $this->assertNull($applicant->fresh()->profile);
    }

    public function test_career_profile_requires_education_level_before_marking_it_complete(): void
    {
        $applicant = $this->createApplicant('magang', false);

        $this->actingAs($applicant)
            ->putJson(route('applicant.profile.career-data.update'), [
                'profile' => [
                    'track' => 'magang',
                    'selesai' => true,
                    'bio' => [
                        'nama' => 'Career Applicant',
                        'nik' => '3578001234567890',
                        'jk' => 'Perempuan',
                        'tempatLahir' => 'Surabaya',
                        'lahir' => '2000-01-01',
                        'hp' => '081234567890',
                        'alamat' => 'Alamat Pelamar',
                        'kota' => 'Surabaya',
                        'daruratNama' => 'Kontak Keluarga',
                        'darurat' => '081298765432',
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('profile.edu');

        $this->assertNull($applicant->fresh()->profile);
    }

    public function test_career_profile_rejects_legacy_document_metadata(): void
    {
        $applicant = $this->createApplicant('magang', false);

        $this->actingAs($applicant)
            ->putJson(route('applicant.profile.career-data.update'), [
                'profile' => [
                    'track' => 'magang',
                    'docs' => ['cv' => ['name' => 'cv.pdf', 'size' => 100]],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('profile');

        $this->assertNull($applicant->fresh()->profile);
    }

    public function test_applicant_career_catalog_and_application_requirements_follow_the_user_role(): void
    {
        $intern = $this->createApplicant('magang');
        $employee = $this->createApplicant('karyawan');
        $internOpening = $this->createOpening('magang', 'Internship role opening');
        $employeeOpening = $this->createOpening('kerja', 'Employee role opening');
        $internApplication = $this->makeApplicationForApplicant($intern, $internOpening);
        $employeeApplication = $this->makeApplicationForApplicant($employee, $employeeOpening);
        config(['karir.cache_ttl_seconds' => 0]);

        $this->actingAs($intern)
            ->get(route('karir', ['tipe' => 'magang']))
            ->assertOk()
            ->assertSee('Internship role opening')
            ->assertDontSee('Employee role opening');

        $this->actingAs($employee)
            ->get(route('karir', ['tipe' => 'kerja']))
            ->assertOk()
            ->assertSee('Employee role opening')
            ->assertDontSee('Internship role opening');

        $this->actingAs($intern)
            ->get(route('applicant.jobs.index'))
            ->assertRedirect(route('karir', ['tipe' => 'magang']).'#daftar-lowongan');

        $this->actingAs($intern)
            ->get(route('applicant.profile.edit'))
            ->assertRedirect(route('profil'));

        $this->actingAs($employee)
            ->get(route('applicant.profile.edit'))
            ->assertRedirect(route('profil'));

        $this->actingAs($intern)
            ->get(route('applicant.applications.index'))
            ->assertRedirect(route('lamaran.riwayat'));

        $this->actingAs($intern)
            ->get(route('lamaran.riwayat'))
            ->assertOk()
            ->assertSee('Internship role opening')
            ->assertSee('Lengkapi Lamaran')
            ->assertDontSee('Employee role opening')
            ->assertDontSee('Portal Kandidat');

        $this->actingAs($intern)
            ->get(route('applicant.applications.show', $internApplication))
            ->assertSee('Proposal Magang')
            ->assertSee('Surat Pengantar Kampus')
            ->assertSee('Opsional')
            ->assertSee('Riwayat Lamaran')
            ->assertSee('data-auto-upload-input')
            ->assertSee('application-upload.js')
            ->assertSee('data-upload-progress')
            ->assertSee('ewf-upload-progress-indicator')
            ->assertDontSee('data-upload-spinner')
            ->assertSee('Berkas ini wajib. File langsung diunggah setelah dipilih.')
            ->assertSee('Tidak wajib. File langsung diunggah jika dipilih.')
            ->assertDontSee('Unggah Berkas')
            ->assertDontSee('Portal Kandidat');

        $this->actingAs($employee)
            ->get(route('applicant.applications.show', $employeeApplication))
            ->assertDontSee('Proposal Magang')
            ->assertDontSee('Surat Pengantar Kampus');
    }

    public function test_public_career_catalog_displays_only_open_database_job_openings(): void
    {
        $openOpening = $this->createOpening('magang', 'Public internship opening');
        $this->createOpening('kerja', 'Expired public opening', [
            'deadline' => today()->subDay(),
        ]);
        $this->createOpening('kerja', 'Inactive public opening', [
            'is_active' => false,
        ]);

        config(['karir.cache_ttl_seconds' => 0]);

        $this->get(route('karir'))
            ->assertOk()
            ->assertSee($openOpening->title)
            ->assertDontSee('Expired public opening')
            ->assertDontSee('Inactive public opening')
            ->assertSee(route('register'))
            ->assertSee(route('karir', ['tipe' => 'kerja']).'#daftar-lowongan', false)
            ->assertSee(route('karir', ['tipe' => 'magang']).'#daftar-lowongan', false);
    }

    public function test_career_catalog_renders_the_result_count_for_search_results(): void
    {
        $title = 'Career catalog '.Str::uuid();
        $this->createOpening('magang', $title);

        $this->get(route('karir', ['q' => $title]))
            ->assertOk()
            ->assertSee('data-career-result-count>1</span', false)
            ->assertSee($title);
    }

    public function test_career_catalog_keeps_the_total_count_on_an_empty_page(): void
    {
        $title = 'Career catalog '.Str::uuid();
        $this->createOpening('magang', $title);
        config(['karir.cache_ttl_seconds' => 0]);

        $this->get(route('karir', ['q' => $title, 'page' => 2]))
            ->assertOk()
            ->assertSee('data-career-result-count>1</span', false)
            ->assertSee('Belum ada lowongan yang cocok');
    }

    public function test_authenticated_applicant_stays_on_the_public_career_catalog(): void
    {
        $applicant = $this->createApplicant('magang');
        $opening = $this->createOpening('magang', 'Internship landing page opening');
        config(['karir.cache_ttl_seconds' => 0]);

        $this->actingAs($applicant)
            ->get(route('karir'))
            ->assertOk()
            ->assertSee($opening->title)
            ->assertSee('id="ewfCareerFlow"', false)
            ->assertDontSee('ewfJalurPage')
            ->assertSee('id="ewfWizardPage"', false);
    }

    public function test_applicant_can_create_only_one_application_for_an_opening(): void
    {
        $applicant = $this->createApplicant('magang');
        $opening = $this->createOpening('magang', 'Open internship');

        $this->actingAs($applicant)
            ->post(route('applicant.jobs.apply', $opening))
            ->assertRedirect();

        $this->post(route('applicant.jobs.apply', $opening))
            ->assertRedirect(route('karir', ['tipe' => 'magang']).'#daftar-lowongan')
            ->assertSessionHas('error', 'Anda sudah pernah melamar lowongan ini.');

        $this->assertSame(
            1,
            Application::query()
                ->where('applicant_id', $applicant->getKey())
                ->where('job_opening_id', $opening->getKey())
                ->count(),
        );
    }

    public function test_applicant_with_a_different_track_returns_to_the_career_landing(): void
    {
        $applicant = $this->createApplicant('magang');
        $opening = $this->createOpening('kerja', 'Employee role opening');

        $this->actingAs($applicant)
            ->post(route('applicant.jobs.apply', $opening))
            ->assertRedirect(route('karir', ['tipe' => 'magang']).'#daftar-lowongan')
            ->assertSessionHas('error', 'Lowongan ini tidak sesuai dengan jalur akun Anda.');

        $this->assertSame(0, $applicant->applications()->count());
    }

    public function test_applicant_must_complete_the_profile_before_applying(): void
    {
        $applicant = User::factory()->create();
        $applicant->forceFill(['role' => null, 'status' => 'active'])->save();
        $opening = $this->createOpening('magang');

        $this->actingAs($applicant)
            ->post(route('applicant.jobs.apply', $opening))
            ->assertRedirect(route('karir'))
            ->assertSessionHas('error', 'Lengkapi profil sebelum melamar lowongan.');

        $this->assertSame(0, $applicant->applications()->count());
        $this->assertNull($applicant->fresh()->role);
    }

    public function test_expired_and_inactive_openings_cannot_be_applied_to(): void
    {
        $applicant = $this->createApplicant('magang');
        $expiredOpening = $this->createOpening('magang', 'Expired internship', [
            'deadline' => today()->subDay(),
        ]);
        $inactiveOpening = $this->createOpening('magang', 'Inactive internship', [
            'is_active' => false,
        ]);

        $this->actingAs($applicant)
            ->post(route('applicant.jobs.apply', $expiredOpening))
            ->assertRedirect(route('karir', ['tipe' => 'magang']).'#daftar-lowongan')
            ->assertSessionHas('error');

        $this->post(route('applicant.jobs.apply', $inactiveOpening))
            ->assertRedirect(route('karir', ['tipe' => 'magang']).'#daftar-lowongan')
            ->assertSessionHas('error');

        $this->assertSame(0, $applicant->applications()->count());
    }

    public function test_upload_rejects_an_unsupported_file_type(): void
    {
        Storage::fake('local');
        $applicant = $this->createApplicant('magang');
        $application = $this->makeApplicationForApplicant($applicant, $this->createOpening('magang'));

        $this->actingAs($applicant)
            ->post(route('applicant.applications.documents.store', $application), [
                'doc_type' => 'cv',
                'file' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('application_documents', [
            'application_id' => $application->getKey(),
            'doc_type' => 'cv',
        ]);
    }

    public function test_upload_rejects_a_file_larger_than_two_megabytes(): void
    {
        Storage::fake('local');
        $applicant = $this->createApplicant('magang');
        $application = $this->makeApplicationForApplicant($applicant, $this->createOpening('magang'));

        $this->actingAs($applicant)
            ->post(route('applicant.applications.documents.store', $application), [
                'doc_type' => 'cv',
                'file' => UploadedFile::fake()->create('cv.pdf', 2049, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('application_documents', [
            'application_id' => $application->getKey(),
            'doc_type' => 'cv',
        ]);
    }

    public function test_upload_uses_a_private_uuid_filename_and_records_activity(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $applicant = $this->createApplicant('magang');
        $application = $this->makeApplicationForApplicant($applicant, $this->createOpening('magang'));

        $this->actingAs($applicant)
            ->post(route('applicant.applications.documents.store', $application), [
                'doc_type' => 'cv',
                'file' => UploadedFile::fake()->create('curriculum-vitae.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('applicant.applications.show', $application))
            ->assertSessionHas('status', 'Berkas berhasil diunggah.');

        $document = $application->documents()->where('doc_type', 'cv')->firstOrFail();
        $fileName = basename($document->file_path);

        $this->assertSame(1, preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.pdf$/i',
            $fileName,
        ));
        $this->assertTrue(Storage::disk('local')->exists($document->file_path));
        $this->assertFalse(Storage::disk('public')->exists($document->file_path));
        $this->assertDatabaseHas('activity_logs', [
            'category' => 'document',
            'action' => 'document_uploaded',
            'entity_type' => 'application_documents',
            'entity_id' => $document->getKey(),
        ]);
    }

    public function test_optional_campus_letter_can_be_uploaded_for_internship_applications_only(): void
    {
        Storage::fake('local');
        $intern = $this->createApplicant('magang');
        $internApplication = $this->makeApplicationForApplicant($intern, $this->createOpening('magang'));

        $this->actingAs($intern)
            ->post(route('applicant.applications.documents.store', $internApplication), [
                'doc_type' => 'surat_pengantar',
                'file' => UploadedFile::fake()->create('surat-pengantar.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('applicant.applications.show', $internApplication));

        $this->assertDatabaseHas('application_documents', [
            'application_id' => $internApplication->getKey(),
            'doc_type' => 'surat_pengantar',
            'original_name' => 'surat-pengantar.pdf',
        ]);

        $employee = $this->createApplicant('karyawan');
        $employeeApplication = $this->makeApplicationForApplicant($employee, $this->createOpening('kerja'));

        $this->actingAs($employee)
            ->post(route('applicant.applications.documents.store', $employeeApplication), [
                'doc_type' => 'surat_pengantar',
                'file' => UploadedFile::fake()->create('surat-pengantar.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('doc_type');

        $this->assertDatabaseMissing('application_documents', [
            'application_id' => $employeeApplication->getKey(),
            'doc_type' => 'surat_pengantar',
        ]);
    }

    public function test_submission_requires_every_document_and_leaves_the_draft_unchanged(): void
    {
        $applicant = $this->createApplicant('magang');
        $application = $this->makeApplicationForApplicant($applicant, $this->createOpening('magang'));

        $this->actingAs($applicant)
            ->post(route('applicant.applications.submit', $application))
            ->assertSessionHasErrors('documents');

        $this->assertSame('draft', $application->fresh()->status);
        $this->assertDatabaseMissing('activity_logs', [
            'category' => 'application',
            'action' => 'application_submitted',
            'entity_id' => $application->getKey(),
        ]);
        $this->assertSame(
            0,
            $application->statusHistory()->where('to_status', 'submitted')->count(),
        );
    }

    public function test_submitting_a_complete_application_updates_status_history_and_activity_log(): void
    {
        Storage::fake('local');
        $applicant = $this->createApplicant('magang');
        $application = $this->makeApplicationForApplicant($applicant, $this->createOpening('magang'));

        foreach (['cv', 'proposal_magang', 'ktp'] as $docType) {
            $path = 'applications/'.$application->getKey().'/'.Str::uuid().'.pdf';
            Storage::disk('local')->put($path, '%PDF test document');
            $application->documents()->create([
                'doc_type' => $docType,
                'file_path' => $path,
                'original_name' => $docType.'.pdf',
            ]);
        }

        $this->actingAs($applicant)
            ->post(route('applicant.applications.submit', $application))
            ->assertRedirect(route('applicant.applications.show', $application));

        $application->refresh();
        $this->assertSame('submitted', $application->status);
        $this->assertNotNull($application->submitted_at);
        $this->assertSame(
            1,
            $application->statusHistory()
                ->where('from_status', 'draft')
                ->where('to_status', 'submitted')
                ->count(),
        );
        $this->assertSame(
            1,
            ActivityLog::query()
                ->where('category', 'application')
                ->where('action', 'application_submitted')
                ->where('entity_id', $application->getKey())
                ->count(),
        );
    }

    public function test_other_applicants_cannot_view_or_download_documents_but_admin_can_download(): void
    {
        Storage::fake('local');
        $owner = $this->createApplicant('magang');
        $otherApplicant = $this->createApplicant('karyawan');
        $admin = $this->createApplicant('admin', false);
        $application = $this->makeApplicationForApplicant($owner, $this->createOpening('magang'));
        $path = 'applications/'.$application->getKey().'/private-cv.pdf';
        Storage::disk('local')->put($path, '%PDF private content');
        $document = $application->documents()->create([
            'doc_type' => 'cv',
            'file_path' => $path,
            'original_name' => 'cv.pdf',
        ]);

        $this->actingAs($otherApplicant)
            ->get(route('applicant.applications.show', $application))
            ->assertForbidden();

        $this->get(route('application-documents.download', $document))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('application-documents.download', $document))
            ->assertDownload('cv.pdf');
    }

    public function test_submitted_applications_cannot_be_changed_or_have_documents_replaced(): void
    {
        Storage::fake('local');
        $applicant = $this->createApplicant('karyawan');
        $application = $this->makeApplicationForApplicant(
            $applicant,
            $this->createOpening('kerja'),
            'submitted',
        );

        $this->actingAs($applicant)
            ->post(route('applicant.applications.documents.store', $application), [
                'doc_type' => 'cv',
                'file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    /**
     * @return array<string, string|int>
     */
    private function profilePayload(string $nik, string $phone): array
    {
        return [
            'full_name' => 'Applicant Name',
            'nik' => $nik,
            'phone' => $phone,
            'birth_place' => 'Jakarta',
            'birth_date' => '2000-01-01',
            'address' => 'Jakarta',
            'last_education' => 'S1',
        ];
    }

    private function createApplicant(string $role, bool $withCompleteProfile = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'status' => 'active'])->save();

        if (! $withCompleteProfile) {
            return $user;
        }

        $user->profile()->create([
            'full_name' => 'Applicant '.$user->getKey(),
            'nik_encrypted' => '357800'.str_pad((string) $user->getKey(), 10, '0', STR_PAD_LEFT),
            'phone_encrypted' => '0812'.str_pad((string) $user->getKey(), 6, '0', STR_PAD_LEFT).'7890',
            'birth_place' => 'Jakarta',
            'birth_date' => '2000-01-01',
            'address' => 'Jakarta',
            'last_education' => 'S1',
        ]);

        if ($role === 'magang') {
            $user->internDetail()->create([
                'university' => 'Universitas Contoh',
                'major' => 'Informatika',
                'student_id_number' => (string) $user->getKey(),
                'semester' => 6,
            ]);
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOpening(string $type, string $title = 'Applicant opening', array $attributes = []): JobOpening
    {
        return JobOpening::create(array_merge([
            'title' => $title,
            'type' => $type,
            'description' => 'Applicant test opening',
            'is_active' => true,
        ], $attributes));
    }

    private function makeApplicationForApplicant(
        User $applicant,
        JobOpening $opening,
        string $status = 'draft',
    ): Application {
        return Application::create([
            'applicant_id' => $applicant->getKey(),
            'job_opening_id' => $opening->getKey(),
            'status' => $status,
            'submitted_at' => $status === 'submitted' ? now() : null,
        ]);
    }
}
