<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\OfferService;
use Database\Seeders\SonicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class OffersTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SonicSeeder::class);
    }

    public function test_offers_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/offers?vendor_id=1')->assertUnauthorized();
    }

    public function test_index_returns_only_currently_valid_offers_for_the_vendor(): void
    {
        $buyer = $this->createBuyer();
        $vendorOne = $this->createVendor();
        $vendorTwo = $this->createVendor(['company_name' => 'Other Vendor']);
        $token = $buyer->createToken('test')->plainTextToken;
        $product = $this->createProduct($vendorOne);

        $percentage = $this->createOffer($vendorOne, [
            'code' => 'SAVE10',
            'value' => 10,
            'products' => [$product->id],
        ]);
        $shipping = $this->createOffer($vendorOne, [
            'code' => 'FREESHIP',
            'type' => 'free_shipping',
            'value' => 0,
            'minimum_total' => 0,
        ]);

        $this->createOffer($vendorOne, ['code' => 'OFF', 'status' => false]);
        $this->createOffer($vendorOne, ['code' => 'PENDING', 'admin_status' => 'pending']);
        $this->createOffer($vendorOne, ['code' => 'REJECTED', 'admin_status' => 'rejected']);
        $this->createOffer($vendorOne, [
            'code' => 'FUTURE',
            'starting_date' => now()->addDay()->toDateString(),
            'ended_date' => now()->addDays(2)->toDateString(),
        ]);
        $this->createOffer($vendorOne, [
            'code' => 'EXPIRED',
            'starting_date' => now()->subDays(2)->toDateString(),
            'ended_date' => now()->subDay()->toDateString(),
        ]);
        $this->createOffer($vendorOne, ['code' => 'USEDUP', 'amount' => 0]);
        $this->createOffer($vendorOne, ['code' => 'DELETED', 'deleted_at' => now()]);
        $this->createOffer($vendorTwo, ['code' => 'OTHER']);

        $response = $this->withToken($token)
            ->getJson("/api/v1/offers?vendor_id={$vendorOne->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $percentage)
            ->assertJsonPath('data.0.code', 'SAVE10')
            ->assertJsonPath('data.0.type', 'percentage')
            ->assertJsonPath('data.0.value', 10)
            ->assertJsonPath('data.0.minimum_total', 20)
            ->assertJsonPath('data.0.product_ids', [$product->id])
            ->assertJsonPath('data.1.id', $shipping)
            ->assertJsonPath('data.1.code', 'FREESHIP')
            ->assertJsonPath('data.1.type', 'free_shipping')
            ->assertJsonPath('data.1.product_ids', []);

        foreach (['status', 'admin_status', 'type_id', 'deleted_at', 'created_at', 'updated_at'] as $private) {
            $response->assertJsonMissingPath('data.0.'.$private);
        }

        $this->withToken($token)
            ->getJson('/api/v1/offers')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vendor_id']);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/offers?vendor_id='.$vendorTwo->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'OTHER');
    }

    public function test_discount_handles_all_or_selected_products_and_types(): void
    {
        $vendor = $this->createVendor();
        $productOne = $this->createProduct($vendor);
        $productTwo = $this->createProduct($vendor);

        // Minimum matches the $15.00 order total so the exact boundary is accepted.
        $this->createOffer($vendor, ['code' => 'ALL10', 'value' => 10, 'minimum_total' => 15]);
        $selected = $this->createOffer($vendor, [
            'code' => 'HALFONE',
            'value' => 50,
            'minimum_total' => 0,
            'products' => [$productOne->id],
        ]);
        $over = $this->createOffer($vendor, [
            'code' => 'OVER',
            'value' => 150,
            'minimum_total' => 0,
            'products' => [$productOne->id],
        ]);
        $shipping = $this->createOffer($vendor, [
            'code' => 'SHIPSELECT',
            'type' => 'free_shipping',
            'value' => 0,
            'minimum_total' => 0,
            'products' => [$productOne->id],
        ]);
        $allShipping = $this->createOffer($vendor, [
            'code' => 'SHIPALL',
            'type' => 'free_shipping',
            'value' => 0,
            'minimum_total' => 0,
        ]);

        $lines = [
            ['product_id' => $productOne->id, 'subtotal_cents' => 1000],
            ['product_id' => $productTwo->id, 'subtotal_cents' => 500],
        ];

        $service = app(OfferService::class);

        $this->assertSame(150, $service->discount($vendor->id, $this->offerId('ALL10'), $lines, 350));
        // Only the selected product is discounted; duplicate lines for it are aggregated once.
        $this->assertSame(500, $service->discount($vendor->id, $selected, [
            ['product_id' => $productOne->id, 'subtotal_cents' => 600],
            ['product_id' => $productOne->id, 'subtotal_cents' => 400],
            ['product_id' => $productTwo->id, 'subtotal_cents' => 500],
        ], 350));
        $this->assertSame(1000, $service->discount($vendor->id, $over, $lines, 350));
        $this->assertSame(350, $service->discount($vendor->id, $shipping, $lines, 350));
        $this->assertSame(0, $service->discount($vendor->id, $shipping, [
            ['product_id' => $productTwo->id, 'subtotal_cents' => 500],
        ], 350));
        $this->assertSame(350, $service->discount($vendor->id, $allShipping, $lines, 350));
    }

    public function test_service_rejects_inactive_unapproved_out_of_date_exhausted_and_foreign_offers(): void
    {
        $vendor = $this->createVendor();
        $otherVendor = $this->createVendor(['company_name' => 'Other Vendor']);
        $lines = [['product_id' => 1, 'subtotal_cents' => 5000]];

        $offerIds = [
            $this->createOffer($vendor, ['code' => 'OFF', 'status' => false]),
            $this->createOffer($vendor, ['code' => 'PENDING', 'admin_status' => 'pending']),
            $this->createOffer($vendor, [
                'code' => 'FUTURE',
                'starting_date' => now()->addDay()->toDateString(),
                'ended_date' => now()->addDays(2)->toDateString(),
            ]),
            $this->createOffer($vendor, [
                'code' => 'EXPIRED',
                'starting_date' => now()->subDays(2)->toDateString(),
                'ended_date' => now()->subDay()->toDateString(),
            ]),
            $this->createOffer($vendor, ['code' => 'USEDUP', 'amount' => 0]),
            $this->createOffer($vendor, ['code' => 'DELETED', 'deleted_at' => now()]),
            $this->createOffer($otherVendor, ['code' => 'OTHER']),
        ];

        $this->createOffer($vendor, ['code' => 'MIN50', 'minimum_total' => 50]);
        $minimumId = $this->offerId('MIN50');

        $service = app(OfferService::class);

        foreach ($offerIds as $offerId) {
            $this->assertOfferRejected($service, $vendor->id, $offerId, $lines, 300);
        }

        $this->assertOfferRejected(
            $service,
            $vendor->id,
            $minimumId,
            [['product_id' => 1, 'subtotal_cents' => 4999]],
            300,
        );
    }

    public function test_usage_counts_distinct_orders_not_per_product_rows(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $productOne = $this->createProduct($vendor);
        $productTwo = $this->createProduct($vendor);
        $order = $this->createOrder($buyer, $vendor);

        $doubleRows = $this->createOffer($vendor, ['code' => 'TWICE', 'amount' => 2, 'minimum_total' => 0]);
        $exhausted = $this->createOffer($vendor, ['code' => 'ONCE', 'amount' => 1, 'minimum_total' => 0]);

        foreach ([[$doubleRows, $productOne], [$doubleRows, $productTwo], [$exhausted, $productOne]] as [$offerId, $product]) {
            DB::table('um_user_offers')->insert([
                'user_id' => $buyer->id,
                'order_id' => $order,
                'offer_id' => $offerId,
                'product_id' => $product->id,
                'value' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $service = app(OfferService::class);
        $lines = [['product_id' => $productOne->id, 'subtotal_cents' => 1000]];

        // Two rows from one order must not consume an amount of 2 twice.
        $this->assertSame(100, $service->discount($vendor->id, $doubleRows, $lines, 300));
        $this->assertOfferRejected($service, $vendor->id, $exhausted, $lines, 300);
    }

    /**
     * @param  array<int, array{product_id: int, subtotal_cents: int}>  $lines
     */
    private function assertOfferRejected(
        OfferService $service,
        int $vendorId,
        int $offerId,
        array $lines,
        int $shippingCents,
    ): void {
        try {
            $service->discount($vendorId, $offerId, $lines, $shippingCents);
            $this->fail('Expected the offer to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('offer_id', $exception->errors());
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOffer(Vendor $vendor, array $overrides = []): int
    {
        $typeCode = $overrides['type'] ?? 'percentage';
        unset($overrides['type']);

        $adminCode = $overrides['admin_status'] ?? 'approved';
        unset($overrides['admin_status']);

        $productIds = $overrides['products'] ?? [];
        unset($overrides['products']);

        $now = now();
        $offerId = DB::table('vn_offers')->insertGetId(array_merge([
            'code' => 'OFFER-'.(DB::table('vn_offers')->count() + 1),
            'name' => 'Test Offer',
            'description' => 'Test offer description',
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

        foreach ($productIds as $productId) {
            DB::table('vn_offers_products')->insert([
                'offer_id' => $offerId,
                'product_id' => $productId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $offerId;
    }

    private function offerId(string $code): int
    {
        return (int) DB::table('vn_offers')->where('code', $code)->value('id');
    }

    private function createOrder(User $buyer, Vendor $vendor): int
    {
        $now = now();
        $addressId = DB::table('um_address_books')->insertGetId([
            'user_id' => $buyer->id,
            'name' => 'Test Address',
            'details' => 'Test address details',
            'mobile_no' => '0590000000',
            'location' => json_encode(['lat' => 31.95, 'lng' => 35.91]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return DB::table('pm_orders')->insertGetId([
            'buyer_id' => $buyer->id,
            'seller_id' => $vendor->id,
            'driver_id' => null,
            'address_book_id' => $addressId,
            'location' => json_encode(['lat' => 31.95, 'lng' => 35.91]),
            'total' => 10,
            'delivery_fee' => 3,
            'after_discount' => 13,
            'last_status' => $this->catalogLookupId('pm_order_status', 'pending_payment'),
            'checkout_status' => 'pending',
            'idempotency_key' => 'order-'.$buyer->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
