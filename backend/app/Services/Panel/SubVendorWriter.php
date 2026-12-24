<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\SubVendorInput;
use App\Models\Vendor;
use App\Policies\Panel\SubVendorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class SubVendorWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly SubVendorQueries $queries,
        private readonly SubVendorInput $input,
        private readonly SubVendorAccess $policy,
    ) {}

    public function store(Request $request): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        $data = $this->input->validateBranch($request, $isAdmin, null);

        // Vendor ownership/parent/type fields are always derived from the vendor row, never posted input.
        $ownership = $isAdmin
            ? [
                'parent_id' => (int) $data['parent_id'],
                'user_id' => (int) $data['user_id'],
                'type_id' => (int) $data['type_id'],
                'status_id' => (int) $data['status_id'],
            ]
            : [
                'parent_id' => (int) $ownVendor->id,
                'user_id' => (int) $ownVendor->user_id,
                'type_id' => (int) $ownVendor->type_id,
                'status_id' => $this->queries->activeStatusId(),
            ];

        $this->persistBranch(null, $data, $ownership);
    }

    public function update(Request $request, Vendor $branch): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $this->policy->authorizeBranch($user, $isAdmin, $branch, $ownVendor = $this->panel->ownVendor($user));

        $data = $this->input->validateBranch($request, $isAdmin, $branch);

        // Vendors cannot reparent or hand ownership/type/status control to another account.
        $ownership = $isAdmin
            ? [
                'parent_id' => (int) $data['parent_id'],
                'user_id' => (int) $data['user_id'],
                'type_id' => (int) $data['type_id'],
                'status_id' => (int) $data['status_id'],
            ]
            : [
                'parent_id' => (int) $branch->parent_id,
                'user_id' => (int) $branch->user_id,
                'type_id' => (int) $branch->type_id,
                'status_id' => (int) $branch->status_id,
            ];

        $this->persistBranch($branch, $data, $ownership);
    }

    public function destroy(Request $request, Vendor $branch): void
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $this->policy->authorizeBranch($user, $this->panel->isAdmin($user), $branch, $this->panel->ownVendor($user));

        DB::transaction(function () use ($branch): void {
            BranchRules::remove($branch);
        });
    }

    private function persistBranch(?Vendor $branch, array $data, array $ownership): void
    {
        $statusId = $ownership['status_id'];
        $statusCode = DB::table('vn_vendors_status')->where('id', $statusId)->value('code');
        $attributes = [
            'company_name' => $data['company_name'],
            'description' => $data['description'],
            'location' => [
                'lat' => (float) $data['lat'],
                'lng' => (float) $data['lng'],
            ],
            'maximum_distance' => $data['maximum_distance'],
            'starting_time' => $data['starting_time'],
            'closing_time' => $data['closing_time'],
            'parent_id' => $ownership['parent_id'],
            'user_id' => $ownership['user_id'],
            'type_id' => $ownership['type_id'],
            'status_id' => $statusId,
            // Mirrors the schema convention: deactivated is null only while active.
            'deactivated' => $statusCode === 'active' ? null : ($branch?->deactivated ?? now()),
        ];

        DB::transaction(function () use ($branch, $attributes, $data): void {
            $old = $branch?->parent_id;
            BranchRules::lock($old, $attributes['parent_id'], $branch?->id);
            if (! empty($attributes['parent_id']) && ! Vendor::whereKey($attributes['parent_id'])->whereNull('parent_id')->exists()) {
                throw ValidationException::withMessages(['parent_id' => app()->getLocale() === 'ar'
                    ? 'لا يمكن إضافة فرع داخل فرع. اختر متجرًا رئيسيًا.'
                    : 'A branch cannot be nested under another branch. Choose a root store.']);
            }
            $target = $branch ? Vendor::lockForUpdate()->findOrFail($branch->id) : new Vendor;
            abort_if($target->parent_id != $old, 409);
            $wasActive = $branch && $target->deactivated === null;
            $target->forceFill($attributes)->save();
            if ($old && $old != $target->parent_id) {
                BranchRules::reconcile($old, null, $wasActive);
            }
            BranchRules::reconcile($target->parent_id, ! empty($data['is_primary']) ? $target->id : null, $wasActive && $old == $target->parent_id);
        }, 3);
    }
}
