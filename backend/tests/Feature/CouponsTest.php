<?php

namespace Tests\Feature;

use App\Models\Vendor;
use App\Services\CouponService;
use Database\Seeders\SonicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class CouponsTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SonicSeeder::class);
    }

    public function test_coupon_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/coupons?vendor_id=1')->assertUnauthorized();
        $this->postJson('/api/v1/coupons/validate', ['code' => 'SAVE10'])->assertUnauthorized();
    }

    public function test_index_returns_only_currently_valid_coupons_for_the_vendor(): void
    {
        $buyer = $this->createBuyer();
        $vendorOne = $this->createVendor();
        $vendorTwo = $this->createVendor(['company_name' => 'Other Vendor']);
        $token = $buyer->createToken('test')->plainTextToken;

        $percentage = $this->createCoupon($vendorOne, ['code' => 'SAVE10', 'value' => 10]);
        $shipping = $this->createCoupon($vendorOne, [
            'code' => 'FREESHIP',
            'type' => 'free_shipping',
            'value' => 0,
            'minimum_total' => 0,
        ]);

        // Ineligible rows for the requested vendor.
        $this->createCoupon($vendorOne, ['code' => 'OFF', 'status' => false]);
        $this->createCoupon($vendorOne, ['code' => 'PENDING', 'admin_status' => 'pending']);
        $this->createCoupon($vendorOne, ['code' => 'REJECTED', 'admin_status' => 'rejected']);
        $this->createCoupon($vendorOne, [
            'code' => 'FUTURE',
            'starting_date' => now()->addDay()->toDateString(),
            'ended_date' => now()->addDays(2)->toDateString(),
        ]);
        $this->createCoupon($vendorOne, [
            'code' => 'EXPIRED',
            'starting_date' => now()->subDays(2)->toDateString(),
            'ended_date' => now()->subDay()->toDateString(),
        ]);
        $this->createCoupon($vendorOne, ['code' => 'PRIVATE', 'is_public' => false]);
        $this->createCoupon($vendorOne, ['code' => 'USEDUP', 'amount' => 0]);
        $this->createCoupon($vendorOne, ['code' => 'DELETED', 'deleted_at' => now()]);
        $this->createCoupon($vendorTwo, ['code' => 'OTHER']);

        $response = $this->withToken($token)
            ->getJson("/api/v1/coupons?vendor_id={$vendorOne->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $percentage)
            ->assertJsonPath('data.0.code', 'SAVE10')
            ->assertJsonPath('data.0.type', 'percentage')
            ->assertJsonPath('data.0.value', 10)
            ->assertJsonPath('data.0.minimum_total', 20)
            ->assertJsonPath('data.1.id', $shipping)
            ->assertJsonPath('data.1.code', 'FREESHIP')
            ->assertJsonPath('data.1.type', 'free_shipping');

        foreach (['status', 'admin_status', 'type_id', 'deleted_at', 'created_at', 'updated_at'] as $private) {
            $response->assertJsonMissingPath('data.0.'.$private);
        }

        $this->withToken($token)
            ->getJson('/api/v1/coupons')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vendor_id']);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/coupons?vendor_id='.$vendorTwo->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'OTHER');
    }

    public function test_validate_uses_own_cart_subtotal_and_ignores_client_totals(): void
    {
        $buyer = $this->createBuyer();
        $otherVendor = $this->createVendor(['company_name' => 'Other Vendor']);
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product, ['price' => 25.00, 'quantity' => 10]);
        $token = $buyer->createToken('test')->plainTextToken;

        $this->createCoupon($vendor, [
            'code' => 'SAVE10',
            'value' => 10,
            'minimum_total' => 20,
            'amount' => 2,
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated()
            ->assertJsonPath('total', 50);

        $this->withToken($token)
            ->postJson('/api/v1/coupons/validate', [
                'code' => 'SAVE10',
                'vendor_id' => $otherVendor->id,
                'subtotal_cents' => 1,
                'total_cents' => 1,
                'discount_cents' => 999999,
            ])
            ->assertOk()
            ->assertJsonPath('code', 'SAVE10')
            ->assertJsonPath('discount_cents', 500);
    }

    public function test_validate_handles_free_shipping_and_rejections(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $otherVendor = $this->createVendor(['company_name' => 'Other Vendor']);
        $variation = $this->createVariation($this->createProduct($vendor), ['price' => 10.00, 'quantity' => 10]);
        $token = $buyer->createToken('test')->plainTextToken;

        $this->createCoupon($vendor, [
            'code' => 'FREESHIP',
            'type' => 'free_shipping',
            'value' => 0,
            'minimum_total' => 0,
        ]);
        $this->createCoupon($vendor, [
            'code' => 'MIN50',
            'value' => 10,
            'minimum_total' => 50,
        ]);
        $this->createCoupon($vendor, ['code' => 'USEDUP', 'amount' => 0]);
        $this->createCoupon($vendor, ['code' => 'OFF', 'status' => false]);
        $this->createCoupon($vendor, ['code' => 'PENDING', 'admin_status' => 'pending']);
        $this->createCoupon($otherVendor, ['code' => 'OTHER']);

        $path = '/api/v1/coupons/validate';

        // Validation requires an existing own cart.
        $this->withToken($token)
            ->postJson($path, ['code' => 'FREESHIP'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 1])
            ->assertCreated();

        $this->withToken($token)
            ->postJson($path, ['code' => 'FREESHIP', 'shipping_cents' => 350])
            ->assertOk()
            ->assertJsonPath('discount_cents', 1000);

        foreach ([
            ['code' => 'MIN50'],
            ['code' => 'USEDUP'],
            ['code' => 'OFF'],
            ['code' => 'PENDING'],
            ['code' => 'OTHER'],
            ['code' => 'UNKNOWN'],
            [],
        ] as $payload) {
            $this->withToken($token)
                ->postJson($path, $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['code']);
        }

        $this->app['auth']->forgetGuards();

        // Another buyer has no cart, so the same coupon cannot be validated against this cart.
        $this->withToken($this->createBuyer()->createToken('test')->plainTextToken)
            ->postJson($path, ['code' => 'FREESHIP', 'shipping_cents' => 350])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);
    }

    public function test_service_discount_returns_cents_and_caps_percentage(): void
    {
        $vendor = $this->createVendor();
        $this->createCoupon($vendor, [
            'code' => 'HALF',
            'value' => 50,
            'minimum_total' => 10,
            'amount' => 1,
        ]);
        $this->createCoupon($vendor, [
            'code' => 'OVER',
            'value' => 150,
            'minimum_total' => 0,
        ]);

        $service = app(CouponService::class);

        $this->assertSame(500, $service->discount($vendor->id, 'HALF', 1000, 300));
        $this->assertSame(1000, $service->discount($vendor->id, 'OVER', 1000, 300));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createCoupon(Vendor $vendor, array $overrides = []): int
    {
        $typeCode = $overrides['type'] ?? 'percentage';
        unset($overrides['type']);

        $adminCode = $overrides['admin_status'] ?? 'approved';
        unset($overrides['admin_status']);

        $now = now();

        return DB::table('vn_coupons')->insertGetId(array_merge([
            'code' => 'COUPON-'.(DB::table('vn_coupons')->count() + 1),
            'name' => 'Test Coupon',
            'description' => 'Test coupon description',
            'vendor_id' => $vendor->id,
            'status' => true,
            'admin_status' => $this->catalogLookupId('um_admin_status_for_vendor_activities', $adminCode),
            'amount' => 5,
            'value' => 10,
            'minimum_total' => 20,
            'starting_date' => $now->copy()->subDay()->toDateString(),
            'ended_date' => $now->copy()->addDay()->toDateString(),
            'type_id' => $this->catalogLookupId('vn_coupons_types', $typeCode),
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }
}
