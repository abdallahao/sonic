<?php

namespace App\Services\Panel;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class PanelContext
{
    public function panelUser(Request $request): User
    {
        $user = $request->user('web');
        abort_if($user === null, 403);

        return $user;
    }

    public function authorizePanel(User $user): void
    {
        abort_unless($this->isAdmin($user) || $this->isVendor($user), 403);
    }

    public function isAdmin(User $user): bool
    {
        return $user->hasRole('Admin', 'web');
    }

    public function isVendor(User $user): bool
    {
        return $user->hasRole('Vendor', 'web');
    }

    public function ownVendor(User $user): ?Vendor
    {
        return Vendor::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();
    }

    public function vendorIsActive(Vendor $vendor): bool
    {
        return $vendor->deactivated === null
            && $this->lookupId('vn_vendors_status', 'active') === (int) $vendor->status_id
            && DB::table('vn_types_of_vendors')
                ->where('id', $vendor->type_id)
                ->where('is_active', true)
                ->exists();
    }

    public function adminStatuses(): Collection
    {
        return DB::table('um_admin_status_for_vendor_activities')->orderBy('id')->get(['id', 'code', 'name']);
    }

    public function activeVendors(): Collection
    {
        return DB::table('vn_vendors as vendor')
            ->join('vn_vendors_status as status', 'status.id', '=', 'vendor.status_id')
            ->join('vn_types_of_vendors as type', 'type.id', '=', 'vendor.type_id')
            ->whereNull('vendor.deleted_at')
            ->whereNull('vendor.deactivated')
            ->where('status.code', 'active')
            ->where('type.is_active', true)
            ->orderBy('vendor.company_name')
            ->get(['vendor.id', 'vendor.company_name']);
    }

    public function lookupId(string $table, string $code): ?int
    {
        $id = DB::table($table)->where('code', $code)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    public function descendantIds(int $vendorId): array
    {
        $children = DB::table('vn_vendors')
            ->get(['id', 'parent_id'])
            ->groupBy(fn (object $vendor): int => (int) ($vendor->parent_id ?? 0));

        $result = [];
        $stack = [$vendorId];

        while ($stack !== []) {
            $id = (int) array_pop($stack);
            foreach ($children->get($id, []) as $child) {
                $childId = (int) $child->id;
                if ($childId === $vendorId || in_array($childId, $result, true)) {
                    continue;
                }
                $result[] = $childId;
                $stack[] = $childId;
            }
        }

        return $result;
    }

    public function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user('web')?->hasRole('Admin', 'web') === true, 403);
    }
}
