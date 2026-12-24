<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\SonicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    use RefreshDatabase;

    private int $currencyId;

    private int $vendorTypeId;

    private int $vendorActiveId;

    private int $categoryActiveId;

    private int $productActiveId;

    private int $productInactiveId;

    private int $categoryInactiveId;

    private int $approvedId;

    private int $pendingId;

    private int $productSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SonicSeeder::class);

        $this->currencyId = $this->lookupId('core_currencies', 'ILS');
        $this->vendorTypeId = $this->lookupId('vn_types_of_vendors', 'restaurant');
        $this->vendorActiveId = $this->lookupId('vn_vendors_status', 'active');
        $this->categoryActiveId = $this->lookupId('pm_categories_status', 'active');
        $this->productActiveId = $this->lookupId('pm_products_status', 'active');
        $this->productInactiveId = $this->lookupId('pm_products_status', 'inactive');
        $this->categoryInactiveId = $this->lookupId('pm_categories_status', 'inactive');
        $this->approvedId = $this->lookupId('um_admin_status_for_vendor_activities', 'approved');
        $this->pendingId = $this->lookupId('um_admin_status_for_vendor_activities', 'pending');
    }

    public function test_index_returns_only_visible_products_with_public_fields_and_variations(): void
    {
        $owner = User::factory()->create();
        $vendor = $this->createVendor($owner);
        $category = $this->createCategory();
        $visible = $this->createProduct($vendor, $category, ['name' => 'Visible Pizza']);
        $variation = ProductVariation::create([
            'product_id' => $visible->id,
            'price' => 12.50,
            'quantity' => 7,
        ]);

        $this->createProduct($vendor, $category, ['status_id' => $this->productInactiveId]);
        $this->createProduct($vendor, $category, ['admin_status' => $this->pendingId]);
        $this->createProduct($vendor, $category, ['deactivated' => now()]);
        $this->createProduct($vendor, $this->createCategory(['status_id' => $this->categoryInactiveId]));
        $this->createProduct($vendor, $category)->delete();

        $response = $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('data.0.name', 'Visible Pizza')
            ->assertJsonPath('data.0.variations.0.id', $variation->id)
            ->assertJsonPath('data.0.variations.0.price', 12.50)
            ->assertJsonPath('data.0.variations.0.quantity', 7);

        foreach (['currency_id', 'status_id', 'admin_status', 'deactivated', 'deleted_at', 'created_at', 'updated_at'] as $private) {
            $response->assertJsonMissingPath('data.0.'.$private);
        }

        foreach (['product_id', 'deleted_at', 'created_at', 'updated_at'] as $private) {
            $response->assertJsonMissingPath('data.0.variations.0.'.$private);
        }
    }

    public function test_index_searches_filters_paginates_and_rejects_invalid_input(): void
    {
        $owner = User::factory()->create();
        $vendorOne = $this->createVendor($owner, ['company_name' => 'Vendor One']);
        $vendorTwo = $this->createVendor($owner, ['company_name' => 'Vendor Two']);
        $categoryOne = $this->createCategory(['name' => 'Category One']);
        $categoryTwo = $this->createCategory(['name' => 'Category Two']);

        $pizzaOne = $this->createProduct($vendorOne, $categoryOne, ['name' => 'Pizza One']);
        $pizzaTwo = $this->createProduct($vendorOne, $categoryOne, ['name' => 'Pizza Two']);
        $this->createProduct($vendorTwo, $categoryTwo, ['name' => 'Burger']);

        $this->getJson('/api/v1/products?name=Pizza&per_page=1&page=1')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.id', $pizzaOne->id);

        $this->getJson('/api/v1/products?name=Pizza&per_page=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pizzaTwo->id);

        $this->getJson('/api/v1/products?category_id='.$categoryTwo->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Burger');

        $this->getJson('/api/v1/products?vendor_id='.$vendorOne->id)
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/products?category_id=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);

        $this->getJson('/api/v1/products?vendor_id=999999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vendor_id']);

        $this->getJson('/api/v1/products?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_show_returns_visible_product_and_rejects_hidden_or_missing_products(): void
    {
        $owner = User::factory()->create();
        $vendor = $this->createVendor($owner);
        $category = $this->createCategory();
        $product = $this->createProduct($vendor, $category, ['name' => 'Shown Product']);
        $variation = ProductVariation::create([
            'product_id' => $product->id,
            'price' => 25.50,
            'quantity' => 3,
        ]);

        $response = $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('id', $product->id)
            ->assertJsonPath('name', 'Shown Product')
            ->assertJsonPath('variations.0.id', $variation->id)
            ->assertJsonPath('variations.0.price', 25.5)
            ->assertJsonPath('variations.0.quantity', 3);

        foreach (['currency_id', 'status_id', 'admin_status', 'deactivated', 'deleted_at', 'created_at', 'updated_at'] as $private) {
            $response->assertJsonMissingPath($private);
        }

        $inactive = $this->createProduct($vendor, $category, ['status_id' => $this->productInactiveId]);
        $pending = $this->createProduct($vendor, $category, ['admin_status' => $this->pendingId]);
        $deactivated = $this->createProduct($vendor, $category, ['deactivated' => now()]);
        $deleted = $this->createProduct($vendor, $category);
        $deleted->delete();

        $this->getJson('/api/v1/products/'.$inactive->id)->assertNotFound();
        $this->getJson('/api/v1/products/'.$pending->id)->assertNotFound();
        $this->getJson('/api/v1/products/'.$deactivated->id)->assertNotFound();
        $this->getJson('/api/v1/products/'.$deleted->id)->assertNotFound();
        $this->getJson('/api/v1/products/999999')->assertNotFound();
    }

    private function lookupId(string $table, string $code): int
    {
        return (int) DB::table($table)->where('code', $code)->value('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createVendor(User $user, array $overrides = []): Vendor
    {
        return Vendor::create(array_merge([
            'company_name' => 'Product Vendor',
            'description' => 'Product vendor description',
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createCategory(array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => 'Product Category',
            'description' => 'Product category description',
            'parent_id' => null,
            'vendor_type' => $this->vendorTypeId,
            'status_id' => $this->categoryActiveId,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createProduct(Vendor $vendor, Category $category, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'product_code' => 'P-'.(++$this->productSequence),
            'name' => 'Product',
            'description' => 'Product description',
            'category_id' => $category->id,
            'vendor_id' => $vendor->id,
            'currency_id' => $this->currencyId,
            'status_id' => $this->productActiveId,
            'admin_status' => $this->approvedId,
            'deactivated' => null,
        ], $overrides));
    }
}
