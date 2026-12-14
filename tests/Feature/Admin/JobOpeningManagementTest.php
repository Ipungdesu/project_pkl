<?php

namespace Tests\Feature\Admin;

use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Operator\OperatorPortalTestCase;

class JobOpeningManagementTest extends OperatorPortalTestCase
{
    public function test_admin_can_create_and_view_a_job_card_with_image_and_position_count(): void
    {
        Storage::fake('public');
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
        Storage::disk('public')->assertExists($jobOpening->image_path);

        $imageUrl = Storage::disk('public')->url($jobOpening->image_path);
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
        Storage::fake('public');
        $admin = $this->createPanelUser('admin');
        $oldImagePath = 'job-openings/old-image.jpg';
        Storage::disk('public')->put($oldImagePath, 'old image');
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
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($jobOpening->image_path);

        $this->actingAs($admin)
            ->get(route('admin.jobs.edit', $jobOpening))
            ->assertOk()
            ->assertSee('Gambar lowongan')
            ->assertSee(Storage::disk('public')->url($jobOpening->image_path), false);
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
