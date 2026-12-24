<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_order_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/orders')->assertUnauthorized();
        $this->getJson('/api/v1/orders/1')->assertUnauthorized();
        $this->patchJson('/api/v1/orders/1/status', ['status' => 'confirmed'])->assertUnauthorized();
    }

    public function test_orders_are_scoped_by_role_and_ownership(): void
    {
        $buyerOne = $this->roleUser('User');
        $buyerTwo = $this->roleUser('User');
        $vendorOwnerOne = $this->roleUser('Vendor');
        $vendorOwnerTwo = $this->roleUser('Vendor');
        $admin = $this->roleUser('Admin');
        $driverUser = $this->roleUser('Driver');
        $otherDriverUser = $this->roleUser('Driver');

        $vendorOne = $this->createVendor($vendorOwnerOne);
        $vendorTwo = $this->createVendor($vendorOwnerTwo);
        $driver = $this->createDriverFor($driverUser);
        $otherDriver = $this->createDriverFor($otherDriverUser);

        $orderOne = $this->createOrder($buyerOne, $vendorOne, $driver, 'paid');
        $orderTwo = $this->createOrder($buyerTwo, $vendorTwo, $otherDriver, 'assigned');

        $this->asUser($buyerOne)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $orderOne->id)
            ->assertJsonPath('0.order_status', 'paid');

        $this->asUser($buyerOne)
            ->getJson("/api/v1/orders/{$orderTwo->id}")
            ->assertNotFound();

        $this->asUser($vendorOwnerOne)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $orderOne->id);

        $this->asUser($vendorOwnerOne)
            ->getJson("/api/v1/orders/{$orderTwo->id}")
            ->assertNotFound();

        $this->asUser($admin)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(2);

        $this->asUser($admin)
            ->getJson("/api/v1/orders/{$orderTwo->id}")
            ->assertOk()
            ->assertJsonPath('id', $orderTwo->id);

        $this->asUser($driverUser)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $orderOne->id);

        $this->asUser($driverUser)
            ->getJson("/api/v1/orders/{$orderTwo->id}")
            ->assertNotFound();
    }

    public function test_vendor_and_admin_can_advance_own_order_status_without_driver_log(): void
    {
        $buyer = $this->roleUser('User');
        $vendorOwner = $this->roleUser('Vendor');
        $otherVendorOwner = $this->roleUser('Vendor');
        $admin = $this->roleUser('Admin');
        $driver = $this->createDriverFor($this->roleUser('Driver'));
        $vendor = $this->createVendor($vendorOwner);
        $order = $this->createOrder($buyer, $vendor, $driver, 'paid');

        $token = $vendorOwner->createToken('test')->plainTextToken;

        foreach (['confirmed', 'preparing', 'ready'] as $code) {
            $this->asToken($token)
                ->patchJson("/api/v1/orders/{$order->id}/status", ['status' => $code])
                ->assertOk()
                ->assertJsonPath('order_status', $code)
                ->assertJsonPath('last_status', $this->catalogLookupId('pm_order_status', $code));
        }

        $this->assertDatabaseHas('pm_orders', [
            'id' => $order->id,
            'last_status' => $this->catalogLookupId('pm_order_status', 'ready'),
        ]);
        $this->assertDatabaseCount('pm_order_state', 3);
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'driver_id' => $driver->id,
            'status_id' => $this->catalogLookupId('pm_order_status', 'ready'),
            'created_by' => $vendorOwner->id,
        ]);
        $this->assertDatabaseCount('pm_driver_order_state', 0);

        // Admin may drive the same vendor flow on any order.
        $adminOrder = $this->createOrder($buyer, $vendor, $driver, 'paid');
        $this->asUser($admin)
            ->patchJson("/api/v1/orders/{$adminOrder->id}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('order_status', 'confirmed');
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $adminOrder->id,
            'status_id' => $this->catalogLookupId('pm_order_status', 'confirmed'),
            'created_by' => $admin->id,
        ]);

        // Skipping steps and foreign vendors are rejected without writing history.
        $before = $this->catalogLookupId('pm_order_status', 'paid');
        $rejectedOrder = $this->createOrder($buyer, $vendor, $driver, 'paid');

        $this->asToken($token)
            ->patchJson("/api/v1/orders/{$rejectedOrder->id}/status", ['status' => 'ready'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->asUser($otherVendorOwner)
            ->patchJson("/api/v1/orders/{$rejectedOrder->id}/status", ['status' => 'confirmed'])
            ->assertForbidden();

        $this->asUser($buyer)
            ->patchJson("/api/v1/orders/{$rejectedOrder->id}/status", ['status' => 'confirmed'])
            ->assertForbidden();

        $this->asToken($token)
            ->patchJson("/api/v1/orders/{$rejectedOrder->id}/status", ['status' => 'unknown'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('pm_orders', ['id' => $rejectedOrder->id, 'last_status' => $before]);
        $this->assertDatabaseMissing('pm_order_state', ['order_id' => $rejectedOrder->id]);
    }

    public function test_assigned_driver_can_advance_status_and_logs_driver_state(): void
    {
        $buyer = $this->roleUser('User');
        $vendor = $this->createVendor($this->roleUser('Vendor'));
        $driverUser = $this->roleUser('Driver');
        $driver = $this->createDriverFor($driverUser);
        $otherDriver = $this->createDriverFor($this->roleUser('Driver'));
        $order = $this->createOrder($buyer, $vendor, $driver, 'assigned');

        $token = $driverUser->createToken('test')->plainTextToken;

        foreach (['picked_up', 'on_the_way', 'delivered'] as $code) {
            $this->asToken($token)
                ->patchJson("/api/v1/orders/{$order->id}/status", ['code' => $code])
                ->assertOk()
                ->assertJsonPath('order_status', $code);

            $this->assertDatabaseHas('pm_driver_order_state', [
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'status_id' => $this->catalogLookupId('pm_order_status', $code),
            ]);
        }

        $this->assertDatabaseHas('pm_orders', [
            'id' => $order->id,
            'last_status' => $this->catalogLookupId('pm_order_status', 'delivered'),
        ]);
        $this->assertDatabaseCount('pm_order_state', 3);
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status_id' => $this->catalogLookupId('pm_order_status', 'delivered'),
            'created_by' => $driverUser->id,
        ]);
        $this->assertDatabaseCount('pm_driver_order_state', 3);

        // Non-assigned drivers, skips, and vendor codes are rejected.
        $pendingOrder = $this->createOrder($buyer, $vendor, $driver, 'assigned');

        $this->asUser($otherDriver->user)
            ->patchJson("/api/v1/orders/{$pendingOrder->id}/status", ['status' => 'picked_up'])
            ->assertForbidden();

        $this->asToken($token)
            ->patchJson("/api/v1/orders/{$pendingOrder->id}/status", ['status' => 'on_the_way'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->asToken($token)
            ->patchJson("/api/v1/orders/{$pendingOrder->id}/status", ['status' => 'confirmed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $vendorOwner = $vendor->user;
        $this->asUser($vendorOwner)
            ->patchJson("/api/v1/orders/{$pendingOrder->id}/status", ['status' => 'picked_up'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('pm_orders', [
            'id' => $pendingOrder->id,
            'last_status' => $this->catalogLookupId('pm_order_status', 'assigned'),
        ]);
        $this->assertDatabaseMissing('pm_order_state', ['order_id' => $pendingOrder->id]);
        $this->assertDatabaseMissing('pm_driver_order_state', ['order_id' => $pendingOrder->id]);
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

    private function roleUser(string $role): User
    {
        $user = $this->createBuyer();
        $user->assignRole($role);

        return $user;
    }

    private function createDriverFor(User $user): Driver
    {
        return Driver::create([
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'is_online' => true, 'last_seen_at' => now(), 'location_updated_at' => now(),
            'driving_license_no' => 'LIC-STATUS-'.$user->id,
            'driving_license_ended' => '2030-01-01',
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ]);
    }

    private function createOrder(User $buyer, Vendor $vendor, ?Driver $driver, string $statusCode): Order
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
            'driver_id' => $driver?->id,
            'address_book_id' => $address->id,
            'location' => ['lat' => 31.91, 'lng' => 35.21],
            'total' => 10.00,
            'delivery_fee' => 0.00,
            'after_discount' => 10.00,
            'last_status' => $this->catalogLookupId('pm_order_status', $statusCode),
            'checkout_status' => 'pending',
            'idempotency_key' => 'status-'.uniqid(),
            'order_driver_reach_time' => null,
        ]);
    }
}
