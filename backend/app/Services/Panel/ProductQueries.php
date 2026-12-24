<?php

namespace App\Services\Panel;

use App\Models\Product;
use App\Policies\Panel\ProductAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ProductQueries
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly ProductAccess $policy,
    ) {}

    public function index(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $showTrashed = $request->boolean('trashed');
        $isAdmin = $this->panel->isAdmin($user);

        $query = ($showTrashed ? Product::onlyTrashed() : Product::query())
            ->with(['category', 'vendor', 'variations']);

        $trashedQuery = Product::onlyTrashed();

        // Admins see every product; vendors only see products owned by their DB-linked vendor.
        if (! $isAdmin) {
            $scopeVendor = fn ($vendor) => $vendor->where('user_id', $user->getAuthIdentifier());
            $query->whereHas('vendor', $scopeVendor);
            $trashedQuery->whereHas('vendor', $scopeVendor);
        }

        return [
            'products' => PanelTable::page($query->orderBy('id'), ['product_code', 'name', 'description'], ['status' => 'status_id', 'review' => 'admin_status']),
            'categories' => $this->activeCategories($isAdmin ? null : (int) $this->panel->ownVendor($user)?->id),
            'currencies' => $this->currencies(),
            'statuses' => $this->statuses(),
            'adminStatuses' => $this->panel->adminStatuses(),
            'isAdmin' => $isAdmin,
            'showTrashed' => $showTrashed,
            'trashedCount' => $trashedQuery->count(),
        ];
    }

    public function create(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);

        return [
            'product' => new Product,
            'categories' => $this->activeCategories($isAdmin ? null : (int) $this->panel->ownVendor($user)?->id),
            'currencies' => $this->currencies(),
            'statuses' => $this->statuses(),
            'adminStatuses' => $this->panel->adminStatuses(),
            'vendors' => $isAdmin ? $this->panel->activeVendors() : collect(),
            'isAdmin' => $isAdmin,
            'currentVendorId' => $ownVendor?->id,
            'vendorName' => $ownVendor?->company_name,
            'currentStatusId' => $this->panel->lookupId('pm_products_status', 'active'),
            'currentAdminStatusId' => $this->panel->lookupId('um_admin_status_for_vendor_activities', 'pending'),
        ];
    }

    public function edit(Request $request, Product $product): array
    {
        $user = $this->panel->panelUser($request);
        $this->policy->authorizeProduct($user, 'update', $product);

        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? null : $this->panel->ownVendor($user);

        return [
            'product' => $product,
            'categories' => $this->activeCategories($isAdmin ? null : (int) $this->panel->ownVendor($user)?->id),
            'currencies' => $this->currencies(),
            'statuses' => $this->statuses(),
            'adminStatuses' => $this->panel->adminStatuses(),
            'vendors' => $isAdmin ? $this->panel->activeVendors() : collect(),
            'isAdmin' => $isAdmin,
            'currentVendorId' => $isAdmin ? $product->vendor_id : $ownVendor?->id,
            'vendorName' => $isAdmin ? null : ($product->vendor?->company_name ?? $ownVendor?->company_name),
            'currentStatusId' => $product->status_id,
            'currentAdminStatusId' => $product->admin_status,
        ];
    }

    public function activeCategories(?int $vendorId = null): Collection
    {
        return DB::table('pm_categories as category')
            ->join('pm_categories_status as status', 'status.id', '=', 'category.status_id')
            ->join('vn_types_of_vendors as type', 'type.id', '=', 'category.vendor_type')
            ->whereNull('category.deleted_at')->when($vendorId !== null, fn ($q) => $q->where(fn ($c) => $c->whereNull('category.vendor_id')->orWhere('category.vendor_id', $vendorId)))
            ->where('status.code', 'active')
            ->where('type.is_active', true)
            ->orderBy('category.name')
            ->get(['category.id', 'category.name', 'category.vendor_type']);
    }

    public function currencies(): Collection
    {
        return DB::table('core_currencies')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'symbol']);
    }

    private function statuses(): Collection
    {
        return DB::table('pm_products_status')->orderBy('id')->get();
    }
}
