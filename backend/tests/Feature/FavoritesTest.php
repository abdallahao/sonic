<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class FavoritesTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_favorite_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/favorites')->assertUnauthorized();
        $this->postJson('/api/v1/favorites/1')->assertUnauthorized();
        $this->deleteJson('/api/v1/favorites/1')->assertUnauthorized();
    }

    public function test_buyer_can_add_list_and_remove_own_visible_favorites(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $first = $this->createProduct($vendor, ['name' => 'First Product']);
        $second = $this->createProduct($vendor, ['name' => 'Second Product']);
        $hidden = $this->createProduct($vendor, [
            'status_id' => $this->catalogLookupId('pm_products_status', 'inactive'),
        ]);
        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($token)
            ->postJson("/api/v1/favorites/{$first->id}")
            ->assertCreated()
            ->assertJsonPath('product_id', $first->id)
            ->assertJsonPath('favorited', true);

        // Re-adding is idempotent and does not duplicate the link.
        $this->withToken($token)
            ->postJson("/api/v1/favorites/{$first->id}")
            ->assertOk()
            ->assertJsonPath('product_id', $first->id);
        $this->assertDatabaseCount('um_favorites', 1);

        $this->withToken($token)
            ->postJson("/api/v1/favorites/{$second->id}")
            ->assertCreated();

        // A favorite link to a product that later became hidden is omitted from the list.
        DB::table('um_favorites')->insert([
            'user_id' => $buyer->id,
            'product_id' => $hidden->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('um_favorites')->insert([
            'user_id' => $otherBuyer->id,
            'product_id' => $first->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id)
            ->assertJsonPath('data.1.name', 'First Product')
            ->assertJsonMissingPath('data.0.status_id');

        $this->withToken($token)
            ->deleteJson("/api/v1/favorites/{$first->id}")
            ->assertNoContent();
        $this->assertDatabaseMissing('um_favorites', [
            'user_id' => $buyer->id,
            'product_id' => $first->id,
        ]);
        $this->assertDatabaseHas('um_favorites', [
            'user_id' => $otherBuyer->id,
            'product_id' => $first->id,
        ]);

        // Repeat delete is harmless and other user's link was not touched.
        $this->withToken($token)
            ->deleteJson("/api/v1/favorites/{$first->id}")
            ->assertNoContent();

        $this->withToken($token)
            ->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id);
    }

    public function test_favorites_reject_hidden_deleted_and_missing_products_and_stay_user_scoped(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $visible = $this->createProduct($vendor);

        $inactive = $this->createProduct($vendor, [
            'status_id' => $this->catalogLookupId('pm_products_status', 'inactive'),
        ]);
        $pending = $this->createProduct($vendor, [
            'admin_status' => $this->catalogLookupId('um_admin_status_for_vendor_activities', 'pending'),
        ]);
        $deactivated = $this->createProduct($vendor, ['deactivated' => now()]);
        $deleted = $this->createProduct($vendor);
        $deleted->delete();

        $buyerToken = $buyer->createToken('test')->plainTextToken;
        $otherToken = $otherBuyer->createToken('test')->plainTextToken;

        foreach ([
            $inactive->id,
            $pending->id,
            $deactivated->id,
            $deleted->id,
            999999,
        ] as $productId) {
            $this->withToken($buyerToken)
                ->postJson("/api/v1/favorites/{$productId}")
                ->assertNotFound();
        }

        $this->withToken($buyerToken)
            ->postJson('/api/v1/favorites/not-a-number')
            ->assertNotFound();
        $this->assertDatabaseCount('um_favorites', 0);

        $this->withToken($buyerToken)
            ->postJson("/api/v1/favorites/{$visible->id}")
            ->assertCreated();

        // Another user's delete does not remove the owner's favorite.
        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)
            ->deleteJson("/api/v1/favorites/{$visible->id}")
            ->assertNoContent();

        $this->withToken($otherToken)
            ->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('um_favorites', [
            'user_id' => $buyer->id,
            'product_id' => $visible->id,
        ]);
    }
}
