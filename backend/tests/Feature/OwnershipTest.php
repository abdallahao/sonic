<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class OwnershipTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
    }

    public function test_vendor_policies_enforce_database_ownership_admin_access_and_reject_spoofed_ids(): void
    {
        $ownerA = $this->userWithRole('Vendor');
        $ownerB = $this->userWithRole('Vendor');
        $vendorA = $this->createVendor($ownerA);
        $vendorB = $this->createVendor($ownerB);
        $productA = $this->createProduct($vendorA);
        $productB = $this->createProduct($vendorB);
        $admin = $this->userWithRole('Admin');
        $buyer = $this->userWithRole('User');

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue(Gate::forUser($ownerA)->allows($ability, $vendorA));
            $this->assertTrue(Gate::forUser($ownerA)->allows($ability, $productA));
            $this->assertTrue(Gate::forUser($admin)->allows($ability, $vendorA));
            $this->assertTrue(Gate::forUser($admin)->allows($ability, $productB));

            $this->assertFalse(Gate::forUser($ownerA)->allows($ability, $vendorB));
            $this->assertFalse(Gate::forUser($ownerA)->allows($ability, $productB));
            $this->assertFalse(Gate::forUser($buyer)->allows($ability, $productA));
            $this->assertFalse(Gate::forUser($buyer)->allows($ability, $vendorA));
        }

        // Spoofed ownership fields on loaded objects must not grant access.
        $spoofedProduct = Product::query()->findOrFail($productB->id);
        $spoofedProduct->vendor_id = $vendorA->id;
        $spoofedVendor = Vendor::query()->findOrFail($vendorB->id);
        $spoofedVendor->user_id = $ownerA->id;

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertFalse(Gate::forUser($ownerA)->allows($ability, $spoofedProduct));
            $this->assertFalse(Gate::forUser($ownerA)->allows($ability, $spoofedVendor));
        }
    }

    public function test_policies_exclude_soft_deleted_products_vendors_and_their_vendor_owners(): void
    {
        $owner = $this->userWithRole('Vendor');
        $admin = $this->userWithRole('Admin');
        $deletedProduct = $this->createProduct($this->createVendor($owner));
        $deletedProduct->delete();

        $deletedVendor = $this->createVendor($owner);
        $productOfDeletedVendor = $this->createProduct($deletedVendor);
        $deletedVendor->delete();

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertFalse(Gate::forUser($owner)->allows($ability, $deletedProduct));
            $this->assertFalse(Gate::forUser($admin)->allows($ability, $deletedProduct));
            $this->assertFalse(Gate::forUser($owner)->allows($ability, $deletedVendor));
            $this->assertFalse(Gate::forUser($admin)->allows($ability, $deletedVendor));
            $this->assertFalse(Gate::forUser($owner)->allows($ability, $productOfDeletedVendor));
            $this->assertFalse(Gate::forUser($admin)->allows($ability, $productOfDeletedVendor));
        }
    }

    private function userWithRole(string $role): User
    {
        $user = $this->createBuyer();
        $user->assignRole($role);

        return $user;
    }
}
