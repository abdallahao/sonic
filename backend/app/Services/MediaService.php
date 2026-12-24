<?php

namespace App\Services;

use App\Contracts\ImageStorage;
use App\Models\Media;
use App\Models\Product;
use App\Models\User;
use App\Support\BlurHash;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MediaService
{
    public function attachProduct(User $actor, Product $product, UploadedFile $file): Media
    {
        abort_unless(Gate::forUser($actor)->allows('update', $product), 404);

        return $product->media()->create($this->storeImage($file));
    }

    public function storeImage(UploadedFile $file): array
    {
        abort_unless(app()->bound(ImageStorage::class) && function_exists('imagewebp'), 503);
        if (! $file->isValid() || $file->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['image' => ['Invalid image or size.']]);
        }
        $bytes = $file->get();
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            || $info[0] * $info[1] > 8000000 || max($info[0], $info[1]) > 5000
            || ! ($image = @imagecreatefromstring($bytes))) {
            throw ValidationException::withMessages(['image' => ['Invalid image format or dimensions.']]);
        }
        imagepalettetotruecolor($image);
        ob_start();
        try {
            $ok = imagewebp($image, null, 82);
            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        abort_unless($ok && $encoded && substr($encoded, 8, 4) === 'WEBP', 500);
        $key = 'images/'.Str::uuid().'.webp';
        $hash = BlurHash::encode($image);
        abort_unless(app(ImageStorage::class)->storeWebp($key, $encoded) === $key, 502);

        return ['path' => $key, 'mime_type' => 'image/webp', 'blurhash' => $hash];
    }
}
