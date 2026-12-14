<?php

namespace Tests\Feature;

use App\Support\FileStorage;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileStorageHelperTest extends TestCase
{
    public function test_supabase_s3_disks_are_configured_with_required_options(): void
    {
        $publicConfig = config('filesystems.disks.app_public');
        $privateConfig = config('filesystems.disks.app_private');

        $this->assertSame('s3', $publicConfig['driver']);
        $this->assertTrue($publicConfig['use_path_style_endpoint']);
        $this->assertTrue($publicConfig['throw']);
        $this->assertSame('public', $publicConfig['visibility']);

        $this->assertSame('s3', $privateConfig['driver']);
        $this->assertTrue($privateConfig['use_path_style_endpoint']);
        $this->assertTrue($privateConfig['throw']);
        $this->assertSame('private', $privateConfig['visibility']);
    }

    public function test_logical_disks_default_to_local_public_and_local(): void
    {
        Config::set('filesystems.app_public_disk', '');
        Config::set('filesystems.app_private_disk', '');

        $this->assertSame('public', FileStorage::publicDiskName());
        $this->assertSame('local', FileStorage::privateDiskName());
    }

    public function test_public_url_returns_null_for_empty_or_whitespace_paths(): void
    {
        $this->assertNull(FileStorage::publicUrl(null));
        $this->assertNull(FileStorage::publicUrl(''));
        $this->assertNull(FileStorage::publicUrl('   '));
    }

    public function test_public_url_uses_configured_public_disk_without_checking_remote_existence(): void
    {
        Config::set('filesystems.app_public_disk', 'app_public');
        Storage::fake('app_public', [
            'url' => 'https://project-ref.supabase.co/storage/v1/object/public/ewf-public',
        ]);

        $url = FileStorage::publicUrl('job-openings/sample.jpg');

        $this->assertSame(
            'https://project-ref.supabase.co/storage/v1/object/public/ewf-public/job-openings/sample.jpg',
            $url,
        );
    }

    public function test_public_url_returns_local_storage_url_when_default_public_disk_is_active(): void
    {
        Config::set('filesystems.app_public_disk', 'public');
        Storage::fake('public', [
            'url' => 'http://localhost:8000/storage',
        ]);

        $this->assertSame(
            'http://localhost:8000/storage/job-openings/banner.png',
            FileStorage::publicUrl('/job-openings/banner.png'),
        );
    }
}
