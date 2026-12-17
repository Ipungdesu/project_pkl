<?php

namespace Tests\Feature\Admin;

use App\Models\JobOpening;
use App\Models\User;
use App\Support\FileStorage;
use Database\Seeders\JobOpeningSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Operator\OperatorPortalTestCase;

class JobOpeningManagementTest extends OperatorPortalTestCase
{
    public function test_admin_can_create_and_view_a_job_card_with_image_and_position_count(): void
    {
        $diskName = FileStorage::publicDiskName();
        Storage::fake($diskName);
        $admin = $this->createPanelUser('admin');
        $image = UploadedFile::fake()->image('opening.jpg', 1200, 600);

        $this->actingAs($admin)
            ->get(route('admin.jobs.create'))
            ->assertOk()
            ->assertSee('Gambar lowongan')
            ->assertSee('type="file"', false);

        $response = $this->actingAs($admin)->post(route('admin.jobs.store'), [
            'title' => 'Analis Operasional',
            'type' => 'kerja',
            'description' => 'Mendukung kegiatan operasional.',
            'requirements' => 'Teliti dan komunikatif.',
            'position_count' => 3,
            'image' => $image,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.jobs.index'));

        $jobOpening = JobOpening::query()->where('title', 'Analis Operasional')->firstOrFail();
        $this->assertSame(3, $jobOpening->position_count);
        $this->assertSame($admin->getKey(), $jobOpening->created_by);
        Storage::disk($diskName)->assertExists($jobOpening->image_path);

        $imageUrl = (string) $jobOpening->image_url;
        $this->actingAs($admin)
            ->get(route('admin.jobs.index'))
            ->assertOk()
            ->assertSee('grid-cols-1', false)
            ->assertSee('Analis Operasional')
            ->assertSee('3 posisi')
            ->assertSee($imageUrl, false);
    }

    public function test_admin_can_update_position_count_and_replace_the_job_image(): void
    {
        $diskName = FileStorage::publicDiskName();
        Storage::fake($diskName);
        $admin = $this->createPanelUser('admin');
        $oldImagePath = 'job-openings/old-image.jpg';
        Storage::disk($diskName)->put($oldImagePath, 'old image');
        $jobOpening = JobOpening::create([
            'created_by' => $admin->getKey(),
            'title' => 'Asisten Administrasi',
            'type' => 'magang',
            'description' => 'Mendukung tim administrasi.',
            'image_path' => $oldImagePath,
            'position_count' => 1,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.jobs.update', $jobOpening), [
            'title' => $jobOpening->title,
            'type' => $jobOpening->type,
            'description' => $jobOpening->description,
            'position_count' => 4,
            'image' => UploadedFile::fake()->image('replacement.webp', 1000, 600),
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.jobs.index'));

        $jobOpening->refresh();
        $this->assertSame(4, $jobOpening->position_count);
        $this->assertNotSame($oldImagePath, $jobOpening->image_path);
        Storage::disk($diskName)->assertMissing($oldImagePath);
        Storage::disk($diskName)->assertExists($jobOpening->image_path);

        $this->actingAs($admin)
            ->get(route('admin.jobs.edit', $jobOpening))
            ->assertOk()
            ->assertSee('Gambar lowongan')
            ->assertSee((string) $jobOpening->image_url, false);
    }

    public function test_shared_public_disk_image_urls_render_across_admin_and_career_pages_and_refresh_cache_on_update(): void
    {
        $sharedPublicUrl = 'https://shared-storage.example.test/storage/v1/object/public/EWF_Career';
        Config::set('filesystems.app_public_disk', 'app_public');
        Config::set('karir.cache_ttl_seconds', 30);

        Storage::fake('public', ['url' => 'http://localhost:8000/storage']);
        Storage::fake('app_public', ['url' => $sharedPublicUrl]);

        $admin = $this->createPanelUser('admin');

        $this->actingAs($admin)->post(route('admin.jobs.store'), [
            'title' => 'Staff Customer Service',
            'type' => 'kerja',
            'description' => 'Melayani nasabah dengan ramah.',
            'requirements' => "Hard Skill:\n- Menguasai Microsoft Office\n\nSoft Skill:\n- Komunikatif dan bertanggung jawab",
            'position_count' => 2,
            'image' => UploadedFile::fake()->image('cs-first.jpg', 1200, 600),
            'is_active' => true,
        ])->assertRedirect(route('admin.jobs.index'));

        $jobOpening = JobOpening::query()->where('title', 'Staff Customer Service')->firstOrFail();
        $firstUrl = $sharedPublicUrl.'/'.$jobOpening->image_path;

        $this->assertSame($firstUrl, $jobOpening->image_url);
        Storage::disk('app_public')->assertExists($jobOpening->image_path);
        Storage::disk('public')->assertMissing($jobOpening->image_path);

        $this->actingAs($admin)
            ->get(route('admin.jobs.index'))
            ->assertOk()
            ->assertSee($firstUrl, false)
            ->assertDontSee('http://localhost:8000/storage/'.$jobOpening->image_path, false);

        $this->actingAs($admin)
            ->get(route('admin.jobs.edit', $jobOpening))
            ->assertOk()
            ->assertSee($firstUrl, false);

        $this->get(route('karir'))
            ->assertOk()
            ->assertSee($firstUrl, false);

        $this->get(route('lowongan.detail', ['id' => $jobOpening->getKey()]))
            ->assertOk()
            ->assertSee($firstUrl, false)
            ->assertSee('Komunikatif dan bertanggung jawab');

        // Replace image and verify cached career catalog + detail immediately reflect the new shared URL.
        $this->actingAs($admin)->put(route('admin.jobs.update', $jobOpening), [
            'title' => $jobOpening->title,
            'type' => $jobOpening->type,
            'description' => $jobOpening->description,
            'requirements' => $jobOpening->requirements,
            'position_count' => $jobOpening->position_count,
            'image' => UploadedFile::fake()->image('cs-second.png', 1200, 600),
            'is_active' => true,
        ])->assertRedirect(route('admin.jobs.index'));

        $jobOpening->refresh();
        $secondUrl = $sharedPublicUrl.'/'.$jobOpening->image_path;

        $this->assertNotSame($firstUrl, $secondUrl);

        $this->get(route('karir'))
            ->assertOk()
            ->assertSee($secondUrl, false)
            ->assertDontSee($firstUrl, false);

        $this->get(route('lowongan.detail', ['id' => $jobOpening->getKey()]))
            ->assertOk()
            ->assertSee($secondUrl, false)
            ->assertDontSee($firstUrl, false);
    }

    public function test_job_opening_seeder_populates_hard_and_soft_skill_requirements_and_backfills_placeholders(): void
    {
        $admin = $this->createPanelUser('admin');
        $admin->forceFill(['email' => 'admin1@ewf.test'])->save();

        (new JobOpeningSeeder)->run();

        $customerService = JobOpening::query()->where('title', 'Staff Customer Service')->firstOrFail();
        $this->assertStringContainsString('Hard Skill:', (string) $customerService->requirements);
        $this->assertStringContainsString('Soft Skill:', (string) $customerService->requirements);
        $this->assertStringContainsString('Komunikatif', (string) $customerService->requirements);
        $this->assertStringContainsString('Bertanggung jawab', (string) $customerService->requirements);

        // Simulate existing placeholder and custom records, then re-run seeder.
        $placeholderJob = JobOpening::create([
            'created_by' => $admin->getKey(),
            'title' => 'Staff Customer Care',
            'type' => 'kerja',
            'description' => '[Deskripsi pekerjaan Staff Customer Care]',
            'requirements' => "[Persyaratan 1]\n[Persyaratan 2]",
            'position_count' => 1,
            'is_active' => true,
        ]);

        $customJob = JobOpening::create([
            'created_by' => $admin->getKey(),
            'title' => 'Analis Khusus',
            'type' => 'kerja',
            'description' => 'Deskripsi kustom admin.',
            'requirements' => 'Persyaratan kustom admin.',
            'position_count' => 1,
            'is_active' => true,
        ]);

        $countBeforeRerun = JobOpening::query()->count();
        (new JobOpeningSeeder)->run();

        $this->assertSame($countBeforeRerun, JobOpening::query()->count());

        $placeholderJob->refresh();
        $this->assertStringContainsString('Hard Skill:', (string) $placeholderJob->requirements);
        $this->assertStringContainsString('Soft Skill:', (string) $placeholderJob->requirements);
        $this->assertStringNotContainsString('[Deskripsi pekerjaan', (string) $placeholderJob->description);

        $customJob->refresh();
        $this->assertSame('Deskripsi kustom admin.', $customJob->description);
        $this->assertSame('Persyaratan kustom admin.', $customJob->requirements);
    }

    public function test_invalid_position_count_and_non_image_upload_are_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->createPanelUser('admin');

        $this->actingAs($admin)->post(route('admin.jobs.store'), [
            'title' => 'Lowongan Tidak Valid',
            'type' => 'kerja',
            'description' => 'Deskripsi lowongan.',
            'position_count' => 0,
            'image' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors(['position_count', 'image']);

        $this->assertDatabaseCount('job_openings', 0);
    }

    private function createPanelUser(string $role): User
    {
        return User::forceCreate([
            'name' => ucfirst($role).' User',
            'email' => $role.'-jobs@example.test',
            'email_verified_at' => now(),
            'password' => 'test-password',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
