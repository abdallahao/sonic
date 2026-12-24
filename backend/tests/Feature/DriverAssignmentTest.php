<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use App\Services\DriverAssignmentService;
use App\Services\OrderStatusService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class DriverAssignmentTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    public function test_dispatch_retries_empty_wave_then_expires_offers_and_selects_next_nearest(): void
    {
        config(['sonic.dispatch.wave_size' => 1]);
        $order = $this->createOrder($this->createBuyer(), $this->createVendor(), 'ready');
        $this->artisan('orders:dispatch-ready')->assertSuccessful();
        $this->assertDatabaseCount('dr_driver_orders_buffering', 0);
        $far = $this->createDriver();
        $near = $this->createDriver(['location' => ['lat' => 31.95, 'lng' => 35.91]]);
        $this->createDriver(['is_online' => false]);
        $this->travel(46)->seconds();
        $this->artisan('orders:dispatch-ready')->assertSuccessful();
        $this->assertDatabaseHas('dr_driver_orders_buffering', ['driver_id' => $near->id, 'status' => 'pending']);
        $this->travel(46)->seconds();
        $this->artisan('orders:dispatch-ready')->assertSuccessful();
        $this->assertDatabaseHas('dr_driver_orders_buffering', ['driver_id' => $near->id, 'status' => 'expired']);
        $this->assertDatabaseHas('dr_driver_orders_buffering', ['driver_id' => $far->id, 'status' => 'pending']);
        $this->assertDatabaseCount('dr_driver_orders_buffering', 2);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_ready_order_queues_eligible_drivers_once_and_skips_rejected_or_ineligible_drivers(): void
    {
        $buyer = $this->createBuyer();
        $vendorOwner = $this->createBuyer();
        $vendorOwner->assignRole('Vendor');
        $vendor = $this->createVendor($vendorOwner);
        $order = $this->createOrder($buyer, $vendor, 'preparing');

        $eligible = $this->createDriver();
        $terminalDriver = $this->createDriver();
        $inactive = $this->createDriver([
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'inactive'),
        ]);
        $expired = $this->createDriver(['driving_license_ended' => now()->subDay()->toDateString()]);
        $busy = $this->createDriver();
        $rejected = $this->createDriver();

        // Linked user must be active, verified, non-deleted, and hold the web Driver role.
        $suspendedUser = $this->createDriverUser();
        $suspendedUser->forceFill([
            'status_id' => $this->catalogLookupId('um_users_status', 'suspended'),
        ])->save();
        $suspended = $this->createDriver([], $suspendedUser);

        $unverifiedUser = $this->createBuyer(['mobile_verified_at' => null]);
        $unverifiedUser->assignRole('Driver');
        $unverified = $this->createDriver([], $unverifiedUser);

        $noRole = $this->createDriver([], $this->createBuyer());

        $deletedUser = $this->createDriverUser();
        $deletedUser->delete();
        $deleted = $this->createDriver([], $deletedUser);

        $this->createOrder($buyer, $vendor, 'assigned', $busy);
        $this->createOrder($buyer, $vendor, 'delivered', $terminalDriver);

        DB::table('dr_driver_orders_buffering')->insert([
            'order_id' => $order->id,
            'driver_id' => $rejected->id,
            'status' => 'rejected',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(OrderStatusService::class)->transition($order, $vendorOwner, 'ready');

        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $eligible->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $terminalDriver->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $rejected->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseMissing('dr_driver_orders_buffering', ['driver_id' => $inactive->id]);
        $this->assertDatabaseMissing('dr_driver_orders_buffering', ['driver_id' => $expired->id]);
        $this->assertDatabaseMissing('dr_driver_orders_buffering', ['driver_id' => $busy->id]);
        $this->assertDatabaseMissing('dr_driver_orders_buffering', ['driver_id' => $suspended->id]);
        $this->assertDatabaseMissing('dr_driver_orders_buffering', ['driver_id' => $unverified->id]);
        $this->assertDatabaseMissing('dr_driver_orders_buffering', ['driver_id' => $noRole->id]);
        $this->assertDatabaseMissing('dr_driver_orders_buffering', ['driver_id' => $deleted->id]);
        $this->assertDatabaseCount('dr_driver_orders_buffering', 3);

        // Re-running dispatch never duplicates pending rows or requeues the rejected driver.
        $this->assertSame(0, app(DriverAssignmentService::class)->queueForReadyOrder($order->fresh()));
        $this->assertDatabaseCount('dr_driver_orders_buffering', 3);
        $this->assertDatabaseHas('dr_driver_orders_buffering', [
            'order_id' => $order->id,
            'driver_id' => $rejected->id,
            'status' => 'rejected',
        ]);
    }

    public function test_accept_rejects_suspended_unverified_and_roleless_driver_users(): void
    {
        $buyer = $this->createBuyer();
        $vendorOwner = $this->createBuyer();
        $vendorOwner->assignRole('Vendor');
        $vendor = $this->createVendor($vendorOwner);
        $order = $this->createOrder($buyer, $vendor, 'ready');

        $suspendedUser = $this->createDriverUser();
        $suspendedUser->forceFill([
            'status_id' => $this->catalogLookupId('um_users_status', 'suspended'),
        ])->save();
        $suspendedDriver = $this->createDriver([], $suspendedUser);

        $unverifiedUser = $this->createBuyer(['mobile_verified_at' => null]);
        $unverifiedUser->assignRole('Driver');
        $unverifiedDriver = $this->createDriver([], $unverifiedUser);

        $noRoleUser = $this->createBuyer();
        $noRoleDriver = $this->createDriver([], $noRoleUser);

        foreach ([
            [$suspendedUser, $suspendedDriver],
            [$unverifiedUser, $unverifiedDriver],
            [$noRoleUser, $noRoleDriver],
        ] as [$user, $driver]) {
            DB::table('dr_driver_orders_buffering')->insert([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            try {
                app(DriverAssignmentService::class)->accept($user, $order->id);
                $this->fail('Ineligible driver user accepted an offer.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        $this->assertDatabaseHas('pm_orders', [
            'id' => $order->id,
            'driver_id' => null,
            'last_status' => $this->catalogLookupId('pm_order_status', 'ready'),
        ]);
        $this->assertDatabaseCount('pm_order_state', 0);
        $this->assertDatabaseCount('dr_driver_orders_buffering', 3);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createDriver(array $overrides = [], ?User $user = null): Driver
    {
        $user ??= $this->createDriverUser();

        return Driver::create(array_merge([
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'is_online' => true, 'last_seen_at' => now(), 'location_updated_at' => now(),
            'driving_license_no' => 'LIC-ASSIGN-'.$user->id,
            'driving_license_ended' => now()->addYear()->toDateString(),
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ], $overrides));
    }

    private function createDriverUser(): User
    {
        $user = $this->createBuyer();
        $user->assignRole('Driver');

        return $user;
    }

    private function createOrder(User $buyer, Vendor $vendor, string $statusCode, ?Driver $driver = null): Order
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
            'idempotency_key' => 'assign-'.uniqid(),
            'order_driver_reach_time' => null,
        ]);
    }
}
