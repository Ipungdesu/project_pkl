<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Models\PostgresFeatureTestCase;

class SettingTest extends PostgresFeatureTestCase
{
    public function test_settings_page_displays_clean_account_sections_without_removed_widgets(): void
    {
        $admin = $this->createPanelUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertSee('Pengaturan Akun')
            ->assertSee('Unggah Foto')
            ->assertSee('Informasi Profil')
            ->assertSee('Ubah Kata Sandi')
            ->assertDontSee('Preferensi Notifikasi')
            ->assertDontSee('Bahasa Antarmuka Sistem')
            ->assertDontSee('Sesi Login Aktif')
            ->assertDontSee('Keluar Dari Semua Perangkat Lain');
    }

    public function test_admin_can_upload_replace_and_remove_profile_avatar(): void
    {
        $diskName = FileStorage::publicDiskName();
        Storage::fake($diskName);
        $admin = $this->createPanelUser('admin');

        $firstFile = UploadedFile::fake()->image('avatar-1.jpg', 400, 400);

        $this->actingAs($admin)
            ->from(route('admin.pengaturan.index'))
            ->put(route('admin.pengaturan.avatar.update'), [
                'avatar' => $firstFile,
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('success');

        $admin->refresh();
        $firstPath = $admin->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk($diskName)->assertExists($firstPath);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'category' => 'security',
            'action' => 'avatar_updated',
            'entity_type' => 'users',
            'entity_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertSee($admin->avatarUrl(), false)
            ->assertSee('Hapus Foto');

        $secondFile = UploadedFile::fake()->image('avatar-2.png', 400, 400);

        $this->actingAs($admin)
            ->from(route('admin.pengaturan.index'))
            ->put(route('admin.pengaturan.avatar.update'), [
                'avatar' => $secondFile,
            ])
            ->assertRedirect(route('admin.pengaturan.index'));

        $admin->refresh();
        $secondPath = $admin->avatar_path;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk($diskName)->assertMissing($firstPath);
        Storage::disk($diskName)->assertExists($secondPath);

        $this->actingAs($admin)
            ->from(route('admin.pengaturan.index'))
            ->delete(route('admin.pengaturan.avatar.destroy'))
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertNull($admin->avatar_path);
        Storage::disk($diskName)->assertMissing($secondPath);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'category' => 'security',
            'action' => 'avatar_removed',
            'entity_type' => 'users',
            'entity_id' => $admin->id,
        ]);
    }

    public function test_avatar_upload_validates_file_type_and_size(): void
    {
        Storage::fake(FileStorage::publicDiskName());
        $admin = $this->createPanelUser('admin');

        $this->actingAs($admin)
            ->from(route('admin.pengaturan.index'))
            ->put(route('admin.pengaturan.avatar.update'), [
                'avatar' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHasErrors('avatar');

        $this->actingAs($admin)
            ->from(route('admin.pengaturan.index'))
            ->put(route('admin.pengaturan.avatar.update'), [
                'avatar' => UploadedFile::fake()->image('oversized.jpg')->size(3072),
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHasErrors('avatar');

        $this->assertNull($admin->fresh()->avatar_path);
    }

    public function test_non_panel_user_cannot_upload_or_delete_admin_avatar(): void
    {
        Storage::fake(FileStorage::publicDiskName());
        $applicant = $this->userWithRole('magang');
        $applicant->forceFill(['status' => 'active'])->save();

        $this->actingAs($applicant)
            ->put(route('admin.pengaturan.avatar.update'), [
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
            ])
            ->assertForbidden();

        $this->actingAs($applicant)
            ->delete(route('admin.pengaturan.avatar.destroy'))
            ->assertForbidden();
    }

    private function createPanelUser(string $role): User
    {
        $user = $this->userWithRole($role);
        $user->forceFill(['status' => 'active'])->save();

        return $user;
    }
}
