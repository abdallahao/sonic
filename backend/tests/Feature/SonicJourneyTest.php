<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class SonicJourneyTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
    }

    public function test_complete_buyer_driver_journey_persists_stock_status_and_notifications(): void
    {
        $buyer = $this->createBuyer(['full_name' => 'Journey Buyer']);
        $buyer->assignRole('User');

        $vendorOwner = $this->createBuyer(['full_name' => 'Journey Vendor Owner']);
        $vendorOwner->assignRole('Vendor');
        $vendor = $this->createVendor($vendorOwner, ['company_name' => 'Journey Restaurant']);

        $driverUser = $this->createBuyer(['full_name' => 'Journey Driver']);
        $driverUser->assignRole('Driver');
        $driver = $this->createDriverFor($driverUser);

        $product = $this->createProduct($vendor, null, ['name' => 'Journey Pizza']);
        $variation = $this->createVariation($product, ['price' => 15.25, 'quantity' => 5]);
        $couponId = $this->createCoupon($vendor);

        $buyerToken = $buyer->createToken('test')->plainTextToken;
        $driverToken = $driverUser->createToken('test')->plainTextToken;

        $this->app['auth']->forgetGuards();

        $addressId = (int) $this->withToken($buyerToken)
            ->postJson('/api/v1/addresses', [
                'name' => 'Home',
                'details' => 'Journey street 1',
                'mobile_no' => '0591234567',
                'location' => ['lat' => 31.9539, 'lng' => 35.9106],
            ])
            ->assertCreated()
            ->json('id');

        $this->withToken($buyerToken)
            ->postJson('/api/v1/cart/items', [
                'variation_id' => $variation->id,
                'quantity' => 2,
            ])
            ->assertCreated();

        $checkout = $this->withToken($buyerToken)
            ->postJson('/api/v1/checkout', [
                'address_book_id' => $addressId,
                'idempotency_key' => 'journey-checkout-1',
                'coupon_code' => 'SAVE10',
            ])
            ->assertCreated()
            ->assertJsonPath('buyer_id', $buyer->id)
            ->assertJsonPath('seller_id', $vendor->id)
            ->assertJsonPath('total', '30.50')
            ->assertJsonPath('delivery_fee', '10.00')
            ->assertJsonPath('after_discount', '37.45')
            ->assertJsonPath('checkout_status', 'pending')
            ->assertJsonPath('details.0.product_id', $product->id)
            ->assertJsonPath('details.0.variation_id', $variation->id)
            ->assertJsonPath('details.0.quantity', 2);

        $orderId = (int) $checkout->json('id');

        // Stock is decremented when the order is persisted and coupon usage is recorded.
        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 3]);
        $this->assertDatabaseHas('um_user_coupons', [
            'user_id' => $buyer->id,
            'order_id' => $orderId,
            'coupon_id' => $couponId,
            'value' => '3.05',
        ]);

        // Start sandbox payment and reject a tampered signature before confirming the real one.
        $start = $this->withToken($buyerToken)
            ->postJson("/api/v1/orders/{$orderId}/payment")
            ->assertCreated()
            ->assertJsonPath('provider', 'sandbox')
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('amount', '37.45');

        $confirmationUrl = (string) $start->json('confirmation_url');
        $validParts = $this->splitUrl($confirmationUrl);
        $validPath = $validParts['path'].'?'.$validParts['query'];

        $tamperedPath = $this->pathWithQuery((string) preg_replace('/signature=[^&]+/', 'signature=invalid', $confirmationUrl));

        $this->withToken($buyerToken)
            ->postJson($tamperedPath)
            ->assertForbidden();

        $this->assertDatabaseHas('pm_orders', [
            'id' => $orderId,
            'last_status' => $this->catalogLookupId('pm_order_status', 'pending_payment'),
            'checkout_status' => 'pending',
        ]);

        $this->withToken($buyerToken)
            ->postJson($validPath)
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('order_status', 'paid')
            ->assertJsonPath('order.checkout_status', 'paid');

        $this->assertDatabaseHas('pm_payments', [
            'order_id' => $orderId,
            'status' => 'paid',
        ]);

        // Vendor prepares the paid order through the real web fulfillment panel up to READY.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $showUrl = route('dash.fulfillment.show', ['order' => $orderId]);
        $statusUrl = route('dash.fulfillment.status', ['order' => $orderId]);

        $this->actingAs($vendorOwner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Journey Buyer')
            ->assertSee('Journey Pizza');

        foreach (['confirmed', 'preparing', 'ready'] as $code) {
            $this->actingAs($vendorOwner, 'web')
                ->withSession(['locale' => 'en'])
                ->from($showUrl)
                ->post($statusUrl, ['status' => $code])
                ->assertRedirect($showUrl)
                ->assertSessionHas('status');

            $this->assertDatabaseHas('pm_orders', [
                'id' => $orderId,
                'last_status' => $this->catalogLookupId('pm_order_status', $code),
            ]);
        }

        $this->actingAs($vendorOwner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk();

        // Ready transition queued a delivery offer for the eligible driver.
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $orderId,
            'driver_id' => $driver->id,
            'status' => 'pending',
        ]);

        // Driver sees the offer and accepts through the API.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->withToken($driverToken)
            ->getJson('/api/v1/driver/requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', $orderId)
            ->assertJsonPath('data.0.order_status', 'ready');

        $this->withToken($driverToken)
            ->postJson("/api/v1/driver/requests/{$orderId}/accept")
            ->assertOk()
            ->assertJsonPath('id', $orderId)
            ->assertJsonPath('driver_id', $driver->id)
            ->assertJsonPath('order_status', 'assigned');

        $this->assertDatabaseHas('pm_orders', [
            'id' => $orderId,
            'driver_id' => $driver->id,
            'last_status' => $this->catalogLookupId('pm_order_status', 'assigned'),
        ]);
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $orderId,
            'driver_id' => $driver->id,
            'status' => 'accepted',
        ]);

        // Driver shares live location and completes the first delivery transitions via the API.
        $this->withToken($driverToken)
            ->patchJson('/api/v1/driver/location', ['lat' => 32.5, 'lng' => 35.25])
            ->assertOk()
            ->assertJsonPath('driver_id', $driver->id)
            ->assertJsonPath('location.lat', 32.5)
            ->assertJsonPath('location.lng', 35.25);

        foreach (['picked_up', 'on_the_way'] as $code) {
            $this->withToken($driverToken)
                ->patchJson("/api/v1/orders/{$orderId}/status", ['status' => $code])
                ->assertOk()
                ->assertJsonPath('order_status', $code)
                ->assertJsonPath('last_status', $this->catalogLookupId('pm_order_status', $code));
        }

        // Buyer tracks the active delivery while the order is on the way.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->withToken($buyerToken)
            ->getJson("/api/v1/orders/{$orderId}/tracking")
            ->assertOk()
            ->assertJsonPath('order_id', $orderId)
            ->assertJsonPath('order_status', 'on_the_way')
            ->assertJsonPath('driver_id', $driver->id)
            ->assertJsonPath('driver_location.lat', 32.5)
            ->assertJsonPath('driver_location.lng', 35.25);

        // Driver completes the final delivery transition via the API.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->withToken($driverToken)
            ->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'delivered'])
            ->assertOk()
            ->assertJsonPath('order_status', 'delivered')
            ->assertJsonPath('last_status', $this->catalogLookupId('pm_order_status', 'delivered'));

        // Buyer tracks the delivered order after coordinates are hidden.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->withToken($buyerToken)
            ->getJson("/api/v1/orders/{$orderId}/tracking")
            ->assertOk()
            ->assertJsonPath('order_id', $orderId)
            ->assertJsonPath('order_status', 'delivered')
            ->assertJsonPath('driver_id', $driver->id)
            ->assertJsonPath('driver_location', null);

        // Buyer submits feedback for the delivered order.
        $this->withToken($buyerToken)
            ->postJson("/api/v1/orders/{$orderId}/ratings", [
                'product_id' => $product->id,
                'rating' => 5,
                'feedback' => 'Great journey pizza',
            ])
            ->assertCreated()
            ->assertJsonPath('order_id', $orderId)
            ->assertJsonPath('product_id', $product->id)
            ->assertJsonPath('rating', 5)
            ->assertJsonPath('feedback', 'Great journey pizza');

        // Persisted stock decrement, final order state, and full state history.
        $deliveredId = $this->catalogLookupId('pm_order_status', 'delivered');

        $this->assertDatabaseHas('pm_product_variations', ['id' => $variation->id, 'quantity' => 3]);
        $this->assertDatabaseHas('pm_orders', [
            'id' => $orderId,
            'buyer_id' => $buyer->id,
            'seller_id' => $vendor->id,
            'driver_id' => $driver->id,
            'last_status' => $deliveredId,
            'checkout_status' => 'paid',
        ]);
        $this->assertDatabaseCount('pm_order_state', 8);
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $deliveredId,
            'driver_id' => $driver->id,
            'created_by' => $driverUser->id,
        ]);
        $this->assertDatabaseCount('pm_driver_order_state', 4);
        $this->assertDatabaseHas('pm_driver_order_state', [
            'order_id' => $orderId,
            'driver_id' => $driver->id,
            'status_id' => $deliveredId,
        ]);
        $this->assertDatabaseHas('um_ratings', [
            'user_id' => $buyer->id,
            'order_id' => $orderId,
            'product_id' => $product->id,
            'rating' => '5',
            'feedback' => 'Great journey pizza',
        ]);

        // Expected persisted notifications: buyer gets payment/status/assignment events, driver gets the offer.
        $buyerEvents = $buyer->notifications()->get()->map(fn ($n): string => (string) $n->data['event'])->all();
        $this->assertCount(8, $buyerEvents);
        $this->assertSame(1, $this->countEvent($buyerEvents, 'payment'));
        $this->assertSame(1, $this->countEvent($buyerEvents, 'assignment'));
        $this->assertSame(6, $this->countEvent($buyerEvents, 'status'));

        $buyerStatusCodes = $buyer->notifications()->get()
            ->filter(fn ($n): bool => $n->data['event'] === 'status')
            ->map(fn ($n): string => (string) $n->data['status'])
            ->sort()
            ->values()
            ->all();
        $this->assertSame(
            ['confirmed', 'delivered', 'on_the_way', 'picked_up', 'preparing', 'ready'],
            $buyerStatusCodes,
        );

        $driverNotifications = $driverUser->notifications()->get();
        $this->assertCount(1, $driverNotifications);
        $this->assertSame('new_offer', $driverNotifications[0]->data['event']);
        $this->assertSame('ready', $driverNotifications[0]->data['status']);
        $this->assertSame($orderId, $driverNotifications[0]->data['order_id']);
        $this->assertDatabaseCount('notifications', 9);
    }

    /**
     * @param  array<int, string>  $events
     */
    private function countEvent(array $events, string $event): int
    {
        return count(array_filter($events, fn (string $item): bool => $item === $event));
    }

    private function createDriverFor(User $user): Driver
    {
        return Driver::create([
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'is_online' => true, 'last_seen_at' => now(), 'location_updated_at' => now(),
            'driving_license_no' => 'LIC-JOURNEY-'.$user->id,
            'driving_license_ended' => '2030-01-01',
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ]);
    }

    private function createCoupon(Vendor $vendor): int
    {
        $now = now();

        return (int) DB::table('vn_coupons')->insertGetId([
            'code' => 'SAVE10',
            'name' => 'Journey Coupon',
            'description' => 'Journey coupon description',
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
