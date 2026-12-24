<?php

namespace Tests\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\SonicSeeder;
use Illuminate\Support\Facades\DB;

trait BuildsCatalog
{
    private int $catalogSequence = 0;

    /** @var array<string, int> */
    private array $catalogLookupCache = [];

    protected function seedCatalog(): void
    {
        $this->seed(SonicSeeder::class);
        $this->catalogLookupCache = [];
    }

    protected function catalogLookupId(string $table, string $code): int
    {
        $key = $table.':'.$code;

        return $this->catalogLookupCache[$key] ??= (int) DB::table($table)
            ->where('code', $code)
            ->value('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createBuyer(array $overrides = []): User
    {
        $user = User::factory()->create($overrides);

        $user->forceFill([
            'status_id' => $this->catalogLookupId('um_users_status', 'active'),
        ])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createVendor(User|array|null $owner = null, array $overrides = []): Vendor
    {
        // Allow createVendor(['company_name' => ...]) shorthand without an owner fixture.
        if (is_array($owner)) {
            $overrides = $owner;
            $owner = null;
        }

        $owner ??= User::factory()->create();

        return Vendor::create(array_merge([
            'company_name' => 'Catalog Vendor',
            'description' => 'Catalog vendor description',
            'location' => ['lat' => 31.95, 'lng' => 35.91],
            'maximum_distance' => 15,
            'starting_time' => '00:00:00',
            'closing_time' => '00:00:00',
            'parent_id' => null,
            'user_id' => $owner->id,
            'type_id' => $this->catalogLookupId('vn_types_of_vendors', 'restaurant'),
            'status_id' => $this->catalogLookupId('vn_vendors_status', 'active'),
            'deactivated' => null,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createCategory(array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => 'Catalog Category',
            'description' => 'Catalog category description',
            'parent_id' => null,
            'vendor_type' => $this->catalogLookupId('vn_types_of_vendors', 'restaurant'),
            'status_id' => $this->catalogLookupId('pm_categories_status', 'active'),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createProduct(Vendor $vendor, Category|array|null $category = null, array $overrides = []): Product
    {
        // Allow omitting the category and passing overrides directly.
        if (is_array($category)) {
            $overrides = $category;
            $category = null;
        }

        $category ??= $this->createCategory();

        return Product::create(array_merge([
            'product_code' => 'P-'.(++$this->catalogSequence),
            'name' => 'Catalog Product',
            'description' => 'Catalog product description',
            'category_id' => $category->id,
            'vendor_id' => $vendor->id,
            'currency_id' => $this->catalogLookupId('core_currencies', 'ILS'),
            'status_id' => $this->catalogLookupId('pm_products_status', 'active'),
            'admin_status' => $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved'),
            'deactivated' => null,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createVariation(Product $product, array $overrides = []): ProductVariation
    {
        return ProductVariation::create(array_merge([
            'product_id' => $product->id,
            'quantity' => 10,
            'price' => 10.00,
        ], $overrides));
    }
}
