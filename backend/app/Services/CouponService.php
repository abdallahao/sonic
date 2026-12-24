<?php

namespace App\Services;

use App\Support\Money;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function availableForVendor(int $vendorId): array
    {
        return $this->eligibleQuery($vendorId)
            ->where('c.is_public', true)->orderBy('c.id')
            ->get([
                'c.id',
                'c.vendor_id',
                'c.code',
                'c.name',
                'c.description',
                't.code as type',
                'c.value',
                'c.minimum_total',
                'c.starting_date',
                'c.ended_date',
            ])
            ->map(fn (object $coupon): array => [
                'id' => (int) $coupon->id,
                'vendor_id' => (int) $coupon->vendor_id,
                'code' => $coupon->code,
                'name' => $coupon->name,
                'description' => $coupon->description,
                'type' => $coupon->type,
                'value' => (float) $coupon->value,
                'minimum_total' => (float) $coupon->minimum_total,
                'starting_date' => $coupon->starting_date,
                'ended_date' => $coupon->ended_date,
            ])
            ->all();
    }

    public function discount(int $vendorId, string $code, int $subtotalCents, int $shippingCents, ?int $buyerId = null): int
    {
        $coupon = $this->eligibleQuery($vendorId)
            ->where('c.code', trim($code))
            ->first([
                'c.max_uses_per_user',
                'c.id',
                'c.value',
                'c.minimum_total',
                't.code as type',
            ]);

        // Missing, inactive, unapproved, out-of-date, or exhausted coupons share one rejection.
        if (! $coupon || ($coupon->max_uses_per_user !== null && ($buyerId === null || DB::table('um_user_coupons')->where('user_id', $buyerId)->where('coupon_id', $coupon->id)->count() >= $coupon->max_uses_per_user))) {
            throw ValidationException::withMessages([
                'code' => ['The coupon is not valid for this vendor.'],
            ]);
        }

        $minimumCents = Money::cents($coupon->minimum_total);

        if ($subtotalCents < $minimumCents) {
            throw ValidationException::withMessages([
                'code' => ['The cart total does not meet the coupon minimum.'],
            ]);
        }

        if ($coupon->type === 'free_shipping') {
            return max(0, $shippingCents);
        }

        $discount = Money::discount($subtotalCents, $coupon->value);

        // Percentage discounts can never exceed the subtotal itself.
        return max(0, min($subtotalCents, $discount));
    }

    private function eligibleQuery(int $vendorId): Builder
    {
        $today = now()->toDateString();

        return DB::table('vn_coupons as c')
            ->join('vn_coupons_types as t', 't.id', '=', 'c.type_id')
            ->where('c.vendor_id', $vendorId)
            ->whereNull('c.deleted_at')
            ->where('c.status', true)
            ->whereIn('c.admin_status', fn ($status) => $status
                ->select('id')
                ->from('um_admin_status_for_vendor_activities')
                ->where('code', 'approved'))
            ->whereIn('t.code', ['percentage', 'free_shipping'])
            ->whereDate('c.starting_date', '<=', $today)
            ->whereDate('c.ended_date', '>=', $today)
            ->whereRaw('(select count(*) from um_user_coupons where um_user_coupons.coupon_id = c.id) < c.amount');
    }
}
