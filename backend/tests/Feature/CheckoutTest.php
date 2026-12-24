<?php

namespace Tests\Feature;

use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_checkout_route_requires_authentication(): void
    {
        $this->postJson('/api/v1/checkout', [
            'address_book_id' => 1,
            'idempotency_key' => 'checkout-key',
        ])->assertUnauthorized();
    }

    public function test_checkout_creates_pending_payment_order_from_cart_and_replays_idempotently(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor, null, ['name' => 'Fresh Pizza']);
        $variation = $this->createVariation($product, ['price' => 12.50, 'quantity' => 5]);
        $couponId = $this->createCoupon($vendor, ['code' => 'SAVE10', 'value' => 10, 'minimum_total' => 20]);
        $token = $buyer->createToken('test')->plainTextToken;
        $now = now();

        $addressId = $this->withToken($token)
            ->postJson('/api/v1/addresses', [
                'name' => 'Home',
                'details' => 'Main street 1',
                'mobile_no' => '0591234567',
                'location' => ['lat' => 31.9539, 'lng' => 35.9106],
            ])
            ->assertCreated()
            ->json('id');

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        // Checkout must use the current catalog price, not the price when the cart was filled.
        $variation->update(['price' => 15.25]);

        $response = $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'checkout-key-1',
                'coupon_code' => ' SAVE10 ',
                'buyer_id' => 999999,
                'total' => '0.01',
                'after_discount' => '0.01',
            ])
            ->assertCreated()
            ->assertJsonPath('buyer_id', $buyer->id)
            ->assertJsonPath('seller_id', $vendor->id)
            ->assertJsonPath('address_book_id', $addressId)
            ->assertJsonPath('location.lat', 31.9539)
            ->assertJsonPath('location.lng', 35.9106)
            ->assertJsonPath('total', '30.50')
            ->assertJsonPath('delivery_fee', '10.00')
            ->assertJsonPath('after_discount', '37.45')
            ->assertJsonPath('checkout_status', 'pending')
            ->assertJsonPath('idempotency_key', 'checkout-key-1')
            ->assertJsonPath('details.0.product_id', $product->id)
            ->assertJsonPath('details.0.variation_id', $variation->id)
            ->assertJsonPath('details.0.quantity', 2)
            ->assertJsonPath('details.0.price', '15.25')
            ->assertJsonPath('details.0.total', '30.50');

        $orderId = $response->json('id');
        $pendingStatusId = $this->catalogLookupId('pm_order_status', 'pending_payment');

        $this->assertDatabaseHas('pm_orders', [
            'id' => $orderId,
            'buyer_id' => $buyer->id,
            'seller_id' => $vendor->id,
            'address_book_id' => $addressId,
            'total' => '30.50',
            'delivery_fee' => '10.00',
            'after_discount' => '37.45',
            'last_status' => $pendingStatusId,
            'checkout_status' => 'pending',
            'idempotency_key' => 'checkout-key-1',
        ]);
        $this->assertDatabaseHas('pm_order_details', [
            'order_id' => $orderId,
            'product_id' => $product->id,
            'variation_id' => $variation->id,
            'quantity' => 2,
            'price' => '15.25',
            'total' => '30.50',
        ]);

        // Stock reserved, usage persisted, cart emptied.
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 3]);
        $this->assertDatabaseHas('um_user_coupons', [
            'user_id' => $buyer->id,
            'order_id' => $orderId,
            'coupon_id' => $couponId,
            'value' => '3.05',
        ]);
        $this->assertDatabaseMissing('pm_carts', ['buyer_id' => $buyer->id]);
        $this->assertDatabaseCount('pm_cart_items', 0);

        // Address snapshot must not follow later address edits.
        DB::table('um_address_books')->where('id', $addressId)->update([
            'location' => json_encode(['lat' => 32.0000, 'lng' => 35.0000]),
            'updated_at' => $now,
        ]);

        $replay = $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'checkout-key-1',
                'coupon_code' => 'SAVE10',
            ])
            ->assertOk()
            ->assertJsonPath('id', $orderId)
            ->assertJsonPath('location.lat', 31.9539)
            ->assertJsonPath('location.lng', 35.9106)
            ->assertJsonPath('details.0.variation_id', $variation->id);

        $this->assertSame($orderId, $replay->json('id'));
        $this->assertDatabaseCount('pm_orders', 1);
        $this->assertDatabaseCount('pm_order_details', 1);
        $this->assertDatabaseCount('um_user_coupons', 1);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 3]);
    }

    public function test_checkout_uses_offer_discount_and_persists_offer_usage(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product, ['price' => 20.00, 'quantity' => 10]);
        $offerId = $this->createOffer($vendor, ['value' => 25, 'minimum_total' => 0]);
        $token = $buyer->createToken('test')->plainTextToken;
        $addressId = $this->createAddressFor($token);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        $orderId = $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'offer-key-1',
                'offer_id' => $offerId,
            ])
            ->assertCreated()
            ->assertJsonPath('total', '40.00')
            ->assertJsonPath('delivery_fee', '10.00')
            ->assertJsonPath('after_discount', '40.00')
            ->json('id');

        $this->assertDatabaseHas('um_user_offers', [
            'user_id' => $buyer->id,
            'order_id' => $orderId,
            'offer_id' => $offerId,
            'product_id' => $product->id,
            'value' => '10.00',
        ]);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 8]);
        $this->assertDatabaseMissing('pm_carts', ['buyer_id' => $buyer->id]);
        $this->assertDatabaseCount('pm_cart_items', 0);
    }

    public function test_checkout_allocates_offer_usage_once_across_eligible_products_and_replays_without_duplicates(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $eligibleOne = $this->createProduct($vendor);
        $eligibleTwo = $this->createProduct($vendor);
        $excluded = $this->createProduct($vendor);
        $variationOneA = $this->createVariation($eligibleOne, ['price' => 12.34, 'quantity' => 5]);
        $variationOneB = $this->createVariation($eligibleOne, ['price' => 3.33, 'quantity' => 5]);
        $variationTwo = $this->createVariation($eligibleTwo, ['price' => 20.00, 'quantity' => 5]);
        $variationExcluded = $this->createVariation($excluded, ['price' => 10.00, 'quantity' => 5]);
        $offerId = $this->createOffer($vendor, ['value' => 25, 'minimum_total' => 0]);
        $now = now();

        DB::table('vn_offers_products')->insert([
            ['offer_id' => $offerId, 'product_id' => $eligibleOne->id, 'created_at' => $now, 'updated_at' => $now],
            ['offer_id' => $offerId, 'product_id' => $eligibleTwo->id, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $token = $buyer->createToken('test')->plainTextToken;
        $addressId = $this->createAddressFor($token);

        foreach ([$variationOneA, $variationOneB, $variationTwo, $variationExcluded] as $variation) {
            $this->withToken($token)
                ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 1])
                ->assertCreated();
        }

        $payload = [
            'address_book_id' => $addressId,
            'idempotency_key' => 'offer-split-key',
            'offer_id' => $offerId,
        ];

        $orderId = $this->withToken($token)
            ->postJson('/api/v1/checkout', $payload)
            ->assertCreated()
            ->assertJsonPath('total', '45.67')
            ->assertJsonPath('after_discount', '46.75')
            ->json('id');

        // Eligible product lines aggregate to one row each; excluded product gets none.
        $this->assertDatabaseCount('um_user_offers', 2);
        $this->assertDatabaseHas('um_user_offers', [
            'order_id' => $orderId,
            'offer_id' => $offerId,
            'product_id' => $eligibleOne->id,
            'value' => '3.92',
        ]);
        $this->assertDatabaseHas('um_user_offers', [
            'order_id' => $orderId,
            'offer_id' => $offerId,
            'product_id' => $eligibleTwo->id,
            'value' => '5.00',
        ]);
        $this->assertDatabaseMissing('um_user_offers', [
            'order_id' => $orderId,
            'product_id' => $excluded->id,
        ]);

        $usageCents = (int) round((float) DB::table('um_user_offers')->where('order_id', $orderId)->sum('value') * 100);
        $this->assertSame(892, $usageCents);

        foreach ([$variationOneA, $variationOneB, $variationTwo, $variationExcluded] as $variation) {
            $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 4]);
        }

        $this->withToken($token)
            ->postJson('/api/v1/checkout', $payload)
            ->assertOk()
            ->assertJsonPath('id', $orderId);

        $this->assertDatabaseCount('pm_orders', 1);
        $this->assertDatabaseCount('pm_order_details', 4);
        $this->assertDatabaseCount('um_user_offers', 2);
        foreach ([$variationOneA, $variationOneB, $variationTwo, $variationExcluded] as $variation) {
            $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 4]);
        }
    }

    public function test_checkout_rejects_invalid_cart_address_discount_and_stock(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $variation = $this->createVariation($this->createProduct($vendor), ['price' => 10.00, 'quantity' => 2]);
        $token = $buyer->createToken('test')->plainTextToken;
        $otherAddressId = $this->createAddressFor($otherBuyer->createToken('test')->plainTextToken);
        $addressId = $this->createAddressFor($token);
        $couponId = $this->createCoupon($vendor, ['code' => 'SAVE10', 'value' => 10, 'minimum_total' => 0]);
        $offerId = $this->createOffer($vendor, ['value' => 10, 'minimum_total' => 0]);

        $this->withToken($token)
            ->postJson('/api/v1/checkout', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['address_book_id', 'idempotency_key']);

        // Empty cart is rejected.
        $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'empty-cart',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        // Another buyer's address is rejected.
        $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $otherAddressId,
                'idempotency_key' => 'foreign-address',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['address_book_id']);

        // Coupon and offer cannot stack.
        $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'both-discounts',
                'coupon_code' => 'SAVE10',
                'offer_id' => $offerId,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['discount']);

        // Invalid or exhausted promotion is rejected.
        $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'bad-coupon',
                'coupon_code' => 'NOPE',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        // Stock may drop after the item was added.
        $variation->update(['quantity' => 1]);
        $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'low-stock',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseCount('pm_orders', 0);
        $this->assertDatabaseCount('pm_order_details', 0);
        $this->assertDatabaseCount('um_user_coupons', 0);
        $this->assertDatabaseCount('um_user_offers', 0);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 1]);
        $this->assertDatabaseHas('pm_carts', ['buyer_id' => $buyer->id, 'vendor_id' => $vendor->id]);
        $this->assertDatabaseCount('pm_cart_items', 1);
        $this->assertDatabaseHas('vn_coupons', ['id' => $couponId, 'code' => 'SAVE10']);
    }

    private function createAddressFor(string $token): int
    {
        $this->app['auth']->forgetGuards();

        return (int) $this->withToken($token)
            ->postJson('/api/v1/addresses', [
                'name' => 'Home',
                'details' => 'Main street 1',
                'mobile_no' => '0591234567',
                'location' => ['lat' => 31.9539, 'lng' => 35.9106],
            ])
            ->assertCreated()
            ->json('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createCoupon(Vendor $vendor, array $overrides = []): int
    {
        $now = now();

        return DB::table('vn_coupons')->insertGetId(array_merge([
            'code' => 'COUPON-'.(DB::table('vn_coupons')->count() + 1),
            'name' => 'Test Coupon',
            'description' => 'Test coupon description',
            'vendor_id' => $vendor->id,
            'status' => true,
            'admin_status' => $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved'),
            'amount' => 5,
            'value' => 10,
            'minimum_total' => 20,
            'starting_date' => $now->copy()->subDay()->toDateString(),
            'ended_date' => $now->copy()->addDay()->toDateString(),
            'type_id' => $this->catalogLookupId('vn_coupons_types', 'percentage'),
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOffer(Vendor $vendor, array $overrides = []): int
    {
        $now = now();

        return DB::table('vn_offers')->insertGetId(array_merge([
            'code' => 'OFFER-'.(DB::table('vn_offers')->count() + 1),
            'name' => 'Test Offer',
            'description' => 'Test offer description',
            'vendor_id' => $vendor->id,
            'status' => true,
            'admin_status' => $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved'),
            'amount' => 5,
            'value' => 10,
            'minimum_total' => 20,
            'starting_date' => $now->copy()->subDay()->toDateString(),
            'ended_date' => $now->copy()->addDay()->toDateString(),
            'type_id' => $this->catalogLookupId('vn_coupons_types', 'percentage'),
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }
}
