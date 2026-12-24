<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductPolicy
{
    public function view(User $user, object $product): bool
    {
        return $this->allows($user, $product);
    }

    public function update(User $user, object $product): bool
    {
        return $this->allows($user, $product);
    }

    public function delete(User $user, object $product): bool
    {
        return $this->allows($user, $product);
    }

    private function allows(User $user, object $product): bool
    {
        $productId = $this->id($product);

        if ($productId === null) {
            return false;
        }

        // Resolve owner through DB joins; spoofed vendor_id on the object is ignored.
        // Soft-deleted products and vendors are never accessible.
        $ownerId = DB::table('pm_products')
            ->join('vn_vendors', 'vn_vendors.id', '=', 'pm_products.vendor_id')
            ->where('pm_products.id', $productId)
            ->whereNull('pm_products.deleted_at')
            ->whereNull('vn_vendors.deleted_at')
            ->value('vn_vendors.user_id');

        if ($ownerId === null) {
            return false;
        }

        if ($user->hasRole('Admin', 'web')) {
            return true;
        }

        return $user->hasRole('Vendor', 'web')
            && (int) $ownerId === (int) $user->getAuthIdentifier();
    }

    private function id(object $product): ?int
    {
        if (! isset($product->id) || ! is_numeric($product->id)) {
            return null;
        }

        $id = (int) $product->id;

        return $id > 0 ? $id : null;
    }
}
