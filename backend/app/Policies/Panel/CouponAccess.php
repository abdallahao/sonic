<?php

namespace App\Policies\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use Illuminate\Support\Facades\DB;

final class CouponAccess
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function authorizeCoupon(User $user, int $couponId, string $ability): object
    {
        $this->panel->authorizePanel($user);

        // Resolve owner through vendor.user_id; spoofed ids and soft-deleted rows are ignored.
        $row = DB::table('vn_coupons as coupon')
            ->join('vn_vendors as vendor', 'vendor.id', '=', 'coupon.vendor_id')
            ->where('coupon.id', $couponId)
            ->whereNull('coupon.deleted_at')
            ->whereNull('vendor.deleted_at')
            ->first(['coupon.*', 'vendor.user_id as vendor_user_id']);

        abort_if($row === null, 404);

        if (! $this->panel->isAdmin($user)) {
            abort_unless(
                $this->panel->isVendor($user) && (int) $row->vendor_user_id === (int) $user->getAuthIdentifier(),
                403
            );

            $ownVendor = $this->panel->ownVendor($user);
            abort_if($ownVendor === null || ! $this->panel->vendorIsActive($ownVendor), 403);
        }

        return $row;
    }
}
