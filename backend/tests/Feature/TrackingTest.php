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

class TrackingTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_driver_updates_only_own_location_and_rejects_invalid_or_unauthorized_requests(): void
    {
        $this->patchJson('/api/v1/driver/location', ['lat' => 31.9, 'lng' => 35.2])
            ->assertUnauthorized();

        $driverUser = $this->roleUser('Driver');
        $otherDriverUser = $this->roleUser('Driver');
        $driver = $this->createDriverFor($driverUser, ['location' => ['lat' => 1.0, 'lng' => 2.0]]);
        $otherDriver = $this->createDriverFor($otherDriverUser, ['location' => ['lat' => 3.0, 'lng' => 4.0]]);

        $this->asUser($this->roleUser('User'))
            ->patchJson('/api/v1/driver/location', ['lat' => 10.0, 'lng' => 20.0])
            ->assertForbidden();

        $this->asUser($this->roleUser('Driver'))
            ->patchJson('/api/v1/driver/location', ['lat' => 10.0, 'lng' => 20.0])
            ->assertForbidden();

        $invalidPayloads = [
            [['lat' => 90.1, 'lng' => 35.0], 'lat'],
            [['lat' => 31.0, 'lng' => -180.1], 'lng'],
            [['lat' => 'north', 'lng' => 35.0], 'lat'],
            [['lat' => 31.0], 'lng'],
        ];

        foreach ($invalidPayloads as [$payload, $field]) {
            $this->asUser($driverUser)
                ->patchJson('/api/v1/driver/location', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }

        $this->assertEquals(['lat' => 1.0, 'lng' => 2.0], $driver->fresh()->location);

        $this->asUser($driverUser)
            ->patchJson('/api/v1/driver/location', [
                'lat' => 32.5,
                'lng' => 35.25,
                'driver_id' => $otherDriver->id,
            ])
            ->assertOk()
            ->assertJsonPath('driver_id', $driver->id)
            ->assertJsonPath('location.lat', 32.5)
            ->assertJsonPath('location.lng', 35.25);

        $this->assertEquals(['lat' => 32.5, 'lng' => 35.25], $driver->fresh()->location);
        $this->assertEquals(['lat' => 3.0, 'lng' => 4.0], $otherDriver->fresh()->location);
    }

    public function test_tracking_allows_only_order_participants_and_hides_coordinates_outside_active_delivery(): void
    {
        $buyer = $this->roleUser('User');
        $otherBuyer = $this->roleUser('User');
        $vendorOwner = $this->roleUser('Vendor');
        $otherVendorOwner = $this->roleUser('Vendor');
        $driverUser = $this->roleUser('Driver');
        $otherDriverUser = $this->roleUser('Driver');
        $admin = $this->roleUser('Admin');
        $vendor = $this->createVendor($vendorOwner);
        $driver = $this->createDriverFor($driverUser, ['location' => ['lat' => 32.5, 'lng' => 35.25]]);
        $this->createDriverFor($otherDriverUser, ['location' => ['lat' => 33.0, 'lng' => 36.0]]);

        $activeOrder = $this->createOrder($buyer, $vendor, $driver, 'on_the_way');
        $deliveredOrder = $this->createOrder($buyer, $vendor, $driver, 'delivered');
        $unassignedOrder = $this->createOrder($buyer, $vendor, null, 'ready');

        $this->getJson("/api/v1/orders/{$activeOrder->id}/tracking")->assertUnauthorized();

        foreach ([$buyer, $vendorOwner, $driverUser, $admin] as $allowed) {
            $this->asUser($allowed)
                ->getJson("/api/v1/orders/{$activeOrder->id}/tracking")
                ->assertOk()
                ->assertJsonPath('order_id', $activeOrder->id)
                ->assertJsonPath('order_status', 'on_the_way')
                ->assertJsonPath('driver_id', $driver->id)
                ->assertJsonPath('driver_location.lat', 32.5)
                ->assertJsonPath('driver_location.lng', 35.25);
        }

        foreach ([$otherBuyer, $otherVendorOwner, $otherDriverUser] as $denied) {
            $this->asUser($denied)
                ->getJson("/api/v1/orders/{$activeOrder->id}/tracking")
                ->assertNotFound();
        }

        foreach ([$deliveredOrder, $unassignedOrder] as $inactiveOrder) {
            $this->asUser($buyer)
                ->getJson("/api/v1/orders/{$inactiveOrder->id}/tracking")
                ->assertOk()
                ->assertJsonPath('driver_location', null)
                ->assertJsonMissingPath('driver_location.lat');
        }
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
            'driving_license_no' => 'LIC-TRACK-'.$user->id,
            'driving_license_ended' => now()->addYear()->toDateString(),
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ], $overrides));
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
            'idempotency_key' => 'tracking-'.uniqid(),
            'order_driver_reach_time' => null,
        ]);
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }
}
