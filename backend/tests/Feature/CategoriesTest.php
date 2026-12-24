<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\SonicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoriesTest extends TestCase
{
    use RefreshDatabase;

    private int $restaurantTypeId;

    private int $groceryTypeId;

    private int $activeStatusId;

    private int $inactiveStatusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SonicSeeder::class);

        $this->restaurantTypeId = $this->lookupId('vn_types_of_vendors', 'restaurant');
        $this->groceryTypeId = $this->lookupId('vn_types_of_vendors', 'grocery');
        $this->activeStatusId = $this->lookupId('pm_categories_status', 'active');
        $this->inactiveStatusId = $this->lookupId('pm_categories_status', 'inactive');
    }

    public function test_index_returns_nested_active_categories_and_hides_inactive_or_orphaned_ones(): void
    {
        $root = $this->createCategory(['name' => 'Restaurant Root']);
        $child = $this->createCategory(['name' => 'Child', 'parent_id' => $root->id]);
        $grandchild = $this->createCategory(['name' => 'Grandchild', 'parent_id' => $child->id]);

        $this->createCategory(['name' => 'Inactive Child', 'parent_id' => $root->id, 'status_id' => $this->inactiveStatusId]);
        $this->createCategory(['name' => 'Deleted Child', 'parent_id' => $root->id])->delete();

        $inactiveParent = $this->createCategory([
            'name' => 'Inactive Parent',
            'status_id' => $this->inactiveStatusId,
        ]);
        $this->createCategory(['name' => 'Hidden Branch', 'parent_id' => $inactiveParent->id]);

        $inactiveTypeId = DB::table('vn_types_of_vendors')->insertGetId([
            'code' => 'inactive-type',
            'name' => 'Inactive Type',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->createCategory(['name' => 'Inactive Type Root', 'vendor_type' => $inactiveTypeId]);

        $response = $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $root->id)
            ->assertJsonPath('data.0.name', 'Restaurant Root')
            ->assertJsonPath('data.0.children.0.id', $child->id)
            ->assertJsonPath('data.0.children.0.children.0.id', $grandchild->id)
            ->assertJsonCount(1, 'data.0.children')
            ->assertJsonCount(1, 'data.0.children.0.children');

        foreach (['parent_id', 'vendor_type', 'status_id', 'deleted_at', 'created_at', 'updated_at'] as $private) {
            $response->assertJsonMissingPath('data.0.'.$private);
        }
    }

    public function test_index_filters_by_vendor_type_and_rejects_invalid_input(): void
    {
        $restaurant = $this->createCategory(['name' => 'Restaurant Food']);
        $grocery = $this->createCategory(['name' => 'Grocery Food', 'vendor_type' => $this->groceryTypeId]);

        $this->getJson('/api/v1/categories?vendor_type='.$this->groceryTypeId)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $grocery->id);

        $this->getJson('/api/v1/categories?vendor_type='.$this->restaurantTypeId)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $restaurant->id);

        $this->getJson('/api/v1/categories?vendor_type=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vendor_type']);

        $this->getJson('/api/v1/categories?vendor_type=999999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vendor_type']);
    }

    public function test_index_guards_against_parent_cycles(): void
    {
        $root = $this->createCategory(['name' => 'Root']);
        $cycleA = $this->createCategory(['name' => 'Cycle A']);
        $cycleB = $this->createCategory(['name' => 'Cycle B']);

        // Corrupt mutual parent links must not hang or recurse forever.
        Category::whereKey($cycleA->id)->update(['parent_id' => $cycleB->id]);
        Category::whereKey($cycleB->id)->update(['parent_id' => $cycleA->id]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $root->id);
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
            'name' => 'Category',
            'description' => 'Category description',
            'parent_id' => null,
            'vendor_type' => $this->restaurantTypeId,
            'status_id' => $this->activeStatusId,
        ], $overrides));
    }
}
