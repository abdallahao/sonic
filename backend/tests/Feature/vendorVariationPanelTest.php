<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class vendorVariationPanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
    }

    private function activeUser(string $role): User
    {
        $user = $this->createBuyer();
        $user->assignRole($role);

        return $user;
    }

    private function createAttributeType(string $name, array $categoryIds): int
    {
        $now = now();
        $typeId = (int) DB::table('pm_product_attribute_types')->insertGetId([
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($categoryIds as $categoryId) {
            DB::table('pm_product_category_attribute_types')->insert([
                'category_id' => $categoryId,
                'attribute_type_id' => $typeId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $typeId;
    }

    private function createAttributeValue(int $typeId, string $name): int
    {
        $now = now();

        return (int) DB::table('pm_product_attribute_type_values')->insertGetId([
            'attribute_type_id' => $typeId,
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Product $product, array $overrides = []): array
    {
        return array_merge([
            'product_id' => $product->id,
            'price' => '12.50',
            'quantity' => 5,
            'attributes' => [],
        ], $overrides);
    }

    public function test_batch_variations_updates_and_creates_for_the_same_product(): void
    {
        $owner = $this->activeUser('Vendor');
        $product = $this->createProduct($this->createVendor($owner));
        $existing = $this->createVariation($product, ['price' => '8.00', 'quantity' => 1]);

        $this->actingAs($owner, 'web')->post('/dashboard/variations', [
            'product_id' => $product->id,
            'rows' => [
                ['id' => $existing->id, 'price' => '10.25', 'quantity' => 4],
                ['price' => '14.50', 'quantity' => 0],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(['price' => '10.25', 'quantity' => 4], $existing->refresh()->only(['price', 'quantity']));
        $created = $product->variations()->whereKeyNot($existing->id)->sole();
        $this->assertSame(['price' => '14.50', 'quantity' => 0], $created->only(['price', 'quantity']));
    }

    public function test_batch_variations_rejects_another_product_id_without_partial_writes(): void
    {
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $product = $this->createProduct($vendor);
        $original = ['price' => '8.00', 'quantity' => 3];
        $existing = $this->createVariation($product, $original);
        $other = $this->createVariation($this->createProduct($vendor), $original);

        $this->actingAs($owner, 'web')->post('/dashboard/variations', [
            'product_id' => $product->id,
            'rows' => [
                ['id' => $existing->id, 'price' => '9.00', 'quantity' => 5],
                ['price' => '7.00', 'quantity' => 1],
                ['id' => $other->id, 'price' => '6.00', 'quantity' => 2],
            ],
        ])->assertForbidden();

        $this->assertSame(1, $product->variations()->count());
        $this->assertSame($original, $existing->refresh()->only(['price', 'quantity']));
        $this->assertSame($original, $other->refresh()->only(['price', 'quantity']));
    }

    public function test_inventory_bulk_and_undo_change_both_price_and_quantity(): void
    {
        $owner = $this->activeUser('Vendor');
        $product = $this->createProduct($this->createVendor($owner));
        $original = ['price' => '15.25', 'quantity' => 8];
        $variation = $this->createVariation($product, $original);

        $this->actingAs($owner, 'web')->post('/dashboard/inventory/bulk', [
            'prices' => [$variation->id => '20.50'],
            'quantities' => [$variation->id => 0],
        ])->assertSessionHasNoErrors()->assertRedirect()->assertSessionHas('undo.url');

        $this->assertSame(['price' => '20.50', 'quantity' => 0], $variation->refresh()->only(['price', 'quantity']));
        $this->post(session('undo.url'))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($original, $variation->refresh()->only(['price', 'quantity']));
    }

    public function test_guests_non_panel_roles_and_orphan_vendors_are_rejected(): void
    {
        $buyer = $this->activeUser('User');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $product = $this->createProduct($vendor);
        $orphan = $this->activeUser('Vendor');

        $this->get(route('dash.variations.index'))->assertRedirect(route('login'));

        $this->actingAs($buyer, 'web')
            ->get(route('dash.variations.index'))
            ->assertForbidden();

        $this->actingAs($buyer, 'web')
            ->post(route('dash.variations.store'), $this->payload($product))
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->get(route('dash.variations.create'))
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->post(route('dash.variations.store'), $this->payload($product))
            ->assertForbidden();

        $this->assertDatabaseCount('pm_product_variations', 0);
    }

    public function test_admin_and_vendor_are_scoped_and_cross_vendor_writes_are_rejected(): void
    {
        $admin = $this->activeUser('Admin');
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA);
        $vendorB = $this->createVendor($ownerB);
        $productA = $this->createProduct($vendorA, ['name' => 'Owned Product A']);
        $productB = $this->createProduct($vendorB, ['name' => 'Owned Product B']);
        $variationA = $this->createVariation($productA, ['price' => 10.00, 'quantity' => 3]);
        $variationB = $this->createVariation($productB, ['price' => 20.00, 'quantity' => 7]);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.variations.index'))
            ->assertOk()
            ->assertSee('Owned Product A')
            ->assertDontSee('Owned Product B');

        $this->actingAs($admin, 'web')
            ->get(route('dash.variations.index'))
            ->assertOk()
            ->assertSee('Owned Product A')
            ->assertSee('Owned Product B');

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.variations.edit', $variationB))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.variations.update', $variationB), $this->payload($productB, [
                'price' => '99.99',
                'quantity' => 1,
            ]))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.variations.destroy', $variationB))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->post(route('dash.variations.store'), $this->payload($productB))
            ->assertForbidden();

        $variationB->refresh();
        $this->assertEquals(20.00, (float) $variationB->price);
        $this->assertSame(7, (int) $variationB->quantity);
        $this->assertNotSoftDeleted('pm_product_variations', ['id' => $variationB->id]);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variationA->id, 'product_id' => $productA->id]);
    }

    public function test_admin_manages_variations_and_validates_prices_stock_and_category_mapped_attributes(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $categoryA = $this->createCategory(['name' => 'Drinks']);
        $categoryB = $this->createCategory(['name' => 'Desserts']);
        $productA = $this->createProduct($vendor, $categoryA, ['name' => 'Product A']);
        $productB = $this->createProduct($vendor, $categoryB, ['name' => 'Product B']);

        $colorType = $this->createAttributeType('Color', [$categoryA->id]);
        $sizeType = $this->createAttributeType('Size', [$categoryB->id]);
        $red = $this->createAttributeValue($colorType, 'Red');
        $blue = $this->createAttributeValue($colorType, 'Blue');
        $large = $this->createAttributeValue($sizeType, 'Large');

        $createUrl = route('dash.variations.create');

        // Type unmapped to the product category is rejected.
        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.variations.store'), $this->payload($productA, [
                'attributes' => [$sizeType => $large],
            ]))
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('attributes');

        // Value belonging to another attribute type is rejected.
        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.variations.store'), $this->payload($productA, [
                'attributes' => [$colorType => $large],
            ]))
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('attributes');

        // Invalid price and negative stock are rejected.
        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.variations.store'), $this->payload($productA, [
                'price' => '-1.00',
                'quantity' => -2,
            ]))
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors(['price', 'quantity']);

        $this->assertDatabaseCount('pm_product_variations', 0);

        $this->actingAs($admin, 'web')
            ->post(route('dash.variations.store'), $this->payload($productA, [
                'price' => '12.50',
                'quantity' => 5,
                'attributes' => [$colorType => $red],
            ]))
            ->assertRedirect(route('dash.variations.index'))
            ->assertSessionHas('status');

        $variation = ProductVariation::query()->firstOrFail();
        $this->assertSame($productA->id, (int) $variation->product_id);
        $this->assertEquals(12.50, (float) $variation->price);
        $this->assertSame(5, (int) $variation->quantity);
        $this->assertDatabaseHas('pm_product_variation_attributes', [
            'variation_id' => $variation->id,
            'type_id' => $colorType,
            'value_id' => $red,
        ]);

        $this->actingAs($admin, 'web')
            ->put(route('dash.variations.update', $variation), $this->payload($productA, [
                'price' => '15.25',
                'quantity' => 8,
                'attributes' => [$colorType => $blue],
            ]))
            ->assertRedirect(route('dash.variations.index'))
            ->assertSessionHas('status');

        $variation->refresh();
        $this->assertEquals(15.25, (float) $variation->price);
        $this->assertSame(8, (int) $variation->quantity);
        $this->assertDatabaseMissing('pm_product_variation_attributes', [
            'variation_id' => $variation->id,
            'value_id' => $red,
        ]);
        $this->assertDatabaseHas('pm_product_variation_attributes', [
            'variation_id' => $variation->id,
            'type_id' => $colorType,
            'value_id' => $blue,
        ]);
        $this->assertDatabaseCount('pm_product_variation_attributes', 1);

        // A price/stock-only update keeps existing attribute mappings.
        $this->actingAs($admin, 'web')
            ->put(route('dash.variations.update', $variation), [
                'product_id' => $productA->id,
                'price' => '16.00',
                'quantity' => 9,
            ])
            ->assertRedirect(route('dash.variations.index'));

        $variation->refresh();
        $this->assertEquals(16.00, (float) $variation->price);
        $this->assertSame(9, (int) $variation->quantity);
        $this->assertDatabaseHas('pm_product_variation_attributes', [
            'variation_id' => $variation->id,
            'value_id' => $blue,
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.variations.destroy', $variation))
            ->assertRedirect(route('dash.variations.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('pm_product_variations', ['id' => $variation->id]);
        $this->assertDatabaseMissing('pm_product_variation_attributes', ['variation_id' => $variation->id]);
        $this->assertDatabaseHas('pm_products', ['id' => $productB->id, 'name' => 'Product B']);
    }

    public function test_vendor_manages_only_own_product_variations(): void
    {
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA);
        $vendorB = $this->createVendor($ownerB);
        $category = $this->createCategory(['name' => 'Sizes']);
        $productA = $this->createProduct($vendorA, $category, ['name' => 'Vendor A Product']);
        $productB = $this->createProduct($vendorB, $category, ['name' => 'Vendor B Product']);
        $sizeType = $this->createAttributeType('Size', [$category->id]);
        $small = $this->createAttributeValue($sizeType, 'Small');
        $medium = $this->createAttributeValue($sizeType, 'Medium');

        $this->actingAs($ownerA, 'web')
            ->post(route('dash.variations.store'), $this->payload($productA, [
                'price' => '9.99',
                'quantity' => 3,
                'attributes' => [$sizeType => $small],
            ]))
            ->assertRedirect(route('dash.variations.index'));

        $variation = ProductVariation::query()->firstOrFail();
        $this->assertSame($productA->id, (int) $variation->product_id);
        $this->assertDatabaseHas('pm_product_variation_attributes', [
            'variation_id' => $variation->id,
            'type_id' => $sizeType,
            'value_id' => $small,
        ]);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.variations.edit', $variation))
            ->assertOk();

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.variations.update', $variation), $this->payload($productA, [
                'price' => '11.00',
                'quantity' => 4,
                'attributes' => [$sizeType => $medium],
            ]))
            ->assertRedirect(route('dash.variations.index'));

        $variation->refresh();
        $this->assertEquals(11.00, (float) $variation->price);
        $this->assertSame(4, (int) $variation->quantity);
        $this->assertDatabaseHas('pm_product_variation_attributes', [
            'variation_id' => $variation->id,
            'type_id' => $sizeType,
            'value_id' => $medium,
        ]);

        // Vendors cannot move a variation onto another vendor's product.
        $this->actingAs($ownerA, 'web')
            ->put(route('dash.variations.update', $variation), $this->payload($productB, [
                'price' => '1.00',
                'quantity' => 1,
            ]))
            ->assertForbidden();

        $variation->refresh();
        $this->assertSame($productA->id, (int) $variation->product_id);
        $this->assertEquals(11.00, (float) $variation->price);

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.variations.destroy', $variation))
            ->assertRedirect(route('dash.variations.index'));

        $this->assertSoftDeleted('pm_product_variations', ['id' => $variation->id]);
    }

    public function test_index_and_forms_are_bilingual_ar_en_with_mapped_category_attributes(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Visible Vendor']);
        $category = $this->createCategory(['name' => 'Coffee']);
        $product = $this->createProduct($vendor, $category, [
            'product_code' => 'COF-001',
            'name' => 'Visible Product',
        ]);
        $colorType = $this->createAttributeType('Color', [$category->id]);
        $red = $this->createAttributeValue($colorType, 'Red');
        $otherCategory = $this->createCategory(['name' => 'Unmapped Category']);
        $otherType = $this->createAttributeType('Hidden Attribute', [$otherCategory->id]);
        $this->createAttributeValue($otherType, 'Hidden Value');

        $variation = $this->createVariation($product, ['price' => 13.50, 'quantity' => 6]);
        $now = now();
        DB::table('pm_product_variation_attributes')->insert([
            'variation_id' => $variation->id,
            'type_id' => $colorType,
            'value_id' => $red,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.variations.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الخيارات')
            ->assertSee('إضافة خيار')
            ->assertSee('Visible Product')
            ->assertSee('Color')
            ->assertSee('Red');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.variations.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Variations')
            ->assertSee('Add variation')
            ->assertSee('Visible Product');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.variations.create', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('إضافة خيار')
            ->assertSee('name="product_id"', false)
            ->assertSee('name="rows[0][id]" value="'.$variation->id.'"', false)
            ->assertSee('name="rows[0][price]"', false)
            ->assertSee('name="rows[0][quantity]"', false)
            ->assertSee('name="rows[0][attributes]['.$colorType.']"', false)
            ->assertSee('Color')
            ->assertSee('Red')
            ->assertDontSee('Hidden Attribute');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.variations.edit', ['variation' => $variation, 'product_id' => $product->id]))
            ->assertOk()
            ->assertSee('Edit variation')
            ->assertSee('Visible Product')
            ->assertSee('name="price"', false)
            ->assertSee('name="attributes['.$colorType.']"', false)
            ->assertSee('Color')
            ->assertDontSee('Hidden Attribute');

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.variations.create', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('Add & manage variations')
            ->assertSee('Visible Product')
            ->assertSee('name="rows[0][attributes]['.$colorType.']"', false);
    }

    public function test_workflow_duplicate_copies_each_option_to_its_new_variation(): void
    {
        $owner = $this->activeUser('Vendor');
        $product = $this->createProduct($this->createVendor($owner));
        $variation = $this->createVariation($product);
        $type = $this->createAttributeType('Size', [$product->category_id]);
        $value = $this->createAttributeValue($type, 'Large');
        $variation->options()->create(['type_id' => $type, 'value_id' => $value]);
        $this->actingAs($owner, 'web')->post(route('dash.products.duplicate', $product))->assertRedirect();
        $copy = Product::where('id', '!=', $product->id)->sole()->variations()->sole();
        $this->assertNotEquals($variation->id, $copy->id);
        $this->assertEquals($value, $copy->options()->sole()->value_id);
        $this->assertEquals($type, $variation->options()->sole()->type_id);
    }
}
