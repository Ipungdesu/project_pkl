<?php

namespace App\Models;

use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['caption', 'image_path', 'taken_at', 'sort_order'])]
class GalleryItem extends Model
{
    protected function casts(): array
    {
        return [
            'taken_at' => 'date',
            'sort_order' => 'integer',
        ];
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => FileStorage::publicUrl($this->image_path));
    }
}
