<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function __construct(
        private readonly VendorAvailability $availability,
        private readonly CouponService $coupons,
        private readonly OfferService $offers,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function quote(User $user, ?string $couponCode = null, ?int $offerId = null, ?int $addressId = null): array
    {
        $couponCode = $couponCode !== null ? trim($couponCode) : null;
        $couponCode = $couponCode === '' ? null : $couponCode;

        // One discount source per quote keeps coupon and offer discounts from stacking.
        if ($couponCode !== null && $offerId !== null) {
            throw ValidationException::withMessages([
                'discount' => ['Choose either a coupon or an offer, not both.'],
            ]);
        }

        $cart = DB::table('pm_carts')->where('buyer_id', $user->id)->first();

        if (! $cart) {
            throw ValidationException::withMessages([
                'cart' => ['Add an item to your cart before requesting a quote.'],
            ]);
        }

        $rows = DB::table('pm_cart_items as ci')
            ->join('pm_product_variations as v', 'v.id', '=', 'ci.variation_id')
            ->join('pm_products as p', 'p.id', '=', 'v.product_id')
            ->join('core_currencies as cur', 'cur.id', '=', 'p.currency_id')
            ->where('ci.cart_id', $cart->id)
            ->whereNull('v.deleted_at')
            ->whereNull('p.deleted_at')
            ->whereNull('cur.deleted_at')
            ->orderBy('ci.id')
            ->get([
                'ci.id',
                'ci.variation_id',
                'ci.quantity',
                'v.price',
                'v.quantity as stock',
                'v.product_id',
                'p.name as product_name',
                'p.vendor_id',
                'cur.code as currency',
            ]);

        $itemCount = DB::table('pm_cart_items')->where('cart_id', $cart->id)->count();

        // A cart line whose variation or product disappeared must fail, not silently vanish.
        if ($rows->isEmpty() || $rows->count() !== $itemCount) {
            throw ValidationException::withMessages([
                'cart' => ['Some cart items are no longer available.'],
            ]);
        }

        $visibleProductIds = Product::visible()
            ->whereIn('id', $rows->pluck('product_id')->unique()->all())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $localCurrency = (string) config('sonic.local.currency', 'ILS');
        $items = [];
        $offerLines = [];
        $subtotalCents = 0;

        foreach ($rows as $row) {
            if (! in_array((int) $row->product_id, $visibleProductIds, true)
                || (int) $row->vendor_id !== (int) $cart->vendor_id) {
                throw ValidationException::withMessages([
                    'cart' => ['Some cart items are no longer available.'],
                ]);
            }

            $quantity = (int) $row->quantity;

            if ($quantity < 1 || $quantity > (int) $row->stock) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested quantity exceeds available stock.'],
                ]);
            }

            // Local quotes support one currency so delivery config and totals stay unambiguous.
            if ($row->currency !== $localCurrency) {
                throw ValidationException::withMessages([
                    'currency' => ['All cart items must use '.$localCurrency.'.'],
                ]);
            }

            $unitCents = $this->toCents((string) $row->price);
            if ($unitCents <= 0 || $unitCents > intdiv(999999999999 - $subtotalCents, $quantity)) {
                throw ValidationException::withMessages(['price' => ['invalid_price']]);
            }
            $lineCents = $unitCents * $quantity;
            $subtotalCents += $lineCents;

            $items[] = [
                'id' => (int) $row->id,
                'variation_id' => (int) $row->variation_id,
                'product_id' => (int) $row->product_id,
                'product_name' => $row->product_name,
                'price' => $this->fromCents($unitCents),
                'quantity' => $quantity,
                'line_total' => $this->fromCents($lineCents),
            ];

            $offerLines[] = [
                'product_id' => (int) $row->product_id,
                'subtotal_cents' => $lineCents,
            ];
        }

        if ($subtotalCents < (int) config('sonic.local.minimum_cents')) {
            throw ValidationException::withMessages(['cart' => ['minimum_order']]);
        }
        $location = null;
        if ($addressId !== null) {
            $address = Address::query()->where('user_id', $user->id)->findOrFail($addressId);
            $location = $address->location;
        }
        $deliveryCents = $this->availability->delivery((int) $cart->vendor_id, $location);
        $vendorId = (int) $cart->vendor_id;

        if ($couponCode !== null) {
            $discountCents = $this->coupons->discount($vendorId, $couponCode, $subtotalCents, $deliveryCents, $user->id);
        } elseif ($offerId !== null) {
            $discountCents = $this->offers->discount($vendorId, $offerId, $offerLines, $deliveryCents);
        } else {
            $discountCents = 0;
        }

        $totalCents = max(0, $subtotalCents + $deliveryCents - $discountCents);

        return [
            'vendor_id' => $vendorId,
            'currency' => $localCurrency,
            'items' => $items,
            'subtotal' => $this->fromCents($subtotalCents),
            'discount' => $this->fromCents($discountCents),
            'delivery_fee' => $this->fromCents($deliveryCents),
            'total' => $this->fromCents($totalCents),
        ];
    }

    private function toCents(string $amount): int
    {
        return Money::cents($amount);
    }

    private function fromCents(int $cents): string
    {
        return Money::format($cents);
    }
}
