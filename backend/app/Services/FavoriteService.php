<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class FavoriteService
{
    public function add(int $userId, int $product): int
    {
        return DB::table('um_favorites')->insertOrIgnore([
            'user_id' => $userId,
            'product_id' => $product,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function remove(int $userId, int $product): void
    {
        DB::table('um_favorites')
            ->where('user_id', $userId)
            ->where('product_id', $product)
            ->delete();
    }
}
