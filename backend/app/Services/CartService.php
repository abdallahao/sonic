<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * @return array<string, mixed>
     */
    public function clear(int $buyerId): array
    {
        return DB::transaction(function () use ($buyerId) {
            DB::table('um_users')->where('id', $buyerId)->lockForUpdate()->first();
            $cart = DB::table('pm_carts')->where('buyer_id', $buyerId)->lockForUpdate()->first();
            if ($cart) {
                DB::table('pm_cart_items')->where('cart_id', $cart->id)->delete();
                DB::table('pm_carts')->where('id', $cart->id)->delete();
            }

            return $this->present($buyerId);
        });
    }

    public function merge(int $buyerId, array $items): array
    {
        return DB::transaction(function () use ($buyerId, $items) {
            DB::table('um_users')->where('id', $buyerId)->lockForUpdate()->first();
            foreach ($items as $line) {
                $this->addItem($buyerId, $line['variation_id'], $line['quantity']);
            }

            return $this->present($buyerId);
        });
    }

    public function getCart(int $buyerId): array
    {
        return $this->present($buyerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function addItem(int $buyerId, int $variationId, int $quantity): array
    {
        DB::transaction(function () use ($buyerId, $variationId, $quantity): void {
            $variation = ProductVariation::query()->find($variationId);

            // Hidden or soft-deleted catalog records must not be added to a cart.
            $product = $variation
                ? Product::visible()->whereKey($variation->product_id)->first()
                : null;

            if (! $variation || ! $product) {
                throw ValidationException::withMessages([
                    'variation_id' => ['The selected variation is not available.'],
                ]);
            }

            app(VendorAvailability::class)->delivery((int) $product->vendor_id);
            if (! DB::table('core_currencies')->where('id', $product->currency_id)->where('code', config('sonic.local.currency'))->whereNull('deleted_at')->exists()) {
                throw ValidationException::withMessages(['currency' => ['unsupported_currency']]);
            }
            if (Money::cents($variation->price) <= 0) {
                throw ValidationException::withMessages(['price' => ['invalid_price']]);
            }
            if ($quantity > (int) $variation->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested quantity exceeds available stock.'],
                ]);
            }

            $cart = DB::table('pm_carts')
                ->where('buyer_id', $buyerId)
                ->lockForUpdate()
                ->first();

            // A cart is single-vendor; adding another vendor's item is rejected.
            if ($cart && (int) $cart->vendor_id !== (int) $product->vendor_id) {
                throw ValidationException::withMessages([
                    'variation_id' => ['Cart items must belong to the same vendor.'],
                ]);
            }

            if ($cart) {
                $item = DB::table('pm_cart_items')
                    ->where('cart_id', $cart->id)
                    ->where('variation_id', $variation->id)
                    ->lockForUpdate()
                    ->first();

                if ($item) {
                    $merged = (int) $item->quantity + $quantity;

                    if ($merged > (int) $variation->quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => ['The requested quantity exceeds available stock.'],
                        ]);
                    }

                    DB::table('pm_cart_items')
                        ->where('id', $item->id)
                        ->update(['quantity' => $merged, 'updated_at' => now()]);

                    return;
                }
            } else {
                $cartId = DB::table('pm_carts')->insertGetId([
                    'buyer_id' => $buyerId,
                    'vendor_id' => $product->vendor_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $cart = (object) ['id' => $cartId, 'vendor_id' => $product->vendor_id];
            }

            DB::table('pm_cart_items')->insert([
                'cart_id' => $cart->id,
                'variation_id' => $variation->id,
                'quantity' => $quantity,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return $this->present($buyerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function updateItem(int $buyerId, int $itemId, int $quantity): array
    {
        DB::transaction(function () use ($buyerId, $itemId, $quantity): void {
            $item = $this->findOwnedItem($buyerId, $itemId);

            if ($quantity === 0) {
                $this->deleteItem($item);

                return;
            }

            $variation = ProductVariation::query()->find($item->variation_id);

            // Hidden or soft-deleted catalog records must not be updated in a cart.
            $product = $variation
                ? Product::visible()->whereKey($variation->product_id)->first()
                : null;

            if (! $variation || ! $product) {
                throw ValidationException::withMessages([
                    'quantity' => ['The selected variation is not available.'],
                ]);
            }

            app(VendorAvailability::class)->delivery((int) $product->vendor_id);
            if (! DB::table('core_currencies')->where('id', $product->currency_id)->where('code', config('sonic.local.currency'))->whereNull('deleted_at')->exists()) {
                throw ValidationException::withMessages(['currency' => ['unsupported_currency']]);
            }
            if (Money::cents($variation->price) <= 0) {
                throw ValidationException::withMessages(['price' => ['invalid_price']]);
            }
            if ($quantity > (int) $variation->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested quantity exceeds available stock.'],
                ]);
            }

            DB::table('pm_cart_items')
                ->where('id', $item->id)
                ->update(['quantity' => $quantity, 'updated_at' => now()]);
        });

        return $this->present($buyerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function removeItem(int $buyerId, int $itemId): array
    {
        DB::transaction(function () use ($buyerId, $itemId): void {
            $this->deleteItem($this->findOwnedItem($buyerId, $itemId));
        });

        return $this->present($buyerId);
    }

    private function findOwnedItem(int $buyerId, int $itemId): object
    {
        $item = DB::table('pm_cart_items as ci')
            ->join('pm_carts as c', 'c.id', '=', 'ci.cart_id')
            ->where('ci.id', $itemId)
            ->where('c.buyer_id', $buyerId)
            ->lockForUpdate()
            ->first(['ci.id', 'ci.cart_id', 'ci.variation_id']);

        // Hide other buyers' items behind a 404 instead of leaking their existence.
        abort_if(! $item, 404);

        return $item;
    }

    private function deleteItem(object $item): void
    {
        DB::table('pm_cart_items')->where('id', $item->id)->delete();

        // Single-vendor cart must disappear once empty so the buyer can switch vendors.
        if (! DB::table('pm_cart_items')->where('cart_id', $item->cart_id)->exists()) {
            DB::table('pm_carts')->where('id', $item->cart_id)->delete();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function present(int $buyerId): array
    {
        $cart = DB::table('pm_carts')->where('buyer_id', $buyerId)->first();

        if (! $cart) {
            return ['id' => null, 'vendor_id' => null, 'items' => [], 'total' => 0.0];
        }

        // Join live rows so every response uses current database stock and price.
        $rows = DB::table('pm_cart_items as ci')
            ->join('pm_product_variations as v', 'v.id', '=', 'ci.variation_id')
            ->join('pm_products as p', 'p.id', '=', 'v.product_id')
            ->where('ci.cart_id', $cart->id)
            ->whereNull('v.deleted_at')
            ->whereNull('p.deleted_at')->whereIn('p.id', Product::visible()->select('id'))
            ->orderBy('ci.id')
            ->get([
                'ci.id',
                'ci.variation_id',
                'ci.quantity',
                'v.price',
                'p.id as product_id',
                'p.name as product_name',
                'p.vendor_id',
            ]);

        $total = 0;
        $items = $rows->map(function (object $row) use (&$total): array {
            $price = Money::cents($row->price);
            $lineTotal = $price * (int) $row->quantity;
            $total += $lineTotal;

            return [
                'id' => (int) $row->id,
                'variation_id' => (int) $row->variation_id,
                'product_id' => (int) $row->product_id,
                'product_name' => $row->product_name,
                'vendor_id' => (int) $row->vendor_id,
                'price' => $price / 100,
                'quantity' => (int) $row->quantity,
                'line_total' => $lineTotal / 100,
            ];
        })->values()->all();

        return [
            'id' => (int) $cart->id,
            'vendor_id' => (int) $cart->vendor_id,
            'items' => $items,
            'total' => $total / 100,
        ];
    }
}
