<?php

namespace App\Policies\Panel;

use App\Models\User;
use App\Models\Vendor;

final class SubVendorAccess
{
    public function authorizeBranch(User $user, bool $isAdmin, Vendor $branch, ?Vendor $ownVendor): void
    {
        if ($isAdmin) {
            return;
        }

        // Vendors may only touch direct children of their own top-level vendor row.
        abort_if(
            $ownVendor === null
            || $branch->parent_id === null
            || (int) $branch->parent_id !== (int) $ownVendor->id,
            403
        );
    }
}
