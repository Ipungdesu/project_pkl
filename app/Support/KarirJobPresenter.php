<?php

namespace App\Support;

use App\Models\JobOpening;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;

class KarirJobPresenter
{
    /**
     * @return array{
     *     id: int,
     *     judul: string,
     *     tipe: string,
     *     deskripsi: string,
     *     kualifikasi: ?string,
     *     kuota: int,
     *     batas: ?string,
     *     batasFormatted: string,
     *     postedFormatted: string,
     *     isClosed: bool,
     *     imageUrl: ?string,
     *     detailUrl: string
     * }
     */
    public static function present(JobOpening $jobOpening): array
    {
        $deadline = $jobOpening->deadline;
        $requirements = trim((string) $jobOpening->requirements);
        $publicDisk = Storage::disk('public');
        $imageUrl = $jobOpening->image_path && $publicDisk->exists($jobOpening->image_path)
            ? $publicDisk->url($jobOpening->image_path)
            : null;

        return [
            'id' => (int) $jobOpening->getKey(),
            'judul' => $jobOpening->title,
            'tipe' => $jobOpening->type,
            'deskripsi' => $jobOpening->description,
            'kualifikasi' => $requirements === '' ? null : $requirements,
            'kuota' => (int) $jobOpening->position_count,
            'batas' => $deadline?->toDateString(),
            'batasFormatted' => $deadline ? self::formatDate($deadline) : 'Tanpa batas waktu',
            'postedFormatted' => self::formatDate($jobOpening->created_at),
            'isClosed' => $deadline !== null && $deadline->lt(today()),
            'imageUrl' => $imageUrl,
            'detailUrl' => route('lowongan.detail', ['id' => $jobOpening->getKey()]),
        ];
    }

    private static function formatDate(CarbonInterface $date): string
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $date->format('j').' '.$months[(int) $date->format('n')].' '.$date->format('Y');
    }
}
