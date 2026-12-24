<?php

namespace App\Services\Panel;

use App\Models\Vendor;
use App\Policies\Panel\CouponAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CouponQueries
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly CouponAccess $policy,
    ) {}

    public function index(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        $query = DB::table('vn_coupons as coupon')
            ->join('vn_vendors as vendor', 'vendor.id', '=', 'coupon.vendor_id')
            ->whereNull('coupon.deleted_at')
            ->whereNull('vendor.deleted_at');

        // Admins see every coupon; vendors only coupons owned by their DB-linked vendor.
        if (! $isAdmin) {
            $ownVendor = $this->panel->ownVendor($user);
            if ($ownVendor === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('coupon.vendor_id', $ownVendor->id);
            }
        }

        return [
            'coupons' => PanelTable::page($query->orderBy('coupon.id')->select([
                'coupon.*',
                'vendor.company_name as vendor_name',
            ]), ['vendor.company_name', 'coupon.name', 'coupon.description', 'coupon.code'], ['status' => 'coupon.status', 'review' => 'coupon.admin_status', 'type' => 'coupon.type_id'], 'coupon.created_at'),
            'types' => $this->types(),
            'adminStatuses' => $this->panel->adminStatuses(),
            'isAdmin' => $isAdmin,
        ];
    }

    public function create(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $coupon = (object) [
            'id' => null,
            'code' => '',
            'name' => '',
            'description' => '',
            'vendor_id' => $ownVendor?->id,
            'status' => 1,
            'admin_status' => $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending'),
            'amount' => 1,
            'value' => 0,
            'minimum_total' => 0,
            'starting_date' => now()->toDateString(),
            'ended_date' => now()->addMonth()->toDateString(),
            'type_id' => $this->types()->first()?->id,
        ];

        return $this->formData($isAdmin, $coupon, null, $ownVendor);
    }

    public function edit(Request $request, int $coupon): array
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeCoupon($user, $coupon, 'update');
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? $this->findVendor((int) $row->vendor_id) : $this->panel->ownVendor($user);

        return $this->formData($isAdmin, $row, $isAdmin ? null : $ownVendor, $isAdmin ? null : $ownVendor);
    }

    private function findVendor(int $id): ?Vendor
    {
        return Vendor::query()
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();
    }

    private function formData(bool $isAdmin, object $coupon, ?Vendor $vendorNameSource, ?Vendor $ownVendor): array
    {
        return [
            'coupon' => $coupon,
            'isEdit' => $coupon->id !== null,
            'types' => $this->types(),
            'adminStatuses' => $this->panel->adminStatuses(),
            'statuses' => collect([
                (object) ['value' => 1, 'code' => 'active', 'name' => 'Active'],
                (object) ['value' => 0, 'code' => 'inactive', 'name' => 'Inactive'],
            ]),
            'vendors' => $isAdmin ? $this->panel->activeVendors() : collect(),
            'isAdmin' => $isAdmin,
            'currentVendorId' => $coupon->vendor_id,
            'vendorName' => $vendorNameSource?->company_name ?? $ownVendor?->company_name,
        ];
    }

    private function types(): Collection
    {
        return DB::table('vn_coupons_types')
            ->whereIn('code', ['percentage', 'free_shipping'])
            ->orderBy('id')
            ->get(['id', 'code', 'name']);
    }
}
