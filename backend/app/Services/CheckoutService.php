<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly PricingService $pricing,
    ) {}

    /**
     * @return array{order: array<string, mixed>, replayed: bool}
     */
    public function checkout(
        User $user,
        int $addressBookId,
        string $idempotencyKey,
        ?string $couponCode = null,
        ?int $offerId = null,
    ): array {
        $couponCode = $couponCode !== null ? trim($couponCode) : null;
        $couponCode = $couponCode === '' ? null : $couponCode;

        return DB::transaction(function () use ($user, $addressBookId, $idempotencyKey, $couponCode, $offerId): array {
            // Locking the buyer serializes checkout per buyer so idempotency and stock stay consistent.
            DB::table('um_users')->where('id', $user->id)->lockForUpdate()->first();

            $existing = Order::query()
                ->where('buyer_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)->lockForUpdate()
                ->first();

            if ($existing) {
                return ['order' => $this->present($existing), 'replayed' => true];
            }

            $cart = DB::table('pm_carts')
                ->where('buyer_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                throw ValidationException::withMessages([
                    'cart' => ['Add an item to your cart before checking out.'],
                ]);
            }

            $variationIds = DB::table('pm_cart_items')
                ->where('cart_id', $cart->id)
                ->lockForUpdate()->pluck('variation_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if ($variationIds !== []) {
                DB::table('pm_product_variations')
                    ->whereIn('id', $variationIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id']);
            }

            // Lock the discount row so usage caps cannot be exceeded by concurrent checkouts.
            $coupon = null;
            if ($couponCode !== null) {
                $coupon = DB::table('vn_coupons')
                    ->where('vendor_id', $cart->vendor_id)
                    ->where('code', $couponCode)
                    ->lockForUpdate()
                    ->first(['id']);
            }

            $offer = null;
            if ($offerId !== null) {
                $offer = DB::table('vn_offers')
                    ->where('vendor_id', $cart->vendor_id)
                    ->where('id', $offerId)
                    ->lockForUpdate()
                    ->first(['id']);
            }

            $address = Address::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()->find($addressBookId);

            if (! $address) {
                throw ValidationException::withMessages([
                    'address_book_id' => ['The selected address is not available.'],
                ]);
            }

            $quote = $this->pricing->quote($user, $couponCode, $offerId, $addressBookId);

            $statusId = (int) DB::table('pm_order_status')
                ->where('code', 'pending_payment')
                ->value('id');

            $order = Order::create([
                'buyer_id' => $user->id,
                'seller_id' => $quote['vendor_id'],
                'driver_id' => null,
                'address_book_id' => $address->id,
                // Snapshot the address location so later address edits do not rewrite order history.
                'location' => $address->location,
                // total is the items subtotal; after_discount is the final payable amount.
                'total' => $quote['subtotal'],
                'delivery_fee' => $quote['delivery_fee'],
                'after_discount' => $quote['total'],
                'last_status' => $statusId,
                'checkout_status' => 'pending',
                'expires_at' => now()->addMinutes(max(1, config('sonic.pending_minutes'))),
                'idempotency_key' => $idempotencyKey,
                'order_driver_reach_time' => null,
            ]);

            foreach ($quote['items'] as $item) {
                OrderDetail::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'variation_id' => $item['variation_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['line_total'],
                ]);

                $affected = DB::table('pm_product_variations')
                    ->where('id', $item['variation_id'])
                    ->where('quantity', '>=', $item['quantity'])
                    ->decrement('quantity', $item['quantity'], ['updated_at' => now()]);

                if ($affected !== 1) {
                    throw ValidationException::withMessages([
                        'quantity' => ['The requested quantity exceeds available stock.'],
                    ]);
                }
            }

            if ($couponCode !== null) {
                DB::table('um_user_coupons')->insert([
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'coupon_id' => $coupon->id,
                    'value' => $quote['discount'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($offerId !== null) {
                foreach ($this->allocateOfferUsage($offer->id, $quote['items'], $quote['discount']) as $productId => $value) {
                    DB::table('um_user_offers')->insert([
                        'user_id' => $user->id,
                        'order_id' => $order->id,
                        'offer_id' => $offer->id,
                        'product_id' => $productId,
                        'value' => $value,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // A completed checkout consumes the cart so the buyer starts fresh.
            DB::table('pm_cart_items')->where('cart_id', $cart->id)->delete();
            DB::table('pm_carts')->where('id', $cart->id)->delete();

            return ['order' => $this->present($order), 'replayed' => false];
        });
    }

    /**
     * Split the offer discount once per eligible product, in proportional cents with an exact sum.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, string>
     */
    private function allocateOfferUsage(int $offerId, array $items, string $discount): array
    {
        $eligibleProductIds = DB::table('vn_offers_products')
            ->where('offer_id', $offerId)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $productCents = [];
        foreach ($items as $item) {
            $productId = (int) $item['product_id'];

            // An empty pivot targets every product; otherwise excluded products earn nothing.
            if ($eligibleProductIds !== [] && ! in_array($productId, $eligibleProductIds, true)) {
                continue;
            }

            // Multiple cart lines for the same product share one usage row.
            $productCents[$productId] = ($productCents[$productId] ?? 0) + $this->toCents((string) $item['line_total']);
        }

        ksort($productCents);

        if ($productCents === []) {
            return [];
        }

        $eligibleCents = array_sum($productCents);
        $discountCents = $this->toCents($discount);

        if ($eligibleCents <= 0) {
            return array_map(fn (): string => $this->fromCents(0), $productCents);
        }

        $allocated = [];
        $remainders = [];
        foreach ($productCents as $productId => $cents) {
            $numerator = $discountCents * $cents;
            $allocated[$productId] = intdiv($numerator, $eligibleCents);
            $remainders[$productId] = $numerator % $eligibleCents;
        }

        // Largest-remainder distribution keeps the usage sum equal to the quoted discount.
        $remaining = $discountCents - array_sum($allocated);
        if ($remaining > 0) {
            $order = array_keys($productCents);
            usort($order, function (int $a, int $b) use ($remainders): int {
                return ($remainders[$b] <=> $remainders[$a]) ?: ($a <=> $b);
            });

            for ($i = 0; $i < $remaining; $i++) {
                $allocated[$order[$i % count($order)]]++;
            }
        }

        return array_map(fn (int $cents): string => $this->fromCents($cents), $allocated);
    }

    private function toCents(string $amount): int
    {
        return Money::cents($amount);
    }

    private function fromCents(int $cents): string
    {
        return Money::format($cents);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Order $order): array
    {
        $order->loadMissing('details');

        return [
            'id' => (int) $order->id,
            'buyer_id' => (int) $order->buyer_id,
            'seller_id' => (int) $order->seller_id,
            'address_book_id' => (int) $order->address_book_id,
            'location' => $order->location,
            'total' => $order->total,
            'delivery_fee' => $order->delivery_fee,
            'after_discount' => $order->after_discount,
            'last_status' => (int) $order->last_status,
            'checkout_status' => $order->checkout_status,
            'expires_at' => $order->expires_at?->toISOString(),
            'cancelled_at' => $order->cancelled_at?->toISOString(),
            'cancellation_reason' => $order->cancellation_reason,
            'idempotency_key' => $order->idempotency_key,
            'details' => $order->details->map(fn (OrderDetail $detail): array => [
                'id' => (int) $detail->id,
                'product_id' => (int) $detail->product_id,
                'variation_id' => (int) $detail->variation_id,
                'quantity' => (int) $detail->quantity,
                'price' => $detail->price,
                'total' => $detail->total,
            ])->values()->all(),
        ];
    }
}
