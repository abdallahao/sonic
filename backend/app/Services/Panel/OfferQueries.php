<?php

namespace App\Services\Panel;

use App\Models\User;
use App\Models\Vendor;
use App\Policies\Panel\OfferAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class OfferQueries
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly OfferAccess $policy,
    ) {}

    public function index(Request $request): array
    {
        $user = $this->panel->panelUser($request);
        $this->panel->authorizePanel($user);
        $isAdmin = $this->panel->isAdmin($user);

        $query = DB::table('vn_offers as offer')
            ->join('vn_vendors as vendor', 'vendor.id', '=', 'offer.vendor_id')
            ->whereNull('offer.deleted_at')
            ->whereNull('vendor.deleted_at');

        // Admins see every offer; vendors only offers owned by their DB-linked vendor.
        if (! $isAdmin) {
            $ownVendor = $this->panel->ownVendor($user);
            if ($ownVendor === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('offer.vendor_id', $ownVendor->id);
            }
        }

        $offers = PanelTable::page($query->orderBy('offer.id')->select([
            'offer.*',
            'vendor.company_name as vendor_name',
        ]), ['vendor.company_name', 'offer.name', 'offer.description', 'offer.code'], ['status' => 'offer.status', 'review' => 'offer.admin_status', 'type' => 'offer.type_id'], 'offer.created_at');

        $productCounts = DB::table('vn_offers_products')
            ->whereIn('offer_id', $offers->pluck('id')->all())
            ->groupBy('offer_id')
            ->selectRaw('offer_id, count(*) as total')
            ->pluck('total', 'offer_id');

        return [
            'offers' => $offers,
            'productCounts' => $productCounts,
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
        abort_if(! $isAdmin && ! $this->panel->vendorIsActive($ownVendor), 403);

        $offer = (object) [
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

        return $this->formData($user, $isAdmin, $offer, null, $ownVendor);
    }

    public function edit(Request $request, int $offer): array
    {
        $user = $this->panel->panelUser($request);
        $row = $this->policy->authorizeOffer($user, $offer, 'update');
        $isAdmin = $this->panel->isAdmin($user);
        $ownVendor = $isAdmin ? $this->findVendor((int) $row->vendor_id) : $this->panel->ownVendor($user);

        abort_if(! $isAdmin && $ownVendor === null, 403);
        abort_if(! $isAdmin && ! $this->panel->vendorIsActive($ownVendor), 403);

        $selectedProductIds = DB::table('vn_offers_products')
            ->where('offer_id', $row->id)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $this->formData(
            $user,
            $isAdmin,
            $row,
            $selectedProductIds,
            $isAdmin ? null : $ownVendor,
        );
    }

    private function findVendor(int $id): ?Vendor
    {
        return Vendor::query()
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();
    }

    private function formData(
        User $user,
        bool $isAdmin,
        object $offer,
        ?array $selectedProductIds,
        ?Vendor $ownVendor,
    ): array {
        $currentVendorId = $isAdmin ? $offer->vendor_id : $ownVendor?->id;

        return [
            'offer' => $offer,
            'isEdit' => $offer->id !== null,
            'types' => $this->types(),
            'adminStatuses' => $this->panel->adminStatuses(),
            'statuses' => collect([
                (object) ['value' => 1, 'code' => 'active', 'name' => 'Active'],
                (object) ['value' => 0, 'code' => 'inactive', 'name' => 'Inactive'],
            ]),
            'vendors' => $isAdmin ? $this->panel->activeVendors() : collect(),
            'products' => $this->productsFor($user, $isAdmin, $currentVendorId),
            'selectedProductIds' => $selectedProductIds ?? [],
            'isAdmin' => $isAdmin,
            'currentVendorId' => $currentVendorId,
            'vendorName' => $isAdmin ? null : $ownVendor?->company_name,
        ];
    }

    private function productsFor(User $user, bool $isAdmin, ?int $vendorId): Collection
    {
        $query = DB::table('pm_products as product')
            ->join('vn_vendors as vendor', 'vendor.id', '=', 'product.vendor_id')
            ->whereNull('product.deleted_at')
            ->whereNull('vendor.deleted_at');

        // Vendors may only pick their own products; Admin sees all with vendor labels.
        if (! $isAdmin) {
            $ownVendor = $this->panel->ownVendor($user);
            if ($ownVendor === null) {
                return collect();
            }
            $query->where('product.vendor_id', $ownVendor->id);
        } elseif ($vendorId !== null) {
            // Keep the owning vendor's products first; server validation still checks ownership.
            $query->orderByRaw('case when product.vendor_id = ? then 0 else 1 end', [(int) $vendorId]);
        }

        return $query->orderBy('product.id')->get([
            'product.id',
            'product.name',
            'product.vendor_id',
            'vendor.company_name as vendor_name',
        ]);
    }

    private function types(): Collection
    {
        return DB::table('vn_coupons_types')
            ->whereIn('code', ['percentage', 'free_shipping'])
            ->orderBy('id')
            ->get(['id', 'code', 'name']);
    }
}
