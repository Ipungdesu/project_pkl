<?php

namespace App\Models;

use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'subtitle', 'image_path', 'link_url', 'sort_order', 'is_active'])]
class CarouselSlide extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => FileStorage::publicUrl($this->image_path));
    }
}
