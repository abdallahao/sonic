<?php

namespace App\Services;

use App\Support\Money;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfferService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function availableForVendor(int $vendorId): array
    {
        $offers = $this->eligibleQuery($vendorId)
            ->orderBy('o.id')
            ->get([
                'o.id',
                'o.vendor_id',
                'o.code',
                'o.name',
                'o.description',
                't.code as type',
                'o.value',
                'o.minimum_total',
                'o.starting_date',
                'o.ended_date',
            ]);

        $offerIds = $offers->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $productIds = DB::table('vn_offers_products')
            ->whereIn('offer_id', $offerIds)
            ->orderBy('product_id')
            ->get(['offer_id', 'product_id'])
            ->groupBy('offer_id');

        return $offers
            ->map(fn (object $offer): array => [
                'id' => (int) $offer->id,
                'vendor_id' => (int) $offer->vendor_id,
                'code' => $offer->code,
                'name' => $offer->name,
                'description' => $offer->description,
                'type' => $offer->type,
                'value' => (float) $offer->value,
                'minimum_total' => (float) $offer->minimum_total,
                'starting_date' => $offer->starting_date,
                'ended_date' => $offer->ended_date,
                // Empty means the offer applies to every product.
                'product_ids' => $productIds
                    ->get((int) $offer->id, collect())
                    ->pluck('product_id')
                    ->map(fn ($id): int => (int) $id)
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * @param  array<int, array{product_id: int|string, subtotal_cents: int|string}>  $lines
     */
    public function discount(int $vendorId, int $offerId, array $lines, int $shippingCents): int
    {
        $offer = $this->eligibleQuery($vendorId)
            ->where('o.id', $offerId)
            ->first([
                'o.id',
                'o.value',
                'o.minimum_total',
                't.code as type',
            ]);

        // Missing, inactive, unapproved, out-of-date, or exhausted offers share one rejection.
        if (! $offer) {
            throw ValidationException::withMessages([
                'offer_id' => ['The offer is not valid for this vendor.'],
            ]);
        }

        // Aggregate duplicate line entries so the same product is never discounted twice.
        $linesByProduct = [];
        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $subtotalCents = max(0, (int) ($line['subtotal_cents'] ?? 0));
            $linesByProduct[$productId] = ($linesByProduct[$productId] ?? 0) + $subtotalCents;
        }

        $totalCents = array_sum($linesByProduct);

        if ($totalCents < Money::cents($offer->minimum_total)) {
            throw ValidationException::withMessages([
                'offer_id' => ['The order total does not meet the offer minimum.'],
            ]);
        }

        $eligibleProductIds = DB::table('vn_offers_products')
            ->where('offer_id', $offer->id)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        // Empty pivot means all products; otherwise only listed products earn the discount.
        if ($eligibleProductIds === []) {
            $eligibleCents = $totalCents;
        } else {
            $eligibleCents = 0;
            foreach ($eligibleProductIds as $productId) {
                $eligibleCents += $linesByProduct[$productId] ?? 0;
            }
        }

        // No eligible products means there is nothing to discount or ship for free.
        if ($eligibleCents <= 0) {
            return 0;
        }

        if ($offer->type === 'free_shipping') {
            return max(0, $shippingCents);
        }

        $discount = Money::discount($eligibleCents, $offer->value);

        // Percentage discounts can never exceed the eligible subtotal itself.
        return max(0, min($eligibleCents, $discount));
    }

    private function eligibleQuery(int $vendorId): Builder
    {
        $today = now()->toDateString();

        return DB::table('vn_offers as o')
            ->join('vn_coupons_types as t', 't.id', '=', 'o.type_id')
            ->where('o.vendor_id', $vendorId)
            ->whereNull('o.deleted_at')
            ->where('o.status', true)
            ->whereIn('o.admin_status', fn ($status) => $status
                ->select('id')
                ->from('um_admin_status_for_vendor_activities')
                ->where('code', 'approved'))
            ->whereIn('t.code', ['percentage', 'free_shipping'])
            ->whereDate('o.starting_date', '<=', $today)
            ->whereDate('o.ended_date', '>=', $today)
            // Count orders, not per-product rows, so multi-product orders count once.
            ->whereRaw('(select count(distinct order_id) from um_user_offers where um_user_offers.offer_id = o.id) < o.amount');
    }
}
