<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SonicSeeder extends Seeder
{
    public function run(): void
    {
        // Upsert by unique code keeps every lookup table idempotent on re-runs.
        $this->seedLookup('um_users_status', [
            'active' => 'Active',
            'inactive' => 'Inactive',
            'suspended' => 'Suspended',
        ]);

        $this->seedVendorTypes([
            'restaurant' => 'Restaurant',
            'grocery' => 'Grocery',
            'pharmacy' => 'Pharmacy',
        ]);

        $this->seedLookup('vn_vendors_status', [
            'active' => 'Active',
            'inactive' => 'Inactive',
            'pending' => 'Pending',
        ]);

        // Shared approval lookup for vendor activities, products, coupons, and offers.
        $this->seedLookup('um_admin_status_for_vendor_activities', [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ]);

        $this->seedLookup('dr_drivers_types', [
            'car' => 'Car',
            'motorcycle' => 'Motorcycle',
            'bicycle' => 'Bicycle',
        ]);

        $this->seedLookup('dr_drivers_status', [
            'active' => 'Active',
            'inactive' => 'Inactive',
            'suspended' => 'Suspended',
        ]);

        $this->seedLookup('pm_categories_status', [
            'active' => 'Active',
            'inactive' => 'Inactive',
        ]);

        $this->seedLookup('pm_products_status', [
            'active' => 'Active',
            'inactive' => 'Inactive',
        ]);

        $this->seedLookup('vn_coupons_types', [
            'percentage' => 'Percentage',
            'free_shipping' => 'Free Shipping',
        ]);

        $this->seedLookup('pm_order_status', [
            'pending_payment' => 'Pending Payment',
            'paid' => 'Paid',
            'confirmed' => 'Confirmed',
            'preparing' => 'Preparing',
            'ready' => 'Ready',
            'assigned' => 'Assigned',
            'picked_up' => 'Picked Up',
            'on_the_way' => 'On The Way',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
        ]);

        $now = now();

        DB::table('core_currencies')->upsert([
            [
                'code' => 'ILS',
                'name' => 'Israeli New Shekel',
                'symbol' => '₪',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['code'], ['name', 'symbol', 'updated_at']);

        $this->seedRolesAndPermissions();
        // Staff access is limited to the draft routes of their assigned store.
        $staff = Role::findOrCreate('VendorStaff', 'web');
        foreach (['admin.access', 'vendor.access', 'driver.access'] as $permission) {
            $staff->revokePermissionTo($permission);
        }

        // Spatie caches roles/permissions; clear it after every seed run.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  array<string, string>  $lookup  code => name
     */
    private function seedLookup(string $table, array $lookup): void
    {
        $now = now();
        $rows = [];

        foreach ($lookup as $code => $name) {
            $rows[] = [
                'code' => $code,
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table($table)->upsert($rows, ['code'], ['name', 'updated_at']);
    }

    /**
     * @param  array<string, string>  $lookup  code => name
     */
    private function seedVendorTypes(array $lookup): void
    {
        $now = now();
        $rows = [];

        foreach ($lookup as $code => $name) {
            $rows[] = [
                'code' => $code,
                'name' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('vn_types_of_vendors')->upsert($rows, ['code'], ['name', 'updated_at']);
    }

    private function seedRolesAndPermissions(): void
    {
        // One scoped access permission per web-guard role; admin.access stays Admin-only.
        $roles = [
            'Admin' => 'admin.access',
            'Vendor' => 'vendor.access',
            'User' => 'user.access',
            'Driver' => 'driver.access',
        ];

        $adminAccess = Permission::findOrCreate('admin.access', 'web');

        foreach ($roles as $roleName => $permissionName) {
            $role = Role::findOrCreate($roleName, 'web');
            $permission = $permissionName === 'admin.access'
                ? $adminAccess
                : Permission::findOrCreate($permissionName, 'web');

            // Additive grant keeps custom permissions intact on reseed.
            $role->givePermissionTo($permission);

            // Keep admin.access exclusive to Admin; revoke only that stale grant.
            if ($roleName !== 'Admin') {
                $role->revokePermissionTo($adminAccess);
            }
        }
    }
}
