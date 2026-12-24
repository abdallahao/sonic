<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class VendorPolicy
{
    public function view(User $user, object $vendor): bool
    {
        return $this->allows($user, $vendor);
    }

    public function update(User $user, object $vendor): bool
    {
        return $this->allows($user, $vendor);
    }

    public function delete(User $user, object $vendor): bool
    {
        return $this->allows($user, $vendor);
    }

    private function allows(User $user, object $vendor): bool
    {
        $vendorId = $this->id($vendor);

        if ($vendorId === null) {
            return false;
        }

        // Query DB ownership; caller-supplied user_id on the object is never trusted.
        // Soft-deleted vendors are never accessible.
        $ownerId = DB::table('vn_vendors')
            ->where('id', $vendorId)
            ->whereNull('deleted_at')
            ->value('user_id');

        if ($ownerId === null) {
            return false;
        }

        if ($user->hasRole('Admin', 'web')) {
            return true;
        }

        return $user->hasRole('Vendor', 'web')
            && (int) $ownerId === (int) $user->getAuthIdentifier();
    }

    private function id(object $vendor): ?int
    {
        if (! isset($vendor->id) || ! is_numeric($vendor->id)) {
            return null;
        }

        $id = (int) $vendor->id;

        return $id > 0 ? $id : null;
    }
}
