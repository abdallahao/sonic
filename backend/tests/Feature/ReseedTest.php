<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReseedTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseed_keeps_custom_permission_and_removes_unauthorized_vendor_access(): void
    {
        $this->seed(DatabaseSeeder::class);

        $vendor = Role::findByName('Vendor', 'web');
        $customPermission = Permission::create([
            'name' => 'vendor.custom',
            'guard_name' => 'web',
        ]);

        // Simulate manual customization before the next deploy re-seeds.
        $vendor->givePermissionTo([$customPermission, 'admin.access']);
        Role::findByName('VendorStaff', 'web')->givePermissionTo(['admin.access', 'vendor.access']);
        $this->assertTrue($vendor->hasPermissionTo('vendor.custom'));
        $this->assertTrue($vendor->hasPermissionTo('admin.access'));

        $this->seed(DatabaseSeeder::class);

        $vendor = Role::findByName('Vendor', 'web');

        // Seeder is additive: custom permission grant survives, but stale admin.access is revoked.
        $this->assertDatabaseHas('um_permissions', ['name' => 'vendor.custom']);
        $this->assertTrue($vendor->hasPermissionTo('vendor.custom'));
        $this->assertTrue($vendor->hasPermissionTo('vendor.access'));
        $this->assertFalse($vendor->hasPermissionTo('admin.access'));

        $this->assertSame(5, Role::query()->count());
        $staff = Role::findByName('VendorStaff', 'web');
        $this->assertFalse($staff->hasPermissionTo('admin.access'));
        $this->assertFalse($staff->hasPermissionTo('vendor.access'));
        $this->assertSame(10, DB::table('pm_order_status')->count());
        $this->assertSame(1, DB::table('core_currencies')->where('code', 'ILS')->count());
        $this->assertSame(1, DB::table('core_currencies')->count());
    }
}
