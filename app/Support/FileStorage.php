<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

class FileStorage
{
    public static function publicDiskName(): string
    {
        $disk = trim((string) config('filesystems.app_public_disk', 'public'));

        return $disk !== '' ? $disk : 'public';
    }

    public static function privateDiskName(): string
    {
        $disk = trim((string) config('filesystems.app_private_disk', 'local'));

        return $disk !== '' ? $disk : 'local';
    }

    public static function publicDisk(): Filesystem
    {
        return Storage::disk(self::publicDiskName());
    }

    public static function privateDisk(): Filesystem
    {
        return Storage::disk(self::privateDiskName());
    }

    public static function publicUrl(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $normalized = ltrim($trimmed, '/');
        $diskName = self::publicDiskName();
        $disk = Storage::disk($diskName);

        if ($disk instanceof FilesystemAdapter) {
            return $disk->url($normalized);
        }

        return Storage::disk('public')->url($normalized);
    }
}
