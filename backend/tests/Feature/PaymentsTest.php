<?php

namespace Tests\Feature;

use App\Models\ProductVariation;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CouponService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_sandbox_payment_requires_buyer_auth_and_rejects_foreign_orders_and_cards(): void
    {
        [$buyer, $token, $vendor, $variation, $couponId, $orderId] = $this->createOrderWithDiscount();

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->postJson("/api/v1/orders/{$orderId}/payment")->assertUnauthorized();

        $other = $this->createBuyer();
        $otherToken = $other->createToken('test')->plainTextToken;

        $this->withToken($otherToken)
            ->postJson("/api/v1/orders/{$orderId}/payment")
            ->assertNotFound();

        $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/payment", ['card_number' => '4111111111111111'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['card_number']);

        $this->assertDatabaseCount('pm_payments', 0);
        $this->assertDatabaseHas('pm_orders', ['id' => $orderId, 'checkout_status' => 'pending']);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 3]);
        $this->assertDatabaseHas('um_user_coupons', ['order_id' => $orderId, 'coupon_id' => $couponId]);
    }

    public function test_restarting_payment_reuses_reference_and_renews_expired_signature_only_for_owner(): void
    {
        [, $token, , $variation, $couponId, $orderId] = $this->createOrderWithDiscount();
        $path = "/api/v1/orders/{$orderId}/payment";
        $first = $this->withToken($token)->postJson($path)->assertCreated();
        $this->travel(16)->minutes();
        $this->postJson($this->pathWithQuery($first->json('confirmation_url')))->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->withToken($this->createBuyer()->createToken('other')->plainTextToken)
            ->postJson($path)->assertNotFound();
        $this->app['auth']->forgetGuards();
        $retry = $this->withToken($token)->postJson($path)->assertCreated()
            ->assertJsonPath('id', $first->json('id'))
            ->assertJsonPath('transaction_reference', $first->json('transaction_reference'))
            ->assertJsonPath('amount', '37.45');

        $this->assertDatabaseCount('pm_payments', 1);
        $this->assertDatabaseCount('pm_order_state', 0);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 3]);
        $this->assertDatabaseHas('um_user_coupons', ['order_id' => $orderId, 'coupon_id' => $couponId]);
        $this->postJson($this->pathWithQuery($retry->json('confirmation_url')))->assertOk()->assertJsonPath('status', 'paid');
        $this->postJson($path)->assertUnprocessable();
    }

    public function test_database_allows_payment_history_but_rejects_a_second_pending_payment(): void
    {
        [, $token, , , , $orderId] = $this->createOrderWithDiscount();
        $payment = $this->withToken($token)->postJson("/api/v1/orders/{$orderId}/payment")->assertCreated();
        $row = [
            'order_id' => $orderId,
            'provider' => 'sandbox',
            'amount' => $payment->json('amount'),
            'currency_id' => $payment->json('currency_id'),
        ];
        foreach (['old-1', 'old-2'] as $reference) {
            DB::table('pm_payments')->insert($row + ['transaction_reference' => $reference, 'status' => 'failed']);
        }

        $this->assertDatabaseCount('pm_payments', 3);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('pm_payments')->insert($row + ['transaction_reference' => 'duplicate', 'status' => 'pending']);
    }

    public function test_guard_migration_stops_before_modifying_existing_duplicates(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('legacy');
        try {
            DB::statement('CREATE TABLE pm_payments (order_id INTEGER, status TEXT)');
            DB::table('pm_payments')->insert(array_fill(0, 2, ['order_id' => 1, 'status' => 'pending']));
            $migration = require database_path('migrations/2026_12_20_000001_add_pending_payment_guard.php');
            try {
                $migration->up();
                $this->fail('The migration must refuse duplicate pending payments.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('Multiple pending payments', $e->getMessage());
            }

            $this->assertSame(2, DB::table('pm_payments')->where('status', 'pending')->count());
            $this->assertEmpty(DB::select("PRAGMA index_list('pm_payments')"));
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('legacy');
        }
    }

    public function test_sandbox_does_not_reuse_or_confirm_a_different_providers_payment(): void
    {
        [, $token, , , , $orderId] = $this->createOrderWithDiscount();
        $path = "/api/v1/orders/{$orderId}/payment";
        $payment = $this->withToken($token)->postJson($path)->assertCreated();
        DB::table('pm_payments')->where('id', $payment->json('id'))->update(['provider' => 'other']);
        $this->postJson($path)->assertUnprocessable();
        $this->postJson($this->pathWithQuery($payment->json('confirmation_url')))->assertUnprocessable();
        $this->assertDatabaseCount('pm_payments', 1);
        $this->assertDatabaseCount('pm_order_state', 0);
    }

    public function test_payment_confirm_verifies_signature_reference_amount_and_replays_paid_once(): void
    {
        [$buyer, $token, $vendor, $variation, $couponId, $orderId] = $this->createOrderWithDiscount();

        $start = $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/payment")
            ->assertCreated()
            ->assertJsonPath('provider', 'sandbox')
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('amount', '37.45');

        $reference = $start->json('transaction_reference');
        $url = $start->json('confirmation_url');

        $this->assertNotEmpty($url);
        $this->assertDatabaseHas('pm_payments', [
            'order_id' => $orderId,
            'transaction_reference' => $reference,
            'status' => 'pending',
            'amount' => '37.45',
        ]);

        // Invalid signature is rejected before any state transition.
        $tampered = preg_replace('/signature=[^&]+/', 'signature=invalid', $url);
        $this->withToken($token)
            ->postJson($this->pathWithQuery($tampered))
            ->assertForbidden();

        // Valid signature still requires matching reference and amount.
        $this->withToken($token)
            ->postJson($this->pathWithQuery($url).'&reference=WRONG', [])
            ->assertForbidden();

        $validParts = $this->splitUrl($url);

        $this->withToken($token)
            ->postJson($validParts['path'].'?'.$validParts['query'], ['reference' => 'SBX-WRONG'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reference']);

        $this->withToken($token)
            ->postJson($validParts['path'].'?'.$validParts['query'], ['amount' => '0.01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);

        $this->assertDatabaseHas('pm_payments', ['id' => $start->json('id'), 'status' => 'pending']);
        $this->assertDatabaseHas('pm_orders', ['id' => $orderId, 'checkout_status' => 'pending']);
        $this->assertDatabaseCount('pm_order_state', 0);

        // Confirm once, then replay the same signed confirmation.
        $paid = $this->withToken($token)
            ->postJson($validParts['path'].'?'.$validParts['query'])
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('order_status', 'paid')
            ->assertJsonPath('order.checkout_status', 'paid');

        $paidAt = $paid->json('paid_at');
        $this->assertNotNull($paidAt);
        $this->assertDatabaseHas('pm_payments', [
            'id' => $start->json('id'),
            'status' => 'paid',
            'paid_at' => $paidAt,
        ]);
        $this->assertDatabaseHas('pm_orders', [
            'id' => $orderId,
            'last_status' => $this->catalogLookupId('pm_order_status', 'paid'),
            'checkout_status' => 'paid',
        ]);
        $this->assertDatabaseCount('pm_order_state', 1);
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $this->catalogLookupId('pm_order_status', 'paid'),
            'created_by' => $buyer->id,
        ]);

        $this->withToken($token)
            ->postJson($validParts['path'].'?'.$validParts['query'])
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('paid_at', $paidAt);

        $this->assertDatabaseCount('pm_payments', 1);
        $this->assertDatabaseCount('pm_order_state', 1);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 3]);
        $this->assertDatabaseHas('um_user_coupons', ['order_id' => $orderId, 'coupon_id' => $couponId]);

        // Paid orders cannot start another transaction.
        $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/payment")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseCount('pm_payments', 1);
    }

    public function test_failed_payment_releases_stock_and_discount_once_and_cancels_order(): void
    {
        [$buyer, $token, $vendor, $variation, $couponId, $orderId] = $this->createOrderWithDiscount();

        $start = $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/payment", ['outcome' => 'failure'])
            ->assertCreated();

        $url = $start->json('confirmation_url');
        $parts = $this->splitUrl($url);

        $failed = $this->withToken($token)
            ->postJson($parts['path'].'?'.$parts['query'])
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('order_status', 'cancelled')
            ->assertJsonPath('order.checkout_status', 'cancelled');

        $this->assertNull($failed->json('paid_at'));
        $this->assertDatabaseHas('pm_payments', [
            'order_id' => $orderId,
            'status' => 'failed',
            'paid_at' => null,
        ]);
        $this->assertDatabaseHas('pm_orders', [
            'id' => $orderId,
            'last_status' => $this->catalogLookupId('pm_order_status', 'cancelled'),
            'checkout_status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 5]);
        $this->assertDatabaseMissing('um_user_coupons', ['order_id' => $orderId]);
        $this->assertDatabaseMissing('um_user_offers', ['order_id' => $orderId]);
        $this->assertDatabaseCount('pm_order_state', 1);
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $this->catalogLookupId('pm_order_status', 'cancelled'),
            'created_by' => $buyer->id,
        ]);

        // Replaying the failure must not release stock or add history again.
        $this->withToken($token)
            ->postJson($parts['path'].'?'.$parts['query'])
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('order_status', 'cancelled');

        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 5]);
        $this->assertDatabaseMissing('um_user_coupons', ['order_id' => $orderId]);
        $this->assertDatabaseCount('pm_order_state', 1);

        // Cancelled orders cannot start another transaction.
        $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/payment")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);
    }

    public function test_cancel_and_expiry_can_never_restore_the_same_stock_twice(): void
    {
        [, $token, , $variation, , $id] = $this->createOrderWithDiscount();
        $path = "/api/v1/orders/$id";
        $url = $this->withToken($token)->postJson("$path/payment")->assertCreated()->json('confirmation_url');
        $this->app['auth']->forgetGuards();
        $this->withToken($this->createBuyer()->createToken('other')->plainTextToken)->postJson("$path/cancel")->assertNotFound();
        $this->app['auth']->forgetGuards();
        for ($i = 0; $i < 2; $i++) {
            $this->withToken($token)->postJson("$path/cancel")->assertOk()->assertJsonPath('cancellation_reason', 'buyer');
        }
        $this->postJson($this->pathWithQuery($url))->assertUnprocessable();
        $this->travel(1)->hour();
        $this->artisan('orders:expire-pending')->assertSuccessful();
        $this->assertSame(5, (int) $variation->fresh()->quantity);
        $this->assertDatabaseCount('um_user_coupons', 0);
        $this->assertDatabaseCount('pm_order_state', 1);
        $this->assertDatabaseHas('pm_payments', ['order_id' => $id, 'status' => 'cancelled']);
    }

    public function test_expiry_is_enforced_before_cron_and_repeated_runs_are_safe(): void
    {
        config(['sonic.pending_minutes' => 2]);
        [, $token, , $variation, , $id] = $this->createOrderWithDiscount();
        $path = "/api/v1/orders/$id";
        $url = $this->withToken($token)->postJson("$path/payment")->assertCreated()->json('confirmation_url');
        $this->artisan('orders:expire-pending')->assertSuccessful();
        $this->assertSame(3, (int) $variation->fresh()->quantity);
        $this->travel(2)->minutes();
        $this->postJson($this->pathWithQuery($url))->assertUnprocessable();
        $this->postJson("$path/payment")->assertUnprocessable();
        $this->artisan('orders:expire-pending')->assertSuccessful();
        $this->artisan('orders:expire-pending')->assertSuccessful();
        $this->postJson("$path/cancel")->assertOk()->assertJsonPath('cancellation_reason', 'expired');
        $this->assertSame(5, (int) $variation->fresh()->quantity);
        $this->assertDatabaseCount('pm_order_state', 1);
        $this->assertDatabaseCount('um_user_coupons', 0);
    }

    public function test_coupon_limit_is_per_buyer_and_released_on_cancellation(): void
    {
        [$buyer,$token,$vendor,,$coupon,$order] = $this->createOrderWithDiscount();
        DB::table('vn_coupons')->where('id', $coupon)->update(['max_uses_per_user' => 1]);
        $service = app(CouponService::class);
        try {
            $service->discount($vendor->id, 'SAVE10', 3000, 1000, $buyer->id);
            $this->fail('Limit bypassed');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }
        $this->assertSame(300, $service->discount($vendor->id, 'SAVE10', 3000, 1000, $this->createBuyer()->id));
        $this->withToken($token)->postJson("/api/v1/orders/$order/cancel")->assertOk();
        $this->assertSame(300, $service->discount($vendor->id, 'SAVE10', 3000, 1000, $buyer->id));
    }

    public function test_paid_order_cannot_be_released_by_cron_or_buyer(): void
    {
        [, $token, , $variation, , $id] = $this->createOrderWithDiscount();
        $path = "/api/v1/orders/$id";
        $url = $this->withToken($token)->postJson("$path/payment")->json('confirmation_url');
        $this->postJson($this->pathWithQuery($url))->assertOk();
        $this->travel(1)->hour();
        $this->artisan('orders:expire-pending')->assertSuccessful();
        $this->postJson("$path/cancel")->assertUnprocessable();
        $this->assertSame(3, (int) $variation->fresh()->quantity);
        $this->assertDatabaseCount('um_user_coupons', 1);
    }

    public function test_expired_confirmation_signature_is_rejected(): void
    {
        [$buyer, $token, $vendor, $variation, $couponId, $orderId] = $this->createOrderWithDiscount();

        $expiredUrl = URL::temporarySignedRoute('orders.payment.confirm', now()->subMinute(), [
            'order' => $orderId,
            'reference' => 'SBX-EXPIRED',
            'amount' => '37.45',
        ]);

        $this->withToken($token)
            ->postJson($this->pathWithQuery($expiredUrl))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: string, 2: Vendor, 3: ProductVariation, 4: int, 5: int}
     */
    private function createOrderWithDiscount(): array
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product, ['price' => 15.25, 'quantity' => 5]);
        $token = $buyer->createToken('test')->plainTextToken;
        $couponId = $this->createCoupon($vendor);
        $addressId = $this->createAddressFor($token);

        $this->withToken($token)
            ->postJson('/api/v1/cart/items', ['variation_id' => $variation->id, 'quantity' => 2])
            ->assertCreated();

        $orderId = (int) $this->withToken($token)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'payment-order-'.$buyer->id,
                'coupon_code' => 'SAVE10',
            ])
            ->assertCreated()
            ->assertJsonPath('after_discount', '37.45')
            ->json('id');

        return [$buyer, $token, $vendor, $variation, $couponId, $orderId];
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

    private function createCoupon(Vendor $vendor): int
    {
        $now = now();

        return (int) DB::table('vn_coupons')->insertGetId([
            'code' => 'SAVE10',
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
        ]);
    }

    /**
     * @return array{path: string, query: string}
     */
    private function splitUrl(string $url): array
    {
        return [
            'path' => (string) parse_url($url, PHP_URL_PATH),
            'query' => (string) parse_url($url, PHP_URL_QUERY),
        ];
    }

    private function pathWithQuery(string $url): string
    {
        $parts = $this->splitUrl($url);

        return $parts['path'].($parts['query'] !== '' ? '?'.$parts['query'] : '');
    }
}
