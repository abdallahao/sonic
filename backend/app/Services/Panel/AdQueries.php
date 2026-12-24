<?php

namespace App\Services\Panel;

use App\Models\Vendor;
use App\Policies\Panel\AdAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdQueries
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly AdAccess $policy,
    ) {}

    public function index(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        $query = DB::table('core_ads as ad')
            ->join('vn_vendors as vendor', 'vendor.id', '=', 'ad.vendor_id')
            ->whereNull('vendor.deleted_at');

        // Admins see every ad; vendors only ads owned by their DB-linked vendor.
        if (! $isAdmin) {
            $ownVendor = $this->panel->ownVendor($user);
            if ($ownVendor === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('ad.vendor_id', $ownVendor->id);
            }
        }

        return [
            'ads' => PanelTable::page($query->orderBy('ad.id')->select([
                'ad.*',
                'vendor.company_name as vendor_name',
            ]), ['vendor.company_name', 'ad.name', 'ad.description'], ['status' => 'ad.status', 'review' => 'ad.admin_status'], 'ad.created_at'),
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
        abort_if(! $isAdmin && ! $this->panel->vendorIsActive($ownVendor), 403);

        $ad = (object) [
            'id' => null,
            'vendor_id' => $ownVendor?->id,
            'name' => '',
            'description' => '',
            'starting_date' => now()->toDateString(),
            'ended_date' => now()->addMonth()->toDateString(),
            'status' => 1,
            'admin_status' => $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending'),
        ];

        return $this->formData($isAdmin, $ad, $ownVendor);
    }

    public function edit(Request $request, int $ad): array
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeAd($user, $ad);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);
        abort_if(! $isAdmin && ! $this->panel->vendorIsActive($ownVendor), 403);

        return $this->formData($isAdmin, $row, $ownVendor);
    }

    private function formData(bool $isAdmin, object $ad, ?Vendor $ownVendor): array
    {
        return [
            'ad' => $ad,
            'isEdit' => $ad->id !== null,
            'adminStatuses' => $this->panel->adminStatuses(),
            'statuses' => collect([
                (object) ['value' => 1, 'code' => 'active', 'name' => 'Active'],
                (object) ['value' => 0, 'code' => 'inactive', 'name' => 'Inactive'],
            ]),
            'vendors' => $isAdmin ? $this->panel->activeVendors() : collect(),
            'isAdmin' => $isAdmin,
            'currentVendorId' => $isAdmin ? $ad->vendor_id : $ownVendor?->id,
            'vendorName' => $isAdmin ? null : $ownVendor?->company_name,
        ];
    }
}
