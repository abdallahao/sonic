<?php

namespace App\Services\Panel;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class VendorQueries
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function index(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        return [
            'protectedIds' => BranchRules::protectedIds(), 'vendors' => PanelTable::page(Vendor::query()
                ->whereNull('parent_id')
                ->with(['user', 'parent', 'branches'])
                ->orderBy('id'), ['company_name', 'product_code_prefix', 'description'], ['status' => 'status_id', 'type' => 'type_id'], 'created_at', fn ($q, $like) => $q->orWhereHas('user', fn ($u) => $u->whereRaw("(full_name LIKE ? ESCAPE '!' OR mobile_no LIKE ? ESCAPE '!')", [$like, $like]))->orWhereHas('branches', fn ($b) => $b->whereRaw("(company_name LIKE ? ESCAPE '!' OR product_code_prefix LIKE ? ESCAPE '!')", [$like, $like]))),
            'types' => $this->types(),
            'statuses' => $this->statuses(),
        ];
    }

    public function create(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        $types = $this->types();
        $statuses = $this->statuses();

        return [
            'vendor' => new Vendor, 'canActivate' => false,
            'types' => $types,
            'statuses' => $statuses,
            'vendorAccounts' => $this->vendorAccounts(),
            'parentOptions' => Vendor::query()->whereNull('parent_id')->orderBy('company_name')->get(),
            'currentTypeId' => $types->firstWhere('code', 'restaurant')?->id ?? $types->first()?->id,
            'currentStatusId' => $statuses->firstWhere('code', 'inactive')?->id ?? $statuses->first()?->id,
            'currentParentId' => null,
            'currentUserId' => null,
        ];
    }

    public function edit(Request $request, Vendor $vendor): array
    {
        $this->panel->authorizeAdmin($request);

        $types = $this->types();
        $statuses = $this->statuses();
        $excluded = array_merge([$vendor->id], $this->panel->descendantIds($vendor->id));

        return [
            'vendor' => $vendor, 'canActivate' => $vendor->parent_id || Vendor::active()->where('parent_id', $vendor->id)->exists(),
            'types' => $types,
            'statuses' => $statuses,
            'vendorAccounts' => $this->vendorAccounts(),
            // Exclude self and descendants so the vendor hierarchy cannot cycle.
            'parentOptions' => Vendor::query()
                ->whereNull('parent_id')
                ->whereNotIn('id', $excluded)
                ->orderBy('company_name')
                ->get(),
            'currentTypeId' => $vendor->type_id,
            'currentStatusId' => $vendor->status_id,
            'currentParentId' => $vendor->parent_id,
            'currentUserId' => $vendor->user_id,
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
}
