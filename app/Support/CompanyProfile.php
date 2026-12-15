<?php

namespace App\Support;

/**
 * Akses terpusat ke profil perusahaan untuk kop surat dokumen resmi.
 */
class CompanyProfile
{
    /**
     * Field yang wajib terisi sebelum dokumen boleh diterbitkan.
     *
     * @var list<string>
     */
    public const REQUIRED_FIELDS = [
        'name',
        'branch',
        'address',
        'phone',
        'email',
        'letter_city',
        'signatory_name',
        'signatory_title',
    ];

    /**
     * @return array{name: string, branch: string, address: string, phone: string, email: string, letter_city: string, signatory_name: string, signatory_title: string}
     */
    public static function all(): array
    {
        $profile = [];

        foreach (self::REQUIRED_FIELDS as $field) {
            $profile[$field] = trim((string) config("company.{$field}", ''));
        }

        /** @var array{name: string, branch: string, address: string, phone: string, email: string, letter_city: string, signatory_name: string, signatory_title: string} $profile */
        return $profile;
    }

    public static function get(string $field): string
    {
        return self::all()[$field] ?? '';
    }

    public static function isComplete(): bool
    {
        return self::missingFields() === [];
    }

    /**
     * @return list<string>
     */
    public static function missingFields(): array
    {
        return array_values(array_keys(array_filter(
            self::all(),
            fn (string $value): bool => $value === '',
        )));
    }
}
