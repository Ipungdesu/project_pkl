<?php

namespace App\Models;

use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

#[Fillable([
    'user_id',
    'full_name',
    'nik_encrypted',
    'phone_encrypted',
    'birth_place',
    'birth_date',
    'address',
    'last_education',
    'photo_path',
    'career_data',
])]
#[Hidden(['nik_encrypted', 'nik_hash', 'phone_encrypted', 'career_data'])]
class Profile extends Model
{
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    protected function nikEncrypted(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value === null ? null : Crypt::decryptString($value),
            set: fn (?string $value): array => $value === null
                ? ['nik_encrypted' => null, 'nik_hash' => null]
                : [
                    'nik_encrypted' => Crypt::encryptString($value),
                    'nik_hash' => hash_hmac('sha256', $value, config('app.key')),
                ],
        );
    }

    protected function phoneEncrypted(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value === null ? null : Crypt::decryptString($value),
            set: fn (?string $value): ?string => $value === null ? null : Crypt::encryptString($value),
        );
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => FileStorage::publicUrl($this->photo_path));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function careerProfileData(): array
    {
        if (! filled($this->career_data)) {
            return [];
        }

        return json_decode(Crypt::decryptString($this->career_data), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeCareerProfileData(array $data): void
    {
        $this->forceFill([
            'career_data' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
        ])->save();
    }

    public function maskedNik(): ?string
    {
        return $this->maskSensitiveValue($this->nik_encrypted);
    }

    public function maskedPhone(): ?string
    {
        return $this->maskSensitiveValue($this->phone_encrypted);
    }

    private function maskSensitiveValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $length = mb_strlen($value);

        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return mb_substr($value, 0, 4)
            .str_repeat('*', $length - 8)
            .mb_substr($value, -4);
    }
}
