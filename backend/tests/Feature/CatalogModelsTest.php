<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Driver;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\SonicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogModelsTest extends TestCase
{
    use RefreshDatabase;

    private int $currencyId;

    private int $vendorTypeId;

    private int $vendorActiveId;

    private int $vendorInactiveId;

    private int $productActiveId;

    private int $productInactiveId;

    private int $categoryActiveId;

    private int $categoryInactiveId;

    private int $approvedId;

    private int $pendingId;

    private int $driverTypeId;

    private int $driverActiveId;

    private int $productSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SonicSeeder::class);

        $this->currencyId = (int) DB::table('core_currencies')->where('code', 'ILS')->value('id');
        $this->vendorTypeId = (int) DB::table('vn_types_of_vendors')->where('code', 'restaurant')->value('id');
        $this->vendorActiveId = $this->lookupId('vn_vendors_status', 'active');
        $this->vendorInactiveId = $this->lookupId('vn_vendors_status', 'inactive');
        $this->productActiveId = $this->lookupId('pm_products_status', 'active');
        $this->productInactiveId = $this->lookupId('pm_products_status', 'inactive');
        $this->categoryActiveId = $this->lookupId('pm_categories_status', 'active');
        $this->categoryInactiveId = $this->lookupId('pm_categories_status', 'inactive');
        $this->approvedId = $this->lookupId('um_admin_status_for_vendor_activities', 'approved');
        $this->pendingId = $this->lookupId('um_admin_status_for_vendor_activities', 'pending');
        $this->driverTypeId = $this->lookupId('dr_drivers_types', 'car');
        $this->driverActiveId = $this->lookupId('dr_drivers_status', 'active');
    }

    public function test_models_map_tables_soft_deletes_locations_and_relations(): void
    {
        $owner = User::factory()->create();
        $branchOwner = User::factory()->create();
        $driverUser = User::factory()->create();

        $vendor = $this->createVendor($owner);
        $branch = $this->createVendor($branchOwner, ['parent_id' => $vendor->id]);
        $category = $this->createCategory();
        $product = $this->createProduct($vendor, $category);
        $variation = ProductVariation::create([
            'product_id' => $product->id,
            'quantity' => 7,
            'price' => 12.50,
        ]);
        $driver = Driver::create([
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'driving_license_no' => 'LIC-001',
            'driving_license_ended' => '2030-01-01',
            'user_id' => $driverUser->id,
            'type_id' => $this->driverTypeId,
            'status_id' => $this->driverActiveId,
            'deactivated' => null,
        ]);

        $this->assertSame('vn_vendors', $vendor->getTable());
        $this->assertSame('pm_categories', $category->getTable());
        $this->assertSame('pm_products', $product->getTable());
        $this->assertSame('pm_product_variations', $variation->getTable());
        $this->assertSame('dr_drivers', $driver->getTable());

        $this->assertSame(['lat' => 31.95, 'lng' => 35.91], $vendor->fresh()->location);
        $this->assertSame(['lat' => 31.90, 'lng' => 35.20], $driver->fresh()->location);

        $this->assertTrue($vendor->user->is($owner));
        $this->assertTrue($branch->parent->is($vendor));
        $this->assertTrue($vendor->branches->contains($branch));
        $this->assertTrue($vendor->products->contains($product));
        $this->assertTrue($product->vendor->is($vendor));
        $this->assertTrue($product->category->is($category));
        $this->assertTrue($product->variations->contains($variation));
        $this->assertTrue($variation->product->is($product));
        $this->assertTrue($category->products->contains($product));
        $this->assertTrue($driver->user->is($driverUser));

        $vendor->delete();
        $branch->delete();
        $category->delete();
        $product->delete();
        $variation->delete();
        $driver->delete();

        $this->assertSoftDeleted('vn_vendors', ['id' => $vendor->id]);
        $this->assertSoftDeleted('vn_vendors', ['id' => $branch->id]);
        $this->assertSoftDeleted('pm_categories', ['id' => $category->id]);
        $this->assertSoftDeleted('pm_products', ['id' => $product->id]);
        $this->assertSoftDeleted('pm_product_variations', ['id' => $variation->id]);
        $this->assertSoftDeleted('dr_drivers', ['id' => $driver->id]);
    }

    public function test_visible_scope_returns_only_active_approved_products(): void
    {
        $owner = User::factory()->create();
        $vendor = $this->createVendor($owner);
        $category = $this->createCategory();
        $visible = $this->createProduct($vendor, $category);

        $this->createProduct($vendor, $category, ['status_id' => $this->productInactiveId]);
        $this->createProduct($vendor, $category, ['admin_status' => $this->pendingId]);
        $this->createProduct($vendor, $category, ['deactivated' => now()]);

        $inactiveCategory = $this->createCategory(['status_id' => $this->categoryInactiveId]);
        $this->createProduct($vendor, $inactiveCategory);

        $deletedCategory = $this->createCategory();
        $this->createProduct($vendor, $deletedCategory);
        $deletedCategory->delete();

        $inactiveVendor = $this->createVendor($owner, ['status_id' => $this->vendorInactiveId]);
        $this->createProduct($inactiveVendor, $category);

        $deactivatedVendor = $this->createVendor($owner, ['deactivated' => now()]);
        $this->createProduct($deactivatedVendor, $category);

        $inactiveTypeId = DB::table('vn_types_of_vendors')->insertGetId([
            'code' => 'inactive-type',
            'name' => 'Inactive Type',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $inactiveTypeVendor = $this->createVendor($owner, ['type_id' => $inactiveTypeId]);
        $this->createProduct($inactiveTypeVendor, $category);

        $deletedProduct = $this->createProduct($vendor, $category);
        $deletedProduct->delete();

        $visibleIds = Product::visible()->orderBy('id')->pluck('id')->all();

        $this->assertSame([$visible->id], $visibleIds);
    }

    private function lookupId(string $table, string $code): int
    {
        return (int) DB::table($table)->where('code', $code)->value('id');
    }

    private function createVendor(User $user, array $overrides = []): Vendor
    {
        return Vendor::create(array_merge([
            'company_name' => 'Catalog Vendor',
            'description' => 'Catalog vendor description',
            'location' => ['lat' => 31.95, 'lng' => 35.91],
            'maximum_distance' => 15,
            'starting_time' => '08:00:00',
            'closing_time' => '22:00:00',
            'parent_id' => null,
            'user_id' => $user->id,
            'type_id' => $this->vendorTypeId,
            'status_id' => $this->vendorActiveId,
            'deactivated' => null,
        ], $overrides));
    }

    private function createCategory(array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => 'Catalog Category',
            'description' => 'Catalog category description',
            'parent_id' => null,
            'vendor_type' => $this->vendorTypeId,
            'status_id' => $this->categoryActiveId,
        ], $overrides));
    }

    private function createProduct(Vendor $vendor, Category $category, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'product_code' => 'P-'.(++$this->productSequence),
            'name' => 'Catalog Product',
            'description' => 'Catalog product description',
            'category_id' => $category->id,
            'vendor_id' => $vendor->id,
            'currency_id' => $this->currencyId,
            'status_id' => $this->productActiveId,
            'admin_status' => $this->approvedId,
            'deactivated' => null,
        ], $overrides));
    }
}
