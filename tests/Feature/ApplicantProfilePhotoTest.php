<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Models\PostgresFeatureTestCase;

class ApplicantProfilePhotoTest extends PostgresFeatureTestCase
{
    private const FAKE_PUBLIC_URL = 'https://demo-project.supabase.co/storage/v1/object/public/ewf-public';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('filesystems.app_public_disk', 'app_public');
        Storage::fake('app_public', ['url' => self::FAKE_PUBLIC_URL]);
    }

    public function test_applicant_can_upload_replace_and_delete_profile_photo(): void
    {
        $user = $this->applicant();

        $firstPhoto = UploadedFile::fake()->image('avatar-1.jpg', 400, 400);

        $uploadResponse = $this->actingAs($user)
            ->post(route('applicant.profile.photo.update'), [
                'photo' => $firstPhoto,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'uploaded');

        $profile = $user->fresh()->profile;
        $this->assertNotNull($profile);
        $firstPath = (string) $profile->photo_path;

        $this->assertNotSame('', $firstPath);
        Storage::disk('app_public')->assertExists($firstPath);
        $uploadResponse->assertJsonPath('photoUrl', self::FAKE_PUBLIC_URL.'/'.$firstPath);

        $this->getJson(route('applicant.profile.career-data.read'))
            ->assertOk()
            ->assertJsonPath('profile.avatar', self::FAKE_PUBLIC_URL.'/'.$firstPath);

        $homeHtml = (string) $this->get(route('beranda'))->assertOk()->getContent();
        $this->assertStringContainsString('EWF_CAREER_AUTH_USER', $homeHtml);
        $this->assertStringContainsString(basename($firstPath), $homeHtml);

        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->getKey())
            ->where('category', 'application')
            ->where('action', 'profile_photo_updated')
            ->count());

        $secondPhoto = UploadedFile::fake()->image('avatar-2.png', 400, 400);

        $this->post(route('applicant.profile.photo.update'), [
            'photo' => $secondPhoto,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'uploaded');

        $secondPath = (string) $user->fresh()->profile?->photo_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('app_public')->assertMissing($firstPath);
        Storage::disk('app_public')->assertExists($secondPath);

        $this->deleteJson(route('applicant.profile.photo.destroy'))
            ->assertOk()
            ->assertExactJson([
                'status' => 'deleted',
                'photoUrl' => null,
            ]);

        $this->assertNull($user->fresh()->profile?->photo_path);
        Storage::disk('app_public')->assertMissing($secondPath);

        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->getKey())
            ->where('category', 'application')
            ->where('action', 'profile_photo_removed')
            ->count());
    }

    public function test_applicant_profile_photo_rejects_invalid_file_or_oversized_image(): void
    {
        $user = $this->applicant();

        $this->actingAs($user)
            ->postJson(route('applicant.profile.photo.update'), [
                'photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photo');

        $this->actingAs($user)
            ->postJson(route('applicant.profile.photo.update'), [
                'photo' => UploadedFile::fake()->image('huge.jpg', 1000, 1000)->size(2500),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photo');
    }

    public function test_admin_cannot_use_applicant_profile_photo_endpoints(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->postJson(route('applicant.profile.photo.update'), [
                'photo' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->deleteJson(route('applicant.profile.photo.destroy'))
            ->assertForbidden();
    }

    private function applicant(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => null,
            'status' => 'active',
        ])->save();

        return $user;
    }
}
