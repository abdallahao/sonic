<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminCategoryPanelTest extends TestCase
{
    use RefreshDatabase;

    private int $restaurantTypeId;

    private int $groceryTypeId;

    private int $pharmacyTypeId;

    private int $activeStatusId;

    private int $inactiveStatusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->restaurantTypeId = $this->lookupId('vn_types_of_vendors', 'restaurant');
        $this->groceryTypeId = $this->lookupId('vn_types_of_vendors', 'grocery');
        $this->pharmacyTypeId = $this->lookupId('vn_types_of_vendors', 'pharmacy');
        $this->activeStatusId = $this->lookupId('pm_categories_status', 'active');
        $this->inactiveStatusId = $this->lookupId('pm_categories_status', 'inactive');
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
    private function createCategory(array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => 'Existing Category',
            'description' => 'Existing description',
            'parent_id' => null,
            'vendor_type' => $this->restaurantTypeId,
            'status_id' => $this->activeStatusId,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Panel Category',
            'description' => 'Panel description',
            'parent_id' => null,
            'vendor_type' => $this->restaurantTypeId,
            'status_id' => $this->activeStatusId,
        ], $overrides);
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_category_routes(): void
    {
        $category = $this->createCategory();

        $this->get(route('dash.categories.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599000900']);

        $this->actingAs($vendor, 'web')
            ->get(route('dash.categories.index'))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.categories.create'))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.categories.store'), $this->payload())
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.categories.edit', $category))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.categories.update', $category), $this->payload(['name' => 'Changed']))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.categories.destroy', $category))
            ->assertForbidden();

        $this->assertDatabaseCount('pm_categories', 1);
        $this->assertDatabaseHas('pm_categories', ['id' => $category->id, 'name' => 'Existing Category']);
    }

    public function test_index_and_forms_are_bilingual_ar_en_and_escape_content(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000910']);
        $category = $this->createCategory([
            'name' => "<script>alert('cat')</script>",
            'vendor_type' => $this->groceryTypeId,
        ]);
        $child = $this->createCategory([
            'name' => 'Visible Child',
            'parent_id' => $category->id,
            'vendor_type' => $this->pharmacyTypeId,
            'status_id' => $this->inactiveStatusId,
        ]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.categories.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('التصنيفات')
            ->assertSee('إضافة تصنيف')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('cat')</script>", false)
            ->assertSee('Visible Child')
            ->assertSee('بقالة')
            ->assertSee('صيدلية')
            ->assertSee('غير نشط');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.categories.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Categories')
            ->assertSee('Add category')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('cat')</script>", false)
            ->assertSee('Visible Child')
            ->assertSee('Grocery')
            ->assertSee('Pharmacy')
            ->assertSee('Inactive');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.categories.create'))
            ->assertOk()
            ->assertSee('إضافة تصنيف')
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="parent_id"', false)
            ->assertSee('name="vendor_type"', false)
            ->assertSee('name="status_id"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.categories.edit', $category))
            ->assertOk()
            ->assertSee('Edit category')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('cat')</script>", false)
            ->assertDontSee('>Visible Child</option>', false);
    }

    public function test_admin_creates_updates_and_deletes_categories(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000920']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.categories.store'), $this->payload())
            ->assertRedirect(route('dash.categories.index'))
            ->assertSessionHas('status');

        $root = Category::query()->where('name', 'Panel Category')->first();
        $this->assertNotNull($root);
        $this->assertNull($root->parent_id);
        $this->assertSame($this->restaurantTypeId, (int) $root->vendor_type);
        $this->assertSame($this->activeStatusId, (int) $root->status_id);

        $this->actingAs($admin, 'web')
            ->post(route('dash.categories.store'), $this->payload([
                'name' => 'Child Category',
                'parent_id' => $root->id,
                'vendor_type' => $this->groceryTypeId,
            ]))
            ->assertRedirect(route('dash.categories.index'))
            ->assertSessionHas('status');

        $child = Category::query()->where('name', 'Child Category')->first();
        $this->assertNotNull($child);
        $this->assertSame($root->id, (int) $child->parent_id);

        $this->actingAs($admin, 'web')
            ->put(route('dash.categories.update', $child), $this->payload([
                'name' => 'Updated Child',
                'description' => '',
                'parent_id' => null,
                'vendor_type' => $this->pharmacyTypeId,
                'status_id' => $this->inactiveStatusId,
            ]))
            ->assertRedirect(route('dash.categories.index'))
            ->assertSessionHas('status');

        $child->refresh();
        $this->assertSame('Updated Child', $child->name);
        $this->assertNull($child->description);
        $this->assertNull($child->parent_id);
        $this->assertSame($this->pharmacyTypeId, (int) $child->vendor_type);
        $this->assertSame($this->inactiveStatusId, (int) $child->status_id);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.categories.destroy', $root))
            ->assertRedirect(route('dash.categories.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('pm_categories', ['id' => $root->id]);
        $this->assertDatabaseHas('pm_categories', [
            'id' => $child->id,
            'parent_id' => null,
            'deleted_at' => null,
        ]);
    }

    public function test_invalid_payloads_and_parent_cycles_including_deep_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000930']);
        $root = $this->createCategory(['name' => 'Root']);
        $child = $this->createCategory(['name' => 'Child', 'parent_id' => $root->id]);
        $grandchild = $this->createCategory(['name' => 'Grandchild', 'parent_id' => $child->id]);
        $greatGrandchild = $this->createCategory(['name' => 'Great Grandchild', 'parent_id' => $grandchild->id]);
        $unrelated = $this->createCategory(['name' => 'Unrelated']);

        $createUrl = route('dash.categories.create');
        $this->actingAs($admin, 'web')
            ->from($createUrl)
            ->post(route('dash.categories.store'), [
                'name' => '',
                'parent_id' => 999999,
                'vendor_type' => 999999,
                'status_id' => 999999,
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors(['name', 'parent_id', 'vendor_type', 'status_id']);

        $this->assertDatabaseCount('pm_categories', 5);

        $editUrl = route('dash.categories.edit', $root);

        foreach ([$root->id, $child->id, $greatGrandchild->id] as $invalidParentId) {
            $this->actingAs($admin, 'web')
                ->from($editUrl)
                ->put(route('dash.categories.update', $root), $this->payload([
                    'parent_id' => $invalidParentId,
                ]))
                ->assertRedirect($editUrl)
                ->assertSessionHasErrors('parent_id');
        }

        $this->assertDatabaseHas('pm_categories', [
            'id' => $root->id,
            'parent_id' => null,
            'name' => 'Root',
        ]);

        // Deep descendants are excluded from the edit form parent options.
        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get($editUrl)
            ->assertOk()
            ->assertDontSee('>Child</option>', false)
            ->assertDontSee('>Grandchild</option>', false)
            ->assertDontSee('>Great Grandchild</option>', false)
            ->assertSee('>Unrelated</option>', false);

        $this->actingAs($admin, 'web')
            ->put(route('dash.categories.update', $root), $this->payload([
                'name' => 'Root Moved',
                'parent_id' => $unrelated->id,
            ]))
            ->assertRedirect(route('dash.categories.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('pm_categories', [
            'id' => $root->id,
            'name' => 'Root Moved',
            'parent_id' => $unrelated->id,
        ]);
    }
}
