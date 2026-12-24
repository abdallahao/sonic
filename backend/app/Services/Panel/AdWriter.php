<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\AdInput;
use App\Models\Vendor;
use App\Policies\Panel\AdAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly AdInput $input,
        private readonly AdAccess $policy,
    ) {}

    public function store(Request $request): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $this->input->validateAd($request, $isAdmin, null);

        $vendorId = $isAdmin ? (int) $data['vendor_id'] : (int) $ownVendor->id;
        $status = array_key_exists('status', $data) ? (bool) $data['status'] : true;
        // Vendor writes always require fresh admin approval; never trust posted approval fields.
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending'))
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        $now = now();
        DB::table('core_ads')->insert([
            'vendor_id' => $vendorId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'starting_date' => $data['starting_date'],
            'ended_date' => $data['ended_date'],
            'status' => $status,
            'admin_status' => $adminStatusId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function update(Request $request, int $ad): void
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeAd($user, $ad);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $this->input->validateAd($request, $isAdmin, $row);

        // Vendors can never reassign ownership; Admin may move an ad to another active vendor.
        $vendorId = $isAdmin
            ? (int) ($data['vendor_id'] ?? $row->vendor_id)
            : (int) $row->vendor_id;

        $status = array_key_exists('status', $data) ? (bool) $data['status'] : (bool) $row->status;
        $adminStatusId = $isAdmin
            ? (int) ($data['admin_status'] ?? $row->admin_status)
            : (int) $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending');

        DB::table('core_ads')->where('id', $row->id)->update([
            'vendor_id' => $vendorId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'starting_date' => $data['starting_date'],
            'ended_date' => $data['ended_date'],
            'status' => $status,
            'admin_status' => $adminStatusId,
            'updated_at' => now(),
        ]);
    }

    public function destroy(Request $request, int $ad): void
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeAd($user, $ad);

        DB::table('core_ads')->where('id', $row->id)->delete();
    }
}
