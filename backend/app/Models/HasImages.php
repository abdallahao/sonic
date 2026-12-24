<?php

namespace App\Models;

use App\Contracts\ImageStorage;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

trait HasImages
{
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model')->orderBy('id');
    }

    public function coverBlurhash(): ?string
    {
        if (! app()->bound(ImageStorage::class)) {
            return null;
        }

        return $this->publicImages()->first()?->blurhash;
    }

    private function publicImages(): Collection
    {
        return $this->media->filter(fn ($image) => preg_match('~^images/[a-zA-Z0-9/_-]+\.webp$~D', $image->path));
    }

    public function imageUrls(): array
    {
        if (! app()->bound(ImageStorage::class)) {
            return [];
        }
        $storage = app(ImageStorage::class);

        return $this->publicImages()->map(fn ($image) => $storage->url($image->path))->values()->all();
    }
}
