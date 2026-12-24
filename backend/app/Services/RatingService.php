<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RatingService
{
    public function ensureDelivered(Order $record): void
    {
        $deliveredId = (int) DB::table('pm_order_status')->where('code', 'delivered')->value('id');

        if ((int) $record->last_status !== $deliveredId) {
            throw ValidationException::withMessages([
                'order' => ['Only delivered orders can be rated.'],
            ]);
        }
    }

    public function rate(Order $record, int $userId, array $data): int
    {
        $duplicate = DB::table('um_ratings')
            ->where('user_id', $userId)
            ->where('order_id', $record->id)
            ->where('product_id', $data['product_id'])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'product_id' => ['This product was already rated for this order.'],
            ]);
        }

        try {
            $id = DB::transaction(function () use ($record, $userId, $data) {
                DB::table('pm_products')->where('id', $data['product_id'])->lockForUpdate()->first();
                $id = DB::table('um_ratings')->insertGetId([
                    'user_id' => $userId,
                    'product_id' => $data['product_id'],
                    'order_id' => $record->id,
                    'rating' => (string) $data['rating'],
                    'feedback' => $data['feedback'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $ratings = DB::table('um_ratings')->where('product_id', $data['product_id']);
                DB::table('pm_products')->where('id', $data['product_id'])->update([
                    'number_of_raters' => $ratings->count(), 'percentage_of_rating' => round((float) $ratings->avg('rating') * 20, 2),
                ]);

                return $id;
            });
        } catch (UniqueConstraintViolationException) {
            // The unique index catches concurrent duplicates that pass the check above.
            throw ValidationException::withMessages([
                'product_id' => ['This product was already rated for this order.'],
            ]);
        }

        return $id;
    }
}
