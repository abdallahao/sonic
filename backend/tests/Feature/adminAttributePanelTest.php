<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminAttributePanelTest extends TestCase
{
    use RefreshDatabase;

    private int $vendorTypeId;

    private int $categoryActiveStatusId;

    private int $currencyId;

    private int $vendorActiveStatusId;

    private int $productActiveStatusId;

    private int $approvedStatusId;

    private int $productSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->vendorTypeId = $this->lookupId('vn_types_of_vendors', 'restaurant');
        $this->categoryActiveStatusId = $this->lookupId('pm_categories_status', 'active');
        $this->currencyId = (int) DB::table('core_currencies')->where('code', 'ILS')->value('id');
        $this->vendorActiveStatusId = $this->lookupId('vn_vendors_status', 'active');
        $this->productActiveStatusId = $this->lookupId('pm_products_status', 'active');
        $this->approvedStatusId = $this->lookupId('um_admin_status_for_vendor_activities', 'approved');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function activeUser(string $role = 'Admin', array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => 'password123',
        ], $overrides));

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    private function lookupId(string $table, string $code): int
    {
        return (int) DB::table($table)->where('code', $code)->value('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createCategory(string $name = 'Attribute Category', array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => $name,
            'description' => 'Attribute category description',
            'parent_id' => null,
            'vendor_type' => $this->vendorTypeId,
            'status_id' => $this->categoryActiveStatusId,
        ], $overrides));
    }

    private function createType(string $name, array $categoryIds = []): int
    {
        $now = now();
        $typeId = DB::table('pm_product_attribute_types')->insertGetId([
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

    private function createValue(int $typeId, string $name): int
    {
        $now = now();

        return DB::table('pm_product_attribute_type_values')->insertGetId([
            'attribute_type_id' => $typeId,
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function attachVariation(int $typeId, int $valueId): void
    {
        $now = now();
        $ownerId = User::factory()->create()->id;

        $vendorId = DB::table('vn_vendors')->insertGetId([
            'company_name' => 'Attribute Vendor',
            'description' => 'Vendor description',
            'location' => json_encode(['lat' => 31.95, 'lng' => 35.91]),
            'maximum_distance' => 10,
            'starting_time' => '08:00:00',
            'closing_time' => '22:00:00',
            'parent_id' => null,
            'user_id' => $ownerId,
            'type_id' => $this->vendorTypeId,
            'status_id' => $this->vendorActiveStatusId,
            'deactivated' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $categoryId = $this->createCategory()->id;

        $productId = DB::table('pm_products')->insertGetId([
            'product_code' => 'ATTR-'.(++$this->productSequence),
            'name' => 'Attribute Product',
            'description' => 'Product description',
            'category_id' => $categoryId,
            'vendor_id' => $vendorId,
            'currency_id' => $this->currencyId,
            'status_id' => $this->productActiveStatusId,
            'admin_status' => $this->approvedStatusId,
            'deactivated' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $variationId = DB::table('pm_product_variations')->insertGetId([
            'product_id' => $productId,
            'quantity' => 5,
            'price' => 10.00,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('pm_product_variation_attributes')->insert([
            'variation_id' => $variationId,
            'type_id' => $typeId,
            'value_id' => $valueId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_attribute_routes(): void
    {
        $category = $this->createCategory();
        $typeId = $this->createType('Color', [$category->id]);
        $valueId = $this->createValue($typeId, 'Red');

        $this->get(route('dash.attributes.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599001900']);

        $this->actingAs($vendor, 'web')->get(route('dash.attributes.index'))->assertForbidden();
        $this->actingAs($vendor, 'web')->get(route('dash.attributes.create'))->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.attributes.store'), ['name' => 'Size', 'categories' => [$category->id]])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.attributes.edit', ['attribute' => $typeId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.attributes.update', ['attribute' => $typeId]), ['name' => 'Changed'])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.attributes.destroy', ['attribute' => $typeId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.attributes.values.store', ['attribute' => $typeId]), ['name' => 'Blue'])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.attributes.values.update', ['attribute' => $typeId, 'value' => $valueId]), ['name' => 'Green'])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.attributes.values.destroy', ['attribute' => $typeId, 'value' => $valueId]))
            ->assertForbidden();

        $this->assertDatabaseCount('pm_product_attribute_types', 1);
        $this->assertDatabaseHas('pm_product_attribute_types', ['id' => $typeId, 'name' => 'Color']);
        $this->assertDatabaseHas('pm_product_attribute_type_values', ['id' => $valueId, 'name' => 'Red']);
        $this->assertDatabaseHas('pm_product_category_attribute_types', [
            'attribute_type_id' => $typeId,
            'category_id' => $category->id,
        ]);
    }

    public function test_index_and_forms_are_bilingual_ar_en_and_escape_content(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599001910']);
        $category = $this->createCategory("<script>alert('cat')</script>");
        $typeId = $this->createType("<script>alert('type')</script>", [$category->id]);
        $this->createValue($typeId, "<script>alert('value')</script>");

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.attributes.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('خصائص المنتجات')
            ->assertSee('إضافة خاصية')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('type')</script>", false)
            ->assertDontSee("<script>alert('value')</script>", false)
            ->assertDontSee("<script>alert('cat')</script>", false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.attributes.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Product attributes')
            ->assertSee('Add attribute')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('type')</script>", false)
            ->assertDontSee("<script>alert('cat')</script>", false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.attributes.create'))
            ->assertOk()
            ->assertSee('إضافة خاصية')
            ->assertSee('name="name"', false)
            ->assertSee('name="categories[]"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.attributes.edit', ['attribute' => $typeId]))
            ->assertOk()
            ->assertSee('Edit attribute')
            ->assertSee('Attribute values')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('type')</script>", false)
            ->assertDontSee("<script>alert('value')</script>", false)
            ->assertDontSee("<script>alert('cat')</script>", false)
            ->assertSee('name="categories[]"', false);
    }

    public function test_admin_manages_types_values_and_category_assignments_without_orphans(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599001920']);
        $first = $this->createCategory('First Category');
        $second = $this->createCategory('Second Category');

        $this->actingAs($admin, 'web')
            ->post(route('dash.attributes.store'), [
                'name' => 'Size',
                'categories' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('dash.attributes.index'))
            ->assertSessionHas('status');

        $typeId = (int) DB::table('pm_product_attribute_types')->where('name', 'Size')->value('id');
        $this->assertGreaterThan(0, $typeId);
        $this->assertDatabaseHas('pm_product_attribute_types', ['name' => 'Size']);
        $this->assertDatabaseCount('pm_product_category_attribute_types', 2);

        $this->actingAs($admin, 'web')
            ->post(route('dash.attributes.values.store', ['attribute' => $typeId]), ['name' => 'Small'])
            ->assertRedirect(route('dash.attributes.edit', ['attribute' => $typeId]))
            ->assertSessionHas('status');

        $this->actingAs($admin, 'web')
            ->post(route('dash.attributes.values.store', ['attribute' => $typeId]), ['name' => 'Medium'])
            ->assertRedirect(route('dash.attributes.edit', ['attribute' => $typeId]));

        $smallId = (int) DB::table('pm_product_attribute_type_values')
            ->where('attribute_type_id', $typeId)
            ->where('name', 'Small')
            ->value('id');
        $mediumId = (int) DB::table('pm_product_attribute_type_values')
            ->where('attribute_type_id', $typeId)
            ->where('name', 'Medium')
            ->value('id');

        $this->actingAs($admin, 'web')
            ->put(route('dash.attributes.values.update', ['attribute' => $typeId, 'value' => $mediumId]), ['name' => 'Large'])
            ->assertRedirect(route('dash.attributes.edit', ['attribute' => $typeId]))
            ->assertSessionHas('status');
        $this->assertDatabaseHas('pm_product_attribute_type_values', ['id' => $mediumId, 'name' => 'Large']);

        $this->actingAs($admin, 'web')
            ->put(route('dash.attributes.update', ['attribute' => $typeId]), [
                'name' => 'Sizes',
                'categories' => [$second->id],
            ])
            ->assertRedirect(route('dash.attributes.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('pm_product_attribute_types', ['id' => $typeId, 'name' => 'Sizes']);
        $this->assertDatabaseCount('pm_product_category_attribute_types', 1);
        $this->assertDatabaseHas('pm_product_category_attribute_types', [
            'attribute_type_id' => $typeId,
            'category_id' => $second->id,
        ]);
        $this->assertDatabaseMissing('pm_product_category_attribute_types', [
            'attribute_type_id' => $typeId,
            'category_id' => $first->id,
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.attributes.values.destroy', ['attribute' => $typeId, 'value' => $mediumId]))
            ->assertRedirect(route('dash.attributes.edit', ['attribute' => $typeId]))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('pm_product_attribute_type_values', ['id' => $mediumId]);
        $this->assertDatabaseHas('pm_product_attribute_type_values', ['id' => $smallId]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.attributes.destroy', ['attribute' => $typeId]))
            ->assertRedirect(route('dash.attributes.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('pm_product_attribute_types', ['id' => $typeId]);
        $this->assertDatabaseMissing('pm_product_attribute_type_values', ['attribute_type_id' => $typeId]);
        $this->assertDatabaseMissing('pm_product_category_attribute_types', ['attribute_type_id' => $typeId]);
    }

    public function test_invalid_payloads_and_in_use_deletions_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599001930']);
        $category = $this->createCategory();
        $deletedCategory = $this->createCategory('Deleted Category');
        $deletedCategory->delete();

        $typeId = $this->createType('Color', [$category->id]);
        $otherTypeId = $this->createType('Material');
        $redId = $this->createValue($typeId, 'Red');
        $blueId = $this->createValue($typeId, 'Blue');
        $cottonId = $this->createValue($otherTypeId, 'Cotton');
        $this->attachVariation($typeId, $redId);

        $createUrl = route('dash.attributes.create');
        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.attributes.store'), [
                'name' => '',
                'categories' => [999999],
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors(['name', 'categories.0']);

        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.attributes.store'), [
                'name' => 'Color',
                'categories' => [$category->id],
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('name');

        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.attributes.store'), [
                'name' => 'Shape',
                'categories' => [$deletedCategory->id],
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('categories.0');

        $editUrl = route('dash.attributes.edit', ['attribute' => $typeId]);
        $this->actingAs($admin, 'web')
            ->from($editUrl)
            ->put(route('dash.attributes.update', ['attribute' => $typeId]), [
                'name' => 'Material',
                'categories' => [$category->id],
            ])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('name');

        $this->actingAs($admin, 'web')
            ->from($editUrl)
            ->put(route('dash.attributes.update', ['attribute' => $typeId]), [
                'name' => 'Color',
                'categories' => [999999],
            ])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('categories.0');

        $this->actingAs($admin, 'web')
            ->from($editUrl)
            ->post(route('dash.attributes.values.store', ['attribute' => $typeId]), ['name' => 'Red'])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('name');

        $this->actingAs($admin, 'web')
            ->from($editUrl)
            ->put(route('dash.attributes.values.update', ['attribute' => $typeId, 'value' => $blueId]), ['name' => 'Red'])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('name');

        // Values belong to their parent type; cross-type access is a 404.
        $this->actingAs($admin, 'web')
            ->put(route('dash.attributes.values.update', ['attribute' => $typeId, 'value' => $cottonId]), ['name' => 'Silk'])
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->delete(route('dash.attributes.values.destroy', ['attribute' => $typeId, 'value' => $cottonId]))
            ->assertNotFound();

        $this->assertDatabaseCount('pm_product_attribute_types', 2);
        $this->assertDatabaseHas('pm_product_attribute_type_values', ['id' => $redId, 'name' => 'Red']);
        $this->assertDatabaseHas('pm_product_attribute_type_values', ['id' => $blueId, 'name' => 'Blue']);
        $this->assertDatabaseHas('pm_product_attribute_types', ['id' => $typeId, 'name' => 'Color']);

        // In-use value deletion is blocked while an unused sibling remains deletable.
        $this->actingAs($admin, 'web')
            ->from($editUrl)
            ->delete(route('dash.attributes.values.destroy', ['attribute' => $typeId, 'value' => $redId]))
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('value');
        $this->assertDatabaseHas('pm_product_attribute_type_values', ['id' => $redId]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.attributes.values.destroy', ['attribute' => $typeId, 'value' => $blueId]))
            ->assertRedirect($editUrl)
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('pm_product_attribute_type_values', ['id' => $blueId]);

        // In-use type deletion is blocked; values and category links stay intact.
        $this->actingAs($admin, 'web')
            ->from(route('dash.attributes.index'))
            ->delete(route('dash.attributes.destroy', ['attribute' => $typeId]))
            ->assertRedirect(route('dash.attributes.index'))
            ->assertSessionHasErrors('attribute');

        $this->assertDatabaseHas('pm_product_attribute_types', ['id' => $typeId]);
        $this->assertDatabaseHas('pm_product_attribute_type_values', ['id' => $redId]);
        $this->assertDatabaseHas('pm_product_category_attribute_types', [
            'attribute_type_id' => $typeId,
            'category_id' => $category->id,
        ]);
        $this->assertDatabaseHas('pm_product_variation_attributes', [
            'type_id' => $typeId,
            'value_id' => $redId,
        ]);
    }
}
