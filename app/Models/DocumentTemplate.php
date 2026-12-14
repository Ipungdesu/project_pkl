<?php

namespace App\Models;

use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'name', 'html_template', 'is_active'])]
class DocumentTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function issuedDocuments(): HasMany
    {
        return $this->hasMany(IssuedDocument::class, 'template_id');
    }

    /**
     * Decode konfigurasi template berbasis JSON (background, ttd, kota).
     *
     * @return array<string, mixed>
     */
    public function config(): array
    {
        $decoded = json_decode((string) $this->html_template, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function backgroundUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $path = $this->config()['background_path'] ?? null;

            return is_string($path) ? FileStorage::publicUrl($path) : null;
        });
    }

    protected function signatureUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $path = $this->config()['signature_path'] ?? null;

            return is_string($path) ? FileStorage::publicUrl($path) : null;
        });
    }
}
