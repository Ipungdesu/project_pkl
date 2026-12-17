<?php

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Throwable;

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

    public static function publicDisk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::publicDiskName());

        return $disk;
    }

    public static function privateDisk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::privateDiskName());

        return $disk;
    }

    public static function resolvePrivateDisk(?string $path): ?FilesystemAdapter
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $normalized = ltrim(trim($path), '/');

        if ($normalized === '') {
            return null;
        }

        $diskNames = array_values(array_unique([
            self::privateDiskName(),
            'local',
        ]));

        foreach ($diskNames as $diskName) {
            try {
                /** @var FilesystemAdapter $disk */
                $disk = Storage::disk($diskName);

                if ($disk->fileExists($normalized)) {
                    return $disk;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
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
