<?php

namespace App\Policies\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use Illuminate\Support\Facades\DB;

final class AdAccess
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function authorizeAd(User $user, int $adId): object
    {
        $this->panel->authorizePanel($user);

        // Resolve owner through vendor.user_id; spoofed ids and removed vendors are ignored.
        $row = DB::table('core_ads as ad')
            ->join('vn_vendors as vendor', 'vendor.id', '=', 'ad.vendor_id')
            ->where('ad.id', $adId)
            ->whereNull('vendor.deleted_at')
            ->first(['ad.*', 'vendor.user_id as vendor_user_id']);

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
