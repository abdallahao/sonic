<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class CartTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_cart_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/cart')->assertUnauthorized();
        $this->postJson('/api/v1/cart/items', [
            'variation_id' => 1,
            'quantity' => 1,
        ])->assertUnauthorized();
        $this->patchJson('/api/v1/cart/items/1', ['quantity' => 1])->assertUnauthorized();
        $this->deleteJson('/api/v1/cart/items/1')->assertUnauthorized();
    }

    public function test_buyer_can_add_and_view_cart_with_database_price(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor, null, ['name' => 'Fresh Pizza']);
        $variation = $this->createVariation($product, ['price' => 12.50, 'quantity' => 5]);

        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('id', null)
            ->assertJsonPath('vendor_id', null)
            ->assertJsonPath('items', [])
            ->assertJsonPath('total', 0);

        // Client-supplied buyer_id and price must be ignored.
        $this->withToken($token)
            ->postJson('/api/v1/cart/items', [
                'variation_id' => $variation->id,
                'quantity' => 2,
                'buyer_id' => $otherBuyer->id,
                'price' => 0.01,
                'vendor_id' => 999999,
            ])
            ->assertCreated()
            ->assertJsonPath('vendor_id', $vendor->id)
            ->assertJsonPath('items.0.variation_id', $variation->id)
            ->assertJsonPath('items.0.product_id', $product->id)
            ->assertJsonPath('items.0.product_name', 'Fresh Pizza')
            ->assertJsonPath('items.0.price', 12.5)
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('items.0.line_total', 25)
            ->assertJsonPath('total', 25);

        $this->assertDatabaseHas('pm_carts', ['buyer_id' => $buyer->id, 'vendor_id' => $vendor->id]);
        $this->assertDatabaseMissing('pm_carts', ['buyer_id' => $otherBuyer->id]);

        // Price changes in the database are reflected instead of a client/snapshot price.
        $variation->update(['price' => 15.00]);

        $this->withToken($token)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('items.0.price', 15)
            ->assertJsonPath('items.0.line_total', 30)
            ->assertJsonPath('total', 30);

        // Another buyer's cart stays empty; clear cached guard before switching token.
        $this->app['auth']->forgetGuards();

        $this->withToken($otherBuyer->createToken('test')->plainTextToken)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('items', []);
    }

    public function test_identical_variation_rows_merge_within_stock(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product, ['price' => 4.25, 'quantity' => 5]);
        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 3])
            ->assertCreated()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.variation_id', $variation->id)
            ->assertJsonPath('items.0.quantity', 5)
            ->assertJsonPath('total', 21.25);

        $this->assertDatabaseCount('pm_cart_items', 1);
        $this->assertDatabaseHas('pm_cart_items', [
            'variation_id' => $variation->id,
            'quantity' => 5,
        ]);

        // Merging past available stock is rejected and the existing row is unchanged.
        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('pm_cart_items', [
            'variation_id' => $variation->id,
            'quantity' => 5,
        ]);
    }

    public function test_adding_variation_from_second_vendor_is_rejected(): void
    {
        $buyer = $this->createBuyer();
        $vendorOne = $this->createVendor(['company_name' => 'Vendor One']);
        $vendorTwo = $this->createVendor(['company_name' => 'Vendor Two']);
        $variantOne = $this->createVariation($this->createProduct($vendorOne));
        $variantTwo = $this->createVariation($this->createProduct($vendorTwo));
        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variantOne->id, 'quantity' => 1])
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variantTwo->id, 'quantity' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['variation_id']);

        $this->withToken($token)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('vendor_id', $vendorOne->id)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.variation_id', $variantOne->id);

        $this->assertDatabaseCount('pm_cart_items', 1);
    }

    public function test_hidden_product_deleted_variation_and_invalid_input_are_rejected(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $approvedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved');
        $pendingId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'pending');
        $inactiveId = $this->catalogLookupId('pm_products_status', 'inactive');

        $pendingVariation = $this->createVariation(
            $this->createProduct($vendor, null, ['admin_status' => $pendingId])
        );
        $inactiveVariation = $this->createVariation(
            $this->createProduct($vendor, null, ['status_id' => $inactiveId])
        );
        $deactivatedVariation = $this->createVariation(
            $this->createProduct($vendor, null, ['deactivated' => now()])
        );
        $deletedVariation = $this->createVariation(
            $this->createProduct($vendor, null, ['admin_status' => $approvedId])
        );
        $deletedVariation->delete();

        $visibleVariation = $this->createVariation($this->createProduct($vendor), ['quantity' => 2]);
        $token = $buyer->createToken('test')->plainTextToken;

        foreach ([
            $pendingVariation->id,
            $inactiveVariation->id,
            $deactivatedVariation->id,
            $deletedVariation->id,
            999999,
        ] as $variationId) {
            $this->withToken($token)
                ->postJson('/api/v1/cart/items', ['variation_id' => $variationId, 'quantity' => 1])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['variation_id']);
        }

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $visibleVariation->id, 'quantity' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['variation_id', 'quantity']);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $visibleVariation->id, 'quantity' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseCount('pm_carts', 0);
        $this->assertDatabaseCount('pm_cart_items', 0);
    }

    public function test_update_enforces_quantity_ownership_and_stock(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product, ['price' => 10.00, 'quantity' => 5]);
        $token = $buyer->createToken('test')->plainTextToken;
        $otherToken = $otherBuyer->createToken('test')->plainTextToken;

        $itemId = $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated()
            ->json('items.0.id');

        // Absolute quantity replaces the existing quantity.
        $this->withToken($token)
            ->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 4])
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 4)
            ->assertJsonPath('items.0.line_total', 40)
            ->assertJsonPath('total', 40);

        $this->assertDatabaseHas('pm_cart_items', ['id' => $itemId, 'quantity' => 4]);

        foreach ([6, 0 - 1, 'abc', 1.5] as $invalid) {
            $this->withToken($token)
                ->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => $invalid])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['quantity']);
        }

        $this->withToken($token)
            ->patchJson("/api/v1/cart/items/{$itemId}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        // Another buyer cannot update or delete the item.
        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)
            ->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 1])
            ->assertNotFound();

        $this->withToken($otherToken)
            ->deleteJson("/api/v1/cart/items/{$itemId}")
            ->assertNotFound();

        $this->withToken($otherToken)
            ->patchJson('/api/v1/cart/items/999999', ['quantity' => 1])
            ->assertNotFound();

        $this->assertDatabaseHas('pm_cart_items', ['id' => $itemId, 'quantity' => 4]);
        $this->assertDatabaseCount('pm_cart_items', 1);
    }

    public function test_zero_update_and_delete_clear_item_and_empty_cart(): void
    {
        $buyer = $this->createBuyer();
        $vendorOne = $this->createVendor(['company_name' => 'Vendor One']);
        $vendorTwo = $this->createVendor(['company_name' => 'Vendor Two']);
        $variantOne = $this->createVariation($this->createProduct($vendorOne), ['quantity' => 5]);
        $variantTwo = $this->createVariation($this->createProduct($vendorTwo), ['quantity' => 5]);
        $token = $buyer->createToken('test')->plainTextToken;

        $itemId = $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variantOne->id, 'quantity' => 2])
            ->assertCreated()
            ->json('items.0.id');

        $this->withToken($token)
            ->patchJson("/api/v1/cart/items/{$itemId}", ['quantity' => 0])
            ->assertOk()
            ->assertJsonPath('id', null)
            ->assertJsonPath('vendor_id', null)
            ->assertJsonPath('items', [])
            ->assertJsonPath('total', 0);

        $this->assertDatabaseMissing('pm_carts', ['buyer_id' => $buyer->id]);
        $this->assertDatabaseCount('pm_cart_items', 0);

        // Empty cart was removed, so the buyer can now add another vendor's item.
        $nextItemId = $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variantTwo->id, 'quantity' => 1])
            ->assertCreated()
            ->assertJsonPath('vendor_id', $vendorTwo->id)
            ->json('items.0.id');

        $this->withToken($token)
            ->deleteJson("/api/v1/cart/items/{$nextItemId}")
            ->assertOk()
            ->assertJsonPath('id', null)
            ->assertJsonPath('items', [])
            ->assertJsonPath('total', 0);

        $this->assertDatabaseMissing('pm_carts', ['buyer_id' => $buyer->id]);
        $this->assertDatabaseCount('pm_cart_items', 0);

        $this->withToken($token)
            ->deleteJson("/api/v1/cart/items/{$nextItemId}")
            ->assertNotFound();
    }
}
