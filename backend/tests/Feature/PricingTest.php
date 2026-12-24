<?php

namespace Tests\Feature;

use App\Models\Vendor;
use App\Services\VendorAvailability;
use Database\Seeders\SonicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    public function test_hours_and_distance_are_enforced_and_priced_by_the_server(): void
    {
        $vendor = $this->createVendor(['starting_time' => '22:00', 'closing_time' => '04:00']);
        config(['sonic.business_timezone' => 'UTC', 'sonic.local.per_km_cents' => 100]);
        $this->travelTo(now()->utc()->setTime(1, 0));
        $service = app(VendorAvailability::class);
        $this->assertGreaterThan(1000, $service->delivery($vendor->id, ['lat' => 31.96, 'lng' => 35.91]));
        try {
            $service->delivery($vendor->id, ['lat' => 0, 'lng' => 0]);
            $this->fail();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('address_book_id', $e->errors());
        }
        $this->travel(5)->hours();
        $this->expectException(ValidationException::class);
        $service->delivery($vendor->id);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SonicSeeder::class);
    }

    public function test_quote_route_requires_authentication(): void
    {
        $this->postJson('/api/v1/checkout/quote')->assertUnauthorized();
    }

    public function test_quote_reprices_own_cart_with_current_price_and_default_local_delivery(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor, null, ['name' => 'Fresh Pizza']);
        $variation = $this->createVariation($product, ['price' => 12.50, 'quantity' => 5]);
        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        // Reprice from current database rows, not the cart snapshot or client payload.
        $variation->update(['price' => 15.25]);

        $this->withToken($token)
            ->postJson('/api/v1/checkout/quote', [
                'buyer_id' => 999999,
                'subtotal' => '0.01',
                'total' => '0.01',
            ])
            ->assertOk()
            ->assertJsonPath('vendor_id', $vendor->id)
            ->assertJsonPath('currency', 'ILS')
            ->assertJsonPath('items.0.product_name', 'Fresh Pizza')
            ->assertJsonPath('items.0.price', '15.25')
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('items.0.line_total', '30.50')
            ->assertJsonPath('subtotal', '30.50')
            ->assertJsonPath('discount', '0.00')
            ->assertJsonPath('delivery_fee', '10.00')
            ->assertJsonPath('total', '40.50');

        $this->app['auth']->forgetGuards();

        $this->withToken($this->createBuyer()->createToken('test')->plainTextToken)
            ->postJson('/api/v1/checkout/quote')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);
    }

    public function test_quote_applies_one_discount_and_refuses_combined_discounts(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $variation = $this->createVariation($this->createProduct($vendor), ['price' => 12.50, 'quantity' => 5]);
        $token = $buyer->createToken('test')->plainTextToken;
        $this->createCoupon($vendor, ['code' => 'SAVE10', 'value' => 10, 'minimum_total' => 20]);
        $offerId = $this->createOffer($vendor, ['value' => 10, 'minimum_total' => 0]);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/v1/checkout/quote', ['coupon_code' => ' SAVE10 '])
            ->assertOk()
            ->assertJsonPath('subtotal', '25.00')
            ->assertJsonPath('discount', '2.50')
            ->assertJsonPath('delivery_fee', '10.00')
            ->assertJsonPath('total', '32.50');

        $this->withToken($token)
            ->postJson('/api/v1/checkout/quote', ['offer_id' => $offerId])
            ->assertOk()
            ->assertJsonPath('discount', '2.50')
            ->assertJsonPath('total', '32.50');

        $this->withToken($token)
            ->postJson('/api/v1/checkout/quote', ['coupon_code' => 'SAVE10', 'offer_id' => $offerId])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['discount']);
    }

    public function test_quote_rejects_empty_cart_hidden_items_low_stock_and_foreign_currency(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $variation = $this->createVariation($this->createProduct($vendor), ['price' => 10.00, 'quantity' => 2]);
        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/checkout/quote')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        // Stock may drop after the item was added; quotes always use current stock.
        $variation->update(['quantity' => 1]);

        $this->withToken($token)
            ->postJson('/api/v1/checkout/quote')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $variation->update(['quantity' => 2]);

        // Products in another currency cannot share the local ILS delivery quote.
        $usdId = DB::table('core_currencies')->insertGetId([
            'code' => 'USD',
            'name' => 'US Dollar',
            'symbol' => '$',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $variation->product->update(['currency_id' => $usdId]);

        $this->withToken($token)
            ->postJson('/api/v1/checkout/quote')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['currency']);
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
