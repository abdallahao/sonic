<?php

namespace Tests\Feature;

use App\Contracts\PushSender;
use App\Jobs\SendPush;
use App\Models\Address;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\OrderStatusNotification;
use App\Services\DriverAssignmentService;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_notification_routes_require_auth_scope_to_owner_and_reject_foreign_reads(): void
    {
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
        $this->patchJson('/api/v1/notifications/'.fake()->uuid().'/read')->assertUnauthorized();

        $buyer = $this->createBuyer();
        $other = $this->createBuyer();

        OrderStatusNotification::sendOnce($buyer->id, 'status', 42, 'paid', 'Paid.', 'ownership:42');
        OrderStatusNotification::sendOnce($buyer->id, 'status', 42, 'paid', 'Paid.', 'ownership:42');
        $this->assertDatabaseCount('notifications', 1);

        $this->asUser($buyer)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.data.event', 'status')
            ->assertJsonPath('data.0.read_at', null);

        $this->asUser($other)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $notificationId = $buyer->notifications()->firstOrFail()->id;

        // Another user cannot mark or observe this notification as read.
        $this->asUser($other)
            ->patchJson("/api/v1/notifications/{$notificationId}/read")
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'read_at' => null,
        ]);

        $read = $this->asUser($buyer)
            ->patchJson("/api/v1/notifications/{$notificationId}/read")
            ->assertOk()
            ->assertJsonPath('id', $notificationId);

        $this->assertNotNull($read->json('read_at'));
        $this->assertDatabaseMissing('notifications', [
            'id' => $notificationId,
            'read_at' => null,
        ]);

        // Marking an already-read notification is idempotent.
        $this->asUser($buyer)
            ->patchJson("/api/v1/notifications/{$notificationId}/read")
            ->assertOk();
    }

    public function test_paid_payment_notifies_buyer_once_and_confirmation_replay_does_not_duplicate(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product, ['price' => 10.00, 'quantity' => 5]);
        $order = $this->createOrder($buyer, $vendor, 'pending_payment');

        DB::table('pm_order_details')->insert([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variation_id' => $variation->id,
            'quantity' => 1,
            'price' => 10.00,
            'total' => 10.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payments = app(PaymentService::class);
        $payment = $payments->start($buyer, $order->id);
        $payments->confirm($buyer, $order->id, $payment['transaction_reference'], '10.00');
        $payments->confirm($buyer, $order->id, $payment['transaction_reference'], '10.00');

        $notifications = $buyer->notifications()->get();

        $this->assertCount(1, $notifications);
        $this->assertSame(OrderStatusNotification::class, $notifications[0]->type);
        $this->assertSame('payment', $notifications[0]->data['event']);
        $this->assertSame('paid', $notifications[0]->data['status']);
        $this->assertSame($order->id, $notifications[0]->data['order_id']);
    }

    public function test_buyer_gets_status_and_assignment_notifications_and_driver_gets_one_offer_only(): void
    {
        $buyer = $this->createBuyer();
        $vendorOwner = $this->createBuyer();
        $vendorOwner->assignRole('Vendor');
        $vendor = $this->createVendor($vendorOwner);
        $driverUser = $this->createBuyer();
        $driverUser->assignRole('Driver');
        $driver = $this->createDriverFor($driverUser);
        $order = $this->createOrder($buyer, $vendor, 'paid');
        $vendorToken = $vendorOwner->createToken('test')->plainTextToken;

        foreach (['confirmed', 'preparing', 'ready'] as $code) {
            $this->asToken($vendorToken)
                ->patchJson("/api/v1/orders/{$order->id}/status", ['status' => $code])
                ->assertOk();
        }

        // Repeating the same transition is rejected and must not add a notification.
        $this->asToken($vendorToken)
            ->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'ready'])
            ->assertUnprocessable();

        $buyerEvents = $buyer->notifications()->get()->map(fn ($n): string => $n->data['event'])->all();
        $this->assertSame(['status', 'status', 'status'], $buyerEvents);

        // The ready transition queues one offer notification for the eligible driver.
        $this->assertSame(1, $driverUser->notifications()->count());
        $offer = $driverUser->notifications()->firstOrFail();
        $this->assertSame('new_offer', $offer->data['event']);
        $this->assertSame($order->id, $offer->data['order_id']);

        // Replaying dispatch is a no-op: no extra buffering rows or notifications.
        $this->assertSame(0, app(DriverAssignmentService::class)->queueForReadyOrder($order->fresh()));
        $this->assertSame(1, $driverUser->notifications()->count());

        $driverToken = $driverUser->createToken('test')->plainTextToken;
        $this->asToken($driverToken)
            ->postJson("/api/v1/driver/requests/{$order->id}/accept")
            ->assertOk();

        $buyerEvents = $buyer->notifications()->get()->map(fn ($n): string => $n->data['event'])->all();
        $this->assertCount(4, $buyerEvents);
        $this->assertContains('assignment', $buyerEvents);

        // Replaying accept is rejected and must not duplicate the assignment notification.
        $this->asToken($driverToken)
            ->postJson("/api/v1/driver/requests/{$order->id}/accept")
            ->assertUnprocessable();

        $this->assertSame(4, $buyer->notifications()->count());
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    private function asToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function createDriverFor(User $user): Driver
    {
        return Driver::create([
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'is_online' => true, 'last_seen_at' => now(), 'location_updated_at' => now(),
            'driving_license_no' => 'LIC-NOTIFY-'.$user->id,
            'driving_license_ended' => '2030-01-01',
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ]);
    }

    private function createOrder(User $buyer, Vendor $vendor, string $statusCode): Order
    {
        $address = new Address([
            'name' => 'Home',
            'details' => 'Main street 1',
            'mobile_no' => '0590000000',
            'location' => ['lat' => 31.91, 'lng' => 35.21],
        ]);
        $address->user_id = $buyer->id;
        $address->save();

        return Order::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $vendor->id,
            'driver_id' => null,
            'address_book_id' => $address->id,
            'location' => ['lat' => 31.91, 'lng' => 35.21],
            'total' => 10.00,
            'delivery_fee' => 0.00,
            'after_discount' => 10.00,
            'last_status' => $this->catalogLookupId('pm_order_status', $statusCode),
            'checkout_status' => 'pending',
            'idempotency_key' => 'notify-'.uniqid(),
            'order_driver_reach_time' => null,
        ]);
    }

    public function test_only_committed_notifications_enqueue_push_once(): void
    {
        Queue::fake();
        $this->app->instance(PushSender::class, $this->createStub(PushSender::class));
        $user = $this->createBuyer();
        $send = fn () => OrderStatusNotification::sendOnce($user->id, 'status', 123, 'paid', 'Paid', 'paid:123');
        DB::beginTransaction();
        $send();
        Queue::assertNothingPushed();
        DB::rollBack();
        Queue::assertNothingPushed();
        DB::transaction($send);
        $send();
        Queue::assertPushed(SendPush::class, 1);
    }
}
