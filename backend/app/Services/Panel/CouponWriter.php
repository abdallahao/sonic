<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\CouponInput;
use App\Models\Vendor;
use App\Policies\Panel\CouponAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CouponWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly CouponInput $input,
        private readonly CouponAccess $policy,
    ) {}

    public function store(Request $request): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $this->input->validateCoupon($request, $isAdmin, null);

        $vendorId = $isAdmin ? (int) $data['vendor_id'] : (int) $ownVendor->id;
        $this->assertNoOfferOverlap($vendorId, $data['starting_date'], $data['ended_date']);

        $status = array_key_exists('status', $data) ? (bool) $data['status'] : true;
        // Vendor writes always require fresh admin approval; never trust posted approval fields.
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending'))
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        DB::transaction(function () use ($data, $vendorId, $status, $adminStatusId): void {
            $now = now();
            DB::table('vn_coupons')->insert([
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'vendor_id' => $vendorId,
                'status' => $status,
                'admin_status' => $adminStatusId,
                'amount' => (int) $data['amount'],
                ...array_intersect_key($data, array_flip(['max_uses_per_user', 'is_public'])),
                'value' => $data['value'],
                'minimum_total' => $data['minimum_total'],
                'starting_date' => $data['starting_date'],
                'ended_date' => $data['ended_date'],
                'type_id' => (int) $data['type_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function update(Request $request, int $coupon): void
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeCoupon($user, $coupon, 'update');
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        $data = $this->input->validateCoupon($request, $isAdmin, $row);

        // Vendors can never reassign ownership; Admin may move a coupon to another active vendor.
        $vendorId = $isAdmin
            ? (int) ($data['vendor_id'] ?? $row->vendor_id)
            : (int) $row->vendor_id;
        $this->assertNoOfferOverlap($vendorId, $data['starting_date'], $data['ended_date']);

        $status = array_key_exists('status', $data) ? (bool) $data['status'] : (bool) $row->status;
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $row->admin_status)
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        DB::transaction(function () use ($row, $data, $vendorId, $status, $adminStatusId): void {
            DB::table('vn_coupons')->where('id', $row->id)->update([
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'vendor_id' => $vendorId,
                'status' => $status,
                'admin_status' => $adminStatusId,
                'amount' => (int) $data['amount'],
                ...array_intersect_key($data, array_flip(['max_uses_per_user', 'is_public'])),
                'value' => $data['value'],
                'minimum_total' => $data['minimum_total'],
                'starting_date' => $data['starting_date'],
                'ended_date' => $data['ended_date'],
                'type_id' => (int) $data['type_id'],
                'updated_at' => now(),
            ]);
        });
    }

    public function destroy(Request $request, int $coupon): void
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeCoupon($user, $coupon, 'delete');

        DB::transaction(function () use ($row): void {
            $now = now();
            DB::table('vn_coupons')->where('id', $row->id)->update([
                'deleted_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    private function assertNoOfferOverlap(int $vendorId, string $startingDate, string $endedDate): void
    {
        $overlaps = DB::table('vn_offers')
            ->where('vendor_id', $vendorId)
            ->whereNull('deleted_at')
            ->whereDate('starting_date', '<=', $endedDate)
            ->whereDate('ended_date', '>=', $startingDate)
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'starting_date' => [$this->panel->isArabic()
                    ? 'تواريخ الكوبون تتداخل مع عرض موجود لنفس المتجر.'
                    : 'The coupon dates overlap an existing offer for this vendor.'],
            ]);
        }
    }
}
