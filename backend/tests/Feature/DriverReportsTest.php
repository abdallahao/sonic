<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class DriverReportsTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-06-15 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_driver_order_routes_require_authentication_and_driver_role(): void
    {
        $this->getJson('/api/v1/driver/orders')->assertUnauthorized();
        $this->getJson('/api/v1/driver/orders/1')->assertUnauthorized();
        $this->getJson('/api/v1/driver/reports')->assertUnauthorized();

        $buyer = $this->createBuyer();
        $this->createDriverFor($buyer->assignRole('User'));

        $this->asUser($buyer)
            ->getJson('/api/v1/driver/orders')
            ->assertForbidden();

        $driverWithoutProfile = $this->roleUser('Driver');
        $this->asUser($driverWithoutProfile)
            ->getJson('/api/v1/driver/reports')
            ->assertForbidden();
    }

    public function test_driver_archive_lists_only_own_terminal_orders_and_detail_is_own_only(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor($this->roleUser('Vendor'));
        $driverUser = $this->roleUser('Driver');
        $otherUser = $this->roleUser('Driver');
        $driver = $this->createDriverFor($driverUser);
        $otherDriver = $this->createDriverFor($otherUser);

        $delivered = $this->createOrder($buyer, $vendor, $driver, 'delivered');
        $cancelled = $this->createOrder($buyer, $vendor, $driver, 'cancelled');
        $active = $this->createOrder($buyer, $vendor, $driver, 'on_the_way');
        $foreign = $this->createOrder($buyer, $vendor, $otherDriver, 'delivered');

        $this->deliveredState($delivered, $driver, '2026-06-15 09:00:00');

        $this->asUser($driverUser)
            ->getJson('/api/v1/driver/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $cancelled->id)
            ->assertJsonPath('data.0.order_status', 'cancelled')
            ->assertJsonPath('data.1.id', $delivered->id)
            ->assertJsonPath('data.1.order_status', 'delivered')
            ->assertJsonPath('data.1.delivered_at', '2026-06-15 09:00:00');

        $this->asUser($driverUser)
            ->getJson("/api/v1/driver/orders/{$delivered->id}")
            ->assertOk()
            ->assertJsonPath('id', $delivered->id)
            ->assertJsonPath('driver_id', $driver->id)
            ->assertJsonPath('delivered_at', '2026-06-15 09:00:00');

        // Own active order is visible in detail even though it is not archived yet.
        $this->asUser($driverUser)
            ->getJson("/api/v1/driver/orders/{$active->id}")
            ->assertOk()
            ->assertJsonPath('id', $active->id)
            ->assertJsonPath('order_status', 'on_the_way')
            ->assertJsonPath('delivered_at', null);

        $this->asUser($driverUser)
            ->getJson("/api/v1/driver/orders/{$foreign->id}")
            ->assertNotFound();

        $this->asUser($otherUser)
            ->getJson('/api/v1/driver/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $foreign->id);
    }

    public function test_reports_count_distinct_delivered_orders_for_day_month_and_year_timestamps(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor($this->roleUser('Vendor'));
        $driverUser = $this->roleUser('Driver');
        $otherUser = $this->roleUser('Driver');
        $driver = $this->createDriverFor($driverUser);
        $otherDriver = $this->createDriverFor($otherUser);

        $today = $this->createOrder($buyer, $vendor, $driver, 'delivered');
        $this->deliveredState($today, $driver, '2026-06-15 09:00:00');
        // Duplicate delivered state rows for the same order must count once.
        $this->deliveredState($today, $driver, '2026-06-15 09:05:00');

        $thisMonth = $this->createOrder($buyer, $vendor, $driver, 'delivered');
        $this->deliveredState($thisMonth, $driver, '2026-06-02 10:00:00');

        $thisYear = $this->createOrder($buyer, $vendor, $driver, 'delivered');
        $this->deliveredState($thisYear, $driver, '2026-02-10 10:00:00');

        $lastYear = $this->createOrder($buyer, $vendor, $driver, 'delivered');
        $this->deliveredState($lastYear, $driver, '2025-12-31 23:59:59');

        $foreign = $this->createOrder($buyer, $vendor, $otherDriver, 'delivered');
        $this->deliveredState($foreign, $otherDriver, '2026-06-15 08:00:00');

        // Non-delivered state timestamps do not count.
        $pickedUp = $this->createOrder($buyer, $vendor, $driver, 'delivered');
        $this->stateRow($pickedUp, $driver, 'picked_up', '2026-06-15 08:30:00');

        $this->asUser($driverUser)
            ->getJson('/api/v1/driver/reports')
            ->assertOk()
            ->assertExactJson([
                'day' => 1,
                'month' => 2,
                'year' => 3,
            ]);

        $this->asUser($otherUser)
            ->getJson('/api/v1/driver/reports')
            ->assertOk()
            ->assertExactJson([
                'day' => 1,
                'month' => 1,
                'year' => 1,
            ]);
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
            'driving_license_no' => 'LIC-DRIVER-'.$user->id,
            'driving_license_ended' => now()->addYear()->toDateString(),
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ], $overrides));
    }

    private function createOrder(User $buyer, Vendor $vendor, Driver $driver, string $statusCode): Order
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
            'driver_id' => $driver->id,
            'address_book_id' => $address->id,
            'location' => ['lat' => 31.91, 'lng' => 35.21],
            'total' => 10.00,
            'delivery_fee' => 0.00,
            'after_discount' => 10.00,
            'last_status' => $this->catalogLookupId('pm_order_status', $statusCode),
            'checkout_status' => 'pending',
            'idempotency_key' => 'driver-report-'.uniqid(),
            'order_driver_reach_time' => null,
        ]);
    }

    private function deliveredState(Order $order, Driver $driver, string $time): void
    {
        $this->stateRow($order, $driver, 'delivered', $time);
    }

    private function stateRow(Order $order, Driver $driver, string $statusCode, string $time): void
    {
        $now = now()->toDateTimeString();

        DB::table('pm_driver_order_state')->insert([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'status_id' => $this->catalogLookupId('pm_order_status', $statusCode),
            'time' => $time,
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
