<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class DriverOrdersTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_driver_request_routes_require_authenticated_driver_and_list_only_pending_ready_offers(): void
    {
        $this->getJson('/api/v1/driver/requests')->assertUnauthorized();
        $this->postJson('/api/v1/driver/requests/1/accept')->assertUnauthorized();
        $this->postJson('/api/v1/driver/requests/1/reject')->assertUnauthorized();

        $buyer = $this->createBuyer();
        $vendor = $this->createVendor($this->roleUser('Vendor'));
        $driverUser = $this->roleUser('Driver');
        $otherUser = $this->roleUser('Driver');
        $driver = $this->createDriverFor($driverUser);
        $otherDriver = $this->createDriverFor($otherUser);

        $readyOrder = $this->createOrder($buyer, $vendor, 'ready');
        $preparingOrder = $this->createOrder($buyer, $vendor, 'preparing');
        $otherOrder = $this->createOrder($buyer, $vendor, 'ready');
        $closedOrder = $this->createOrder($buyer, $vendor, 'ready');

        $this->offer($readyOrder, $driver, 'pending');
        $this->offer($readyOrder, $otherDriver, 'pending');
        $this->offer($preparingOrder, $driver, 'pending');
        $this->offer($otherOrder, $otherDriver, 'pending');
        $this->offer($closedOrder, $driver, 'closed');

        $this->asUser($buyer)
            ->getJson('/api/v1/driver/requests')
            ->assertForbidden();

        $this->asUser($driverUser)
            ->getJson('/api/v1/driver/requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', $readyOrder->id)
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.order_status', 'ready');

        $inactiveUser = $this->roleUser('Driver');
        $this->createDriverFor($inactiveUser, [
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'inactive'),
        ]);

        $this->asUser($inactiveUser)
            ->getJson('/api/v1/driver/requests')
            ->assertForbidden();
    }

    public function test_competing_accepts_assign_once_close_other_offers_and_log_assigned_history(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor($this->roleUser('Vendor'));
        $firstUser = $this->roleUser('Driver');
        $secondUser = $this->roleUser('Driver');
        $first = $this->createDriverFor($firstUser);
        $second = $this->createDriverFor($secondUser);
        $order = $this->createOrder($buyer, $vendor, 'ready');

        $this->offer($order, $first, 'pending');
        $this->offer($order, $second, 'pending');

        $this->asUser($firstUser)
            ->postJson("/api/v1/driver/requests/{$order->id}/accept")
            ->assertOk()
            ->assertJsonPath('id', $order->id)
            ->assertJsonPath('driver_id', $first->id)
            ->assertJsonPath('order_status', 'assigned');

        $assignedId = $this->catalogLookupId('pm_order_status', 'assigned');
        $this->assertDatabaseHas('pm_orders', [
            'id' => $order->id,
            'driver_id' => $first->id,
            'last_status' => $assignedId,
        ]);
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $first->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $second->id,
            'status' => 'closed',
        ]);
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $order->id,
            'driver_id' => $first->id,
            'vendor_id' => $vendor->id,
            'status_id' => $assignedId,
            'created_by' => $firstUser->id,
        ]);
        $this->assertDatabaseHas('pm_driver_order_state', [
            'order_id' => $order->id,
            'driver_id' => $first->id,
            'status_id' => $assignedId,
        ]);

        // Competing driver loses: no second assignment or history row.
        $this->asUser($secondUser)
            ->postJson("/api/v1/driver/requests/{$order->id}/accept")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseHas('pm_orders', [
            'id' => $order->id,
            'driver_id' => $first->id,
        ]);
        $this->assertDatabaseCount('pm_order_state', 1);
        $this->assertDatabaseCount('pm_driver_order_state', 1);

        // A driver with an active order cannot accept another pending offer.
        $secondOrder = $this->createOrder($buyer, $vendor, 'ready');
        $this->offer($secondOrder, $first, 'pending');

        $this->asUser($firstUser)
            ->postJson("/api/v1/driver/requests/{$secondOrder->id}/accept")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseHas('pm_orders', [
            'id' => $secondOrder->id,
            'driver_id' => null,
            'last_status' => $this->catalogLookupId('pm_order_status', 'ready'),
        ]);
        $this->assertDatabaseMissing('pm_order_state', ['order_id' => $secondOrder->id]);
    }

    public function test_driver_can_only_reject_own_pending_offer_and_cannot_accept_it_after(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor($this->roleUser('Vendor'));
        $driverUser = $this->roleUser('Driver');
        $otherUser = $this->roleUser('Driver');
        $driver = $this->createDriverFor($driverUser);
        $otherDriver = $this->createDriverFor($otherUser);
        $order = $this->createOrder($buyer, $vendor, 'ready');

        $this->offer($order, $driver, 'pending');
        $this->offer($order, $otherDriver, 'pending');

        // Another driver has a pending offer, but this driver cannot reject it.
        $outsiderUser = $this->roleUser('Driver');
        $this->createDriverFor($outsiderUser);

        $this->asUser($outsiderUser)
            ->postJson("/api/v1/driver/requests/{$order->id}/reject")
            ->assertNotFound();

        $this->asUser($driverUser)
            ->postJson("/api/v1/driver/requests/{$order->id}/reject")
            ->assertOk()
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('status', 'rejected');

        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $otherDriver->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('pm_orders', [
            'id' => $order->id,
            'driver_id' => null,
            'last_status' => $this->catalogLookupId('pm_order_status', 'ready'),
        ]);
        $this->assertDatabaseMissing('pm_order_state', ['order_id' => $order->id]);
        $this->assertDatabaseMissing('pm_driver_order_state', ['order_id' => $order->id]);

        $this->asUser($driverUser)
            ->postJson("/api/v1/driver/requests/{$order->id}/accept")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        // Rejecting is blocked when the order is no longer ready.
        $notReadyOrder = $this->createOrder($buyer, $vendor, 'preparing');
        $this->offer($notReadyOrder, $driver, 'pending');

        $this->asUser($driverUser)
            ->postJson("/api/v1/driver/requests/{$notReadyOrder->id}/reject")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $notReadyOrder->id,
            'driver_id' => $driver->id,
            'status' => 'pending',
        ]);
    }

    public function test_suspended_unverified_and_roleless_driver_users_cannot_list_or_accept_offers(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor($this->roleUser('Vendor'));
        $order = $this->createOrder($buyer, $vendor, 'ready');

        $suspendedUser = $this->roleUser('Driver');
        $suspendedUser->forceFill([
            'status_id' => $this->catalogLookupId('um_users_status', 'suspended'),
        ])->save();
        $suspendedDriver = $this->createDriverFor($suspendedUser);

        $unverifiedUser = $this->createBuyer(['mobile_verified_at' => null]);
        $unverifiedUser->assignRole('Driver');
        $unverifiedDriver = $this->createDriverFor($unverifiedUser);

        $noRoleUser = $this->createBuyer();
        $noRoleDriver = $this->createDriverFor($noRoleUser);

        $this->offer($order, $suspendedDriver, 'pending');
        $this->offer($order, $unverifiedDriver, 'pending');
        $this->offer($order, $noRoleDriver, 'pending');

        foreach ([$suspendedUser, $unverifiedUser, $noRoleUser] as $user) {
            $this->asUser($user)
                ->getJson('/api/v1/driver/requests')
                ->assertForbidden();

            $this->asUser($user)
                ->postJson("/api/v1/driver/requests/{$order->id}/accept")
                ->assertForbidden();
        }

        $this->assertDatabaseHas('pm_orders', [
            'id' => $order->id,
            'driver_id' => null,
            'last_status' => $this->catalogLookupId('pm_order_status', 'ready'),
        ]);
        $this->assertDatabaseCount('dr_driver_orders_buffering', 3);
        $this->assertDatabaseMissing('pm_order_state', ['order_id' => $order->id]);
    }

    private function roleUser(string $role): User
    {
        $user = $this->createBuyer();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createDriverFor(User $user, array $overrides = []): Driver
    {
        return Driver::create(array_merge([
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'is_online' => true, 'last_seen_at' => now(), 'location_updated_at' => now(),
            'driving_license_no' => 'LIC-DRIVER-'.$user->id,
            'driving_license_ended' => now()->addYear()->toDateString(),
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ], $overrides));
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
            'idempotency_key' => 'driver-'.uniqid(),
            'order_driver_reach_time' => null,
        ]);
    }

    private function offer(Order $order, Driver $driver, string $status): void
    {
        $now = now();

        DB::table('dr_driver_orders_buffering')->insert([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status' => $status,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }
}
