<?php

namespace Tests\Feature;

use App\Contracts\ImageStorage;
use App\Services\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use BuildsCatalog, RefreshDatabase;

    public function test_webp_storage_uses_an_opaque_key_and_a_blurhash(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('Requires GD with WebP support.');
        }
        $this->seedCatalog();
        $admin = $this->createBuyer();
        $admin->assignRole('Admin');
        $product = $this->createProduct($this->createVendor());
        $disk = $this->createMock(ImageStorage::class);
        $disk->expects($this->once())->method('storeWebp')->willReturnCallback(function ($key, $bytes) {
            $this->assertMatchesRegularExpression('~^images/[a-f0-9-]{36}\.webp$~', $key);
            $this->assertSame('image/webp', getimagesizefromstring($bytes)['mime']);

            return $key;
        });
        $this->app->instance(ImageStorage::class, $disk);
        $media = app(MediaService::class)->attachProduct($admin, $product, UploadedFile::fake()->image('photo.png', 24, 12));
        $this->assertSame('K00000fQfQfQfQfQfQfQfQ', $media->blurhash);
        $this->assertSame($media->blurhash, $product->coverBlurhash());
    }

    public function test_invalid_bytes_are_rejected_before_storage(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('Requires GD with WebP support.');
        }
        $this->seedCatalog();
        $user = $this->createBuyer();
        $user->assignRole('Admin');
        $disk = $this->createMock(ImageStorage::class);
        $disk->expects($this->never())->method('storeWebp');
        $this->app->instance(ImageStorage::class, $disk);
        $product = $this->createProduct($this->createVendor());
        $this->expectException(ValidationException::class);
        app(MediaService::class)->attachProduct($user, $product, UploadedFile::fake()->createWithContent('photo.jpg', 'invalid'));
    }

    public function test_foreign_product_is_hidden_even_when_no_storage_is_configured(): void
    {
        $this->seedCatalog();
        $buyer = $this->createBuyer();
        $product = $this->createProduct($this->createVendor());
        $this->expectException(NotFoundHttpException::class);
        app(MediaService::class)->attachProduct($buyer, $product, UploadedFile::fake()->create('invalid.png'));
    }
}
