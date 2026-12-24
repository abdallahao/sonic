<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\OfferInput;
use App\Models\Vendor;
use App\Policies\Panel\OfferAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OfferWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly OfferInput $input,
        private readonly OfferAccess $policy,
    ) {}

    public function store(Request $request): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $this->input->validateOffer($request, $isAdmin, null);

        $vendorId = $isAdmin ? (int) $data['vendor_id'] : (int) $ownVendor->id;
        $productIds = $this->input->validateProducts($data['product_ids'] ?? [], $vendorId);
        $this->assertNoOverlap($vendorId, $data['starting_date'], $data['ended_date']);

        $status = array_key_exists('status', $data) ? (bool) $data['status'] : true;
        // Vendor writes always require fresh admin approval; never trust posted approval fields.
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending'))
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        DB::transaction(function () use ($data, $vendorId, $productIds, $status, $adminStatusId): void {
            $now = now();
            $offerId = DB::table('vn_offers')->insertGetId([
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'vendor_id' => $vendorId,
                'status' => $status,
                'admin_status' => $adminStatusId,
                'amount' => (int) $data['amount'],
                'value' => $data['value'],
                'minimum_total' => $data['minimum_total'],
                'starting_date' => $data['starting_date'],
                'ended_date' => $data['ended_date'],
                'type_id' => (int) $data['type_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->syncProducts($offerId, $productIds, $now);
        });
    }

    public function update(Request $request, int $offer): void
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeOffer($user, $offer, 'update');
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $this->input->validateOffer($request, $isAdmin, $row);

        // Vendors can never reassign ownership; Admin may move an offer to another active vendor.
        $vendorId = $isAdmin
            ? (int) ($data['vendor_id'] ?? $row->vendor_id)
            : (int) $row->vendor_id;
        $productIds = $this->input->validateProducts($data['product_ids'] ?? [], $vendorId);
        $this->assertNoOverlap($vendorId, $data['starting_date'], $data['ended_date'], (int) $row->id);

        $status = array_key_exists('status', $data) ? (bool) $data['status'] : (bool) $row->status;
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $row->admin_status)
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        DB::transaction(function () use ($row, $data, $vendorId, $productIds, $status, $adminStatusId): void {
            $now = now();
            DB::table('vn_offers')->where('id', $row->id)->update([
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'vendor_id' => $vendorId,
                'status' => $status,
                'admin_status' => $adminStatusId,
                'amount' => (int) $data['amount'],
                'value' => $data['value'],
                'minimum_total' => $data['minimum_total'],
                'starting_date' => $data['starting_date'],
                'ended_date' => $data['ended_date'],
                'type_id' => (int) $data['type_id'],
                'updated_at' => $now,
            ]);

            DB::table('vn_offers_products')->where('offer_id', $row->id)->delete();
            $this->syncProducts((int) $row->id, $productIds, $now);
        });
    }

    public function destroy(Request $request, int $offer): void
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeOffer($user, $offer, 'delete');

        DB::transaction(function () use ($row): void {
            $now = now();
            DB::table('vn_offers')->where('id', $row->id)->update([
                'deleted_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('vn_offers_products')->where('offer_id', $row->id)->delete();
        });
    }

    private function syncProducts(int $offerId, array $productIds, mixed $now): void
    {
        foreach ($productIds as $productId) {
            DB::table('vn_offers_products')->insert([
                'offer_id' => $offerId,
                'product_id' => $productId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function assertNoOverlap(
        int $vendorId,
        string $startingDate,
        string $endedDate,
        ?int $ignoreOfferId = null,
    ): void {
        $couponOverlaps = DB::table('vn_coupons')
            ->where('vendor_id', $vendorId)
            ->whereNull('deleted_at')
            ->whereDate('starting_date', '<=', $endedDate)
            ->whereDate('ended_date', '>=', $startingDate)
            ->exists();

        $offerQuery = DB::table('vn_offers')
            ->where('vendor_id', $vendorId)
            ->whereNull('deleted_at')
            ->whereDate('starting_date', '<=', $endedDate)
            ->whereDate('ended_date', '>=', $startingDate);

        if ($ignoreOfferId !== null) {
            $offerQuery->where('id', '!=', $ignoreOfferId);
        }

        if ($couponOverlaps || $offerQuery->exists()) {
            throw ValidationException::withMessages([
                'starting_date' => [$this->panel->isArabic()
                    ? 'تواريخ العرض تتداخل مع عرض أو كوبون موجود لنفس المتجر.'
                    : 'The offer dates overlap an existing offer or coupon for this vendor.'],
            ]);
        }
    }
}
