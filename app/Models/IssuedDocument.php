<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'placement_id',
    'template_id',
    'issued_by',
    'type',
    'doc_number',
    'status',
    'file_path',
    'requested_at',
    'issued_at',
    'release_at',
    'data_snapshot',
    'revoked_at',
    'revoked_by',
    'revocation_reason',
])]
class IssuedDocument extends Model
{
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'issued_at' => 'datetime',
            'release_at' => 'datetime',
            'data_snapshot' => 'array',
            'revoked_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(InternPlacement::class, 'placement_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'template_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    protected function displayStatus(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->status === 'revoked' || $this->revoked_at !== null) {
                return 'revoked';
            }

            if ($this->status === 'issued') {
                if ($this->release_at !== null && $this->release_at->isFuture()) {
                    return 'scheduled';
                }

                return 'issued';
            }

            return 'requested';
        });
    }

    public function scopeVisibleToIntern(Builder $query): Builder
    {
        return $query->where('status', 'issued')
            ->whereNull('revoked_at')
            ->where(function (Builder $subQuery): void {
                $subQuery->whereNull('release_at')
                    ->orWhere('release_at', '<=', now());
            });
    }

    public function isVisibleToIntern(): bool
    {
        return $this->status === 'issued'
            && $this->revoked_at === null
            && ($this->release_at === null || $this->release_at->lessThanOrEqualTo(now()));
    }

    public function isEditable(): bool
    {
        return $this->status === 'requested' && $this->revoked_at === null;
    }
}
