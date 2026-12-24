<?php

namespace App\Contracts;

interface ImageStorage
{
    /** Return the stored object key, never a public or signed URL. */
    public function storeWebp(string $objectKey, string $bytes): string;

    public function url(string $objectKey): string;
}
