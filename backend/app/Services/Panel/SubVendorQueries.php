<?php

namespace App\Services\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Policies\Panel\SubVendorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class SubVendorQueries
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly SubVendorAccess $policy,
    ) {}

    public function index(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        $query = Vendor::query()
            ->with(['parent', 'user'])
            ->whereNotNull('parent_id');

        // Admins see every branch; vendors only their own direct child branches.
        if (! $isAdmin) {
            $ownVendor = $this->panel->ownVendor($user);
            if ($ownVendor === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('parent_id', $ownVendor->id);
            }
        }

        return [
            'types' => $this->types(), 'statuses' => $this->statuses(), 'protectedIds' => BranchRules::protectedIds(), 'branches' => PanelTable::page($query->orderBy('id'), ['company_name', 'product_code_prefix', 'description'], ['status' => 'status_id', 'type' => 'type_id'], 'created_at', fn ($q, $like) => $q->orWhereHas('user', fn ($u) => $u->whereRaw("(full_name LIKE ? ESCAPE '!' OR mobile_no LIKE ? ESCAPE '!')", [$like, $like]))),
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

        return $this->formData($user, $isAdmin, null, $ownVendor);
    }

    public function edit(Request $request, Vendor $branch): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $this->policy->authorizeBranch($user, $isAdmin, $branch, $ownVendor = $this->panel->ownVendor($user));

        return $this->formData($user, $isAdmin, $branch, $ownVendor);
    }

    private function formData(User $user, bool $isAdmin, ?Vendor $branch, ?Vendor $ownVendor): array
    {
        $types = $this->types();
        $statuses = $this->statuses();

        if ($isAdmin) {
            $excluded = $branch === null ? [] : array_merge([$branch->id], $this->panel->descendantIds($branch->id));
            $parentOptions = Vendor::query()
                ->whereNull('parent_id')
                ->whereNotIn('id', $excluded)
                ->orderBy('company_name')
                ->get();
            $vendorAccounts = $this->vendorAccounts();
        } else {
            $parentOptions = collect();
            $vendorAccounts = collect();
        }

        $currentParentId = $isAdmin ? $branch?->parent_id : $ownVendor?->id;
        $currentTypeId = $isAdmin
            ? ($branch?->type_id ?? $types->firstWhere('code', 'restaurant')?->id ?? $types->first()?->id)
            : $ownVendor?->type_id;
        $currentStatusId = $isAdmin
            ? ($branch?->status_id ?? $statuses->firstWhere('code', 'active')?->id ?? $statuses->first()?->id)
            : $this->activeStatusId();
        $currentUserId = $isAdmin ? $branch?->user_id : $ownVendor?->user_id;

        return [
            'branch' => $branch ?? new Vendor,
            'types' => $types,
            'statuses' => $statuses,
            'parentOptions' => $parentOptions,
            'vendorAccounts' => $vendorAccounts,
            'isAdmin' => $isAdmin,
            'currentParentId' => $currentParentId,
            'currentTypeId' => $currentTypeId,
            'currentStatusId' => $currentStatusId,
            'currentUserId' => $currentUserId,
            'parentName' => $ownVendor?->company_name,
        ];
    }

    private function types(): Collection
    {
        return DB::table('vn_types_of_vendors')->orderBy('name')->get();
    }

    private function statuses(): Collection
    {
        return DB::table('vn_vendors_status')->orderBy('id')->get();
    }

    private function vendorAccounts(): Collection
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query
                ->where('name', 'Vendor')
                ->where('guard_name', 'web'))
            ->orderBy('full_name')
            ->get();
    }

    public function activeStatusId(): int
    {
        return (int) DB::table('vn_vendors_status')->where('code', 'active')->value('id');
    }
}
