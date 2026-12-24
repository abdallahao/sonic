<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class adminHomePanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function activeUser(string $role, array $overrides = []): User
    {
        $user = $this->createBuyer($overrides);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createDriverFor(User $user, array $overrides = []): int
    {
        $now = now();

        return (int) DB::table('dr_drivers')->insertGetId(array_merge([
            'location' => json_encode(['lat' => 31.90, 'lng' => 35.20]),
            'driving_license_no' => 'LIC-HOME-'.$user->id,
            'driving_license_ended' => $now->copy()->addYear()->toDateString(),
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createAddress(User $buyer, array $overrides = []): int
    {
        $now = now();

        return (int) DB::table('um_address_books')->insertGetId(array_merge([
            'user_id' => $buyer->id,
            'name' => 'Home Address',
            'details' => 'Street 12, Building 3',
            'mobile_no' => '0591234567',
            'location' => json_encode(['lat' => 31.91, 'lng' => 35.21]),
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrder(User $buyer, Vendor $vendor, int $addressId, string $statusCode = 'paid', array $overrides = []): int
    {
        $now = now();

        return (int) DB::table('pm_orders')->insertGetId(array_merge([
            'buyer_id' => $buyer->id,
            'seller_id' => $vendor->id,
            'driver_id' => null,
            'address_book_id' => $addressId,
            'location' => json_encode(['lat' => 31.91, 'lng' => 35.21]),
            'total' => 125.50,
            'delivery_fee' => 15.00,
            'after_discount' => 110.50,
            'last_status' => $this->catalogLookupId('pm_order_status', $statusCode),
            'checkout_status' => 'completed',
            'idempotency_key' => 'home-order-'.(++$this->sequence).'-'.uniqid(),
            'order_driver_reach_time' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    public function test_dashboard_route_and_access_control(): void
    {
        $this->assertSame('/dashboard', parse_url(route('dashboard'), PHP_URL_PATH));

        $dashboardGetRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => in_array('GET', $route->methods(), true)
                && ltrim($route->uri(), '/') === 'dashboard')
            ->values();

        $this->assertCount(1, $dashboardGetRoutes);
        $this->assertSame('dashboard', $dashboardGetRoutes->first()->getName());

        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $admin = $this->activeUser('Admin', ['full_name' => 'Allowed Home Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Allowed Home Vendor']);
        $this->createVendor($owner, ['company_name' => 'Allowed Home Vendor Co']);

        $this->actingAs($admin, 'web')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-current="page"', false);
        $this->actingAs($owner, 'web')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-current="page"', false);

        $plainUser = $this->activeUser('User', ['full_name' => 'Disallowed Home User']);
        $driverUser = $this->activeUser('Driver', ['full_name' => 'Disallowed Home Driver']);

        $suspendedAdmin = $this->activeUser('Admin', ['full_name' => 'Suspended Home Admin']);
        $suspendedAdmin->forceFill([
            'status_id' => $this->catalogLookupId('um_users_status', 'suspended'),
        ])->save();

        $inactiveAdmin = $this->activeUser('Admin', ['full_name' => 'Inactive Home Admin']);
        $inactiveAdmin->forceFill([
            'status_id' => $this->catalogLookupId('um_users_status', 'inactive'),
        ])->save();

        foreach ([$plainUser, $driverUser, $suspendedAdmin, $inactiveAdmin] as $user) {
            $this->actingAs($user, 'web')->get(route('dashboard'))->assertForbidden();
        }
    }

    public function test_admin_dashboard_is_bilingual_and_shows_totals_recent_orders_and_active_drivers(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Dashboard Admin Full Name']);

        $ownerA = $this->activeUser('Vendor', ['full_name' => 'Admin View Owner A']);
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Admin View Vendor A']);
        $buyerA = $this->createBuyer(['full_name' => 'Admin View Buyer A']);
        $addressA = $this->createAddress($buyerA);
        $orderA = $this->createOrder($buyerA, $vendorA, $addressA);

        $ownerB = $this->activeUser('Vendor', ['full_name' => 'Admin View Owner B']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Admin View Vendor B']);
        $buyerB = $this->createBuyer(['full_name' => 'Admin View Buyer B']);
        $addressB = $this->createAddress($buyerB);
        $orderB = $this->createOrder($buyerB, $vendorB, $addressB, 'confirmed');

        $driverUser = $this->activeUser('Driver', ['full_name' => 'Admin View Active Driver']);
        $driverId = $this->createDriverFor($driverUser, [
            'location' => json_encode(['lat' => 31.91, 'lng' => 35.21]),
        ]);
        DB::table('pm_orders')->where('id', $orderA)->update(['driver_id' => $driverId]);

        $mapUrl = 'https://www.google.com/maps?q=31.91,35.21';

        $arResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('لوحة التحكم')
            ->assertSee('إجمالي الطلبات')
            ->assertSee('إجمالي المتاجر')
            ->assertSee('إجمالي السائقين')
            ->assertSee('أحدث الطلبات')
            ->assertSee('مواقع السائقين النشطين')
            ->assertSee('عرض على الخريطة')
            ->assertSee('Dashboard Admin Full Name')
            ->assertSee('<table', false)
            ->assertSee('<caption>', false)
            ->assertSee('scope="col"', false)
            ->assertSee('data-table="recent-orders"', false)
            ->assertSee('data-table="driver-locations"', false)
            ->assertSee('<p class="stat-value" data-stat="orders">2</p>', false)
            ->assertSee('<p class="stat-value" data-stat="vendors">2</p>', false)
            ->assertSee('<p class="stat-value" data-stat="drivers">1</p>', false)
            ->assertSee('Admin View Buyer A')
            ->assertSee('Admin View Buyer B')
            ->assertSee('Admin View Vendor A')
            ->assertSee('Admin View Vendor B')
            ->assertSee('Admin View Active Driver')
            ->assertSee(route('dash.orders.show', ['order' => $orderA]), false)
            ->assertSee(route('dash.orders.show', ['order' => $orderB]), false)
            ->assertSee($mapUrl, false)
            ->assertSee('31.91, 35.21');

        $enResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Dashboard')
            ->assertSee('Total orders')
            ->assertSee('Total vendors')
            ->assertSee('Total drivers')
            ->assertSee('Recent orders')
            ->assertSee('Active driver locations')
            ->assertSee('View on map')
            ->assertSee('Dashboard Admin Full Name')
            ->assertSee($mapUrl, false)
            ->assertSee('31.91, 35.21');

        $this->assertNotNull($arResponse);
        $this->assertNotNull($enResponse);
    }

    public function test_vendor_dashboard_scopes_orders_vendors_drivers_locations_and_links(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Scope Home Admin']);

        $ownerA = $this->activeUser('Vendor', ['full_name' => 'Scope Owner Alpha']);
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Scope Vendor Alpha']);
        $buyerA = $this->createBuyer(['full_name' => 'Scope Buyer Alpha']);
        $addressA = $this->createAddress($buyerA, ['details' => 'Alpha Home Street']);
        $orderA = $this->createOrder($buyerA, $vendorA, $addressA);
        $driverAUser = $this->activeUser('Driver', ['full_name' => 'Scope Driver Alpha']);
        $driverA = $this->createDriverFor($driverAUser, [
            'location' => json_encode(['lat' => 31.91, 'lng' => 35.21]),
        ]);
        DB::table('pm_orders')->where('id', $orderA)->update(['driver_id' => $driverA]);

        $ownerB = $this->activeUser('Vendor', ['full_name' => 'Scope Owner Foreign']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Scope Vendor Foreign']);
        $buyerB = $this->createBuyer(['full_name' => 'Scope Buyer Foreign']);
        $addressB = $this->createAddress($buyerB, ['details' => 'Foreign Home Street']);
        $productB = $this->createProduct($vendorB, ['name' => 'Foreign Secret Home Product']);
        $orderB = $this->createOrder($buyerB, $vendorB, $addressB, 'confirmed');
        $driverBUser = $this->activeUser('Driver', ['full_name' => 'Scope Driver Foreign']);
        $driverB = $this->createDriverFor($driverBUser, [
            'location' => json_encode(['lat' => 32.22, 'lng' => 35.32]),
        ]);
        DB::table('pm_orders')->where('id', $orderB)->update(['driver_id' => $driverB]);

        // Unrelated active driver not assigned to any vendor order.
        $unassignedUser = $this->activeUser('Driver', ['full_name' => 'Scope Unassigned Active Driver']);
        $this->createDriverFor($unassignedUser, [
            'location' => json_encode(['lat' => 33.33, 'lng' => 35.43]),
        ]);

        $vendorResponse = $this->actingAs($ownerA, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Scope Buyer Alpha')
            ->assertSee('Scope Vendor Alpha')
            ->assertSee('Scope Driver Alpha')
            ->assertSee(route('dash.orders.show', ['order' => $orderA]), false)
            ->assertSee('https://www.google.com/maps?q=31.91,35.21', false)
            ->assertSee('<p class="stat-value" data-stat="orders">1</p>', false)
            ->assertSee('<p class="stat-value" data-stat="vendors">1</p>', false)
            ->assertSee('<p class="stat-value" data-stat="drivers">1</p>', false)
            ->assertDontSee('Scope Buyer Foreign')
            ->assertDontSee('Scope Vendor Foreign')
            ->assertDontSee('Scope Driver Foreign')
            ->assertDontSee('Foreign Secret Home Product')
            ->assertDontSee(route('dash.orders.show', ['order' => $orderB]), false)
            ->assertDontSee('32.22')
            ->assertDontSee('35.32')
            ->assertDontSee('https://www.google.com/maps?q=32.22,35.32', false)
            ->assertDontSee('Scope Unassigned Active Driver')
            ->assertDontSee('33.33')
            ->assertDontSee('35.43')
            ->assertDontSee('https://www.google.com/maps?q=33.33,35.43', false);

        $adminResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Scope Buyer Alpha')
            ->assertSee('Scope Buyer Foreign')
            ->assertSee('Scope Vendor Alpha')
            ->assertSee('Scope Vendor Foreign')
            ->assertSee('Scope Driver Alpha')
            ->assertSee('Scope Driver Foreign')
            ->assertSee('Scope Unassigned Active Driver')
            ->assertSee(route('dash.orders.show', ['order' => $orderA]), false)
            ->assertSee(route('dash.orders.show', ['order' => $orderB]), false)
            ->assertSee('https://www.google.com/maps?q=31.91,35.21', false)
            ->assertSee('https://www.google.com/maps?q=32.22,35.32', false)
            ->assertSee('https://www.google.com/maps?q=33.33,35.43', false)
            ->assertSee('<p class="stat-value" data-stat="orders">2</p>', false)
            ->assertSee('<p class="stat-value" data-stat="vendors">2</p>', false)
            ->assertSee('<p class="stat-value" data-stat="drivers">3</p>', false);

        $this->assertNotNull($vendorResponse);
        $this->assertNotNull($adminResponse);
    }

    public function test_only_active_authorized_drivers_with_valid_locations_are_listed(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Filter Home Admin']);

        $owner = $this->activeUser('Vendor', ['full_name' => 'Filter Home Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Filter Home Vendor']);
        $buyer = $this->createBuyer(['full_name' => 'Filter Home Buyer']);
        $address = $this->createAddress($buyer);
        $orderId = $this->createOrder($buyer, $vendor, $address);

        $activeLocation = json_encode(['lat' => 31.91, 'lng' => 35.21]);
        $activeUser = $this->activeUser('Driver', ['full_name' => 'Visible Authorized Active Driver']);
        $activeDriver = $this->createDriverFor($activeUser, ['location' => $activeLocation]);
        DB::table('pm_orders')->where('id', $orderId)->update(['driver_id' => $activeDriver]);

        // Inactive driver status.
        $inactiveUser = $this->activeUser('Driver', ['full_name' => 'Hidden Inactive Status Driver']);
        $this->createDriverFor($inactiveUser, [
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'inactive'),
            'location' => json_encode(['lat' => 32.11, 'lng' => 35.31]),
        ]);

        // Deactivated driver.
        $deactivatedUser = $this->activeUser('Driver', ['full_name' => 'Hidden Deactivated Driver']);
        $this->createDriverFor($deactivatedUser, [
            'deactivated' => now(),
            'location' => json_encode(['lat' => 32.22, 'lng' => 35.32]),
        ]);

        // Driver whose linked user is suspended.
        $suspendedUser = $this->activeUser('Driver', ['full_name' => 'Hidden Suspended User Driver']);
        $suspendedUser->forceFill([
            'status_id' => $this->catalogLookupId('um_users_status', 'suspended'),
        ])->save();
        $this->createDriverFor($suspendedUser, [
            'location' => json_encode(['lat' => 32.33, 'lng' => 35.33]),
        ]);

        // Driver whose linked user lacks the Driver role.
        $nonDriverUser = $this->activeUser('User', ['full_name' => 'Hidden Non Driver Role Driver']);
        $this->createDriverFor($nonDriverUser, [
            'location' => json_encode(['lat' => 32.44, 'lng' => 35.34]),
        ]);

        // Soft-deleted driver row.
        $softDeletedUser = $this->activeUser('Driver', ['full_name' => 'Hidden Soft Deleted Driver']);
        $softDeletedDriver = $this->createDriverFor($softDeletedUser, [
            'location' => json_encode(['lat' => 32.55, 'lng' => 35.35]),
        ]);
        DB::table('dr_drivers')->where('id', $softDeletedDriver)->update(['deleted_at' => now()]);

        // Out-of-bounds coordinates.
        $invalidCoordsUser = $this->activeUser('Driver', ['full_name' => 'Hidden Invalid Coordinates Driver']);
        $this->createDriverFor($invalidCoordsUser, [
            'location' => json_encode(['lat' => 95.55, 'lng' => 35.55]),
        ]);

        // Null location.
        $nullLocationUser = $this->activeUser('Driver', ['full_name' => 'Hidden Null Location Driver']);
        $this->createDriverFor($nullLocationUser, [
            'location' => null,
        ]);

        // Non-numeric location coordinates (valid JSON for MySQL portability).
        $malformedLocationUser = $this->activeUser('Driver', ['full_name' => 'Hidden Non Numeric Location Driver']);
        $this->createDriverFor($malformedLocationUser, [
            'location' => json_encode(['lat' => 'bad', 'lng' => 35.5]),
        ]);

        // Out-of-range longitude.
        $invalidLngUser = $this->activeUser('Driver', ['full_name' => 'Hidden Invalid Longitude Driver']);
        $this->createDriverFor($invalidLngUser, [
            'location' => json_encode(['lat' => 31.55, 'lng' => 200.55]),
        ]);

        // Driver whose linked user is soft-deleted.
        $deletedUser = $this->activeUser('Driver', ['full_name' => 'Hidden Deleted User Driver']);
        $deletedUser->delete();
        $this->createDriverFor($deletedUser, [
            'location' => json_encode(['lat' => 32.66, 'lng' => 35.36]),
        ]);

        $response = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Visible Authorized Active Driver')
            ->assertSee('https://www.google.com/maps?q=31.91,35.21', false)
            ->assertSee('31.91, 35.21')
            ->assertSee('View on map')
            ->assertSee('data-table="driver-locations"', false);

        $hiddenDrivers = [
            ['Hidden Inactive Status Driver', '32.11', '35.31'],
            ['Hidden Deactivated Driver', '32.22', '35.32'],
            ['Hidden Suspended User Driver', '32.33', '35.33'],
            ['Hidden Non Driver Role Driver', '32.44', '35.34'],
            ['Hidden Soft Deleted Driver', '32.55', '35.35'],
            ['Hidden Invalid Coordinates Driver', '95.55', '35.55'],
            ['Hidden Null Location Driver', null, null],
            ['Hidden Non Numeric Location Driver', null, null],
            ['Hidden Invalid Longitude Driver', '31.55', '200.55'],
            ['Hidden Deleted User Driver', '32.66', '35.36'],
        ];

        foreach ($hiddenDrivers as [$name, $lat, $lng]) {
            $response->assertDontSee($name);

            if ($lat !== null && $lng !== null) {
                $response->assertDontSee($lat);
                $response->assertDontSee($lng);
                $response->assertDontSee('https://www.google.com/maps?q='.$lat.','.$lng, false);
            }
        }

        $this->assertNotNull($response);
    }

    public function test_vendor_without_vendor_row_loads_dashboard_with_zero_totals(): void
    {
        $owner = $this->activeUser('Vendor', ['full_name' => 'Owner Without Vendor Row']);

        $this->assertDatabaseMissing('vn_vendors', ['user_id' => $owner->id]);

        $response = $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Owner Without Vendor Row')
            ->assertSee('<p class="stat-value" data-stat="orders">0</p>', false)
            ->assertSee('<p class="stat-value" data-stat="vendors">0</p>', false)
            ->assertSee('<p class="stat-value" data-stat="drivers">0</p>', false)
            ->assertSee('data-table="recent-orders"', false)
            ->assertSee('data-table="driver-locations"', false)
            ->assertDontSee('https://www.google.com/maps?q=', false);

        $this->assertNotNull($response);
    }

    public function test_vendor_does_not_see_terminal_order_driver_locations_but_admin_does(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Terminal Home Admin']);

        $owner = $this->activeUser('Vendor', ['full_name' => 'Terminal Home Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Terminal Home Vendor']);
        $buyer = $this->createBuyer(['full_name' => 'Terminal Home Buyer']);
        $address = $this->createAddress($buyer, ['details' => 'Terminal Home Street']);

        // Non-terminal own-vendor order driver remains visible to the vendor.
        $visibleUser = $this->activeUser('Driver', ['full_name' => 'Terminal Test Active Non Terminal Driver']);
        $visibleDriver = $this->createDriverFor($visibleUser, [
            'location' => json_encode(['lat' => 31.91, 'lng' => 35.21]),
        ]);
        $visibleOrder = $this->createOrder($buyer, $vendor, $address, 'preparing');
        DB::table('pm_orders')->where('id', $visibleOrder)->update(['driver_id' => $visibleDriver]);

        // Driver whose only own-vendor order is delivered is hidden from the vendor.
        $deliveredUser = $this->activeUser('Driver', ['full_name' => 'Terminal Test Delivered Only Driver']);
        $deliveredDriver = $this->createDriverFor($deliveredUser, [
            'location' => json_encode(['lat' => 32.11, 'lng' => 35.31]),
        ]);
        $deliveredOrder = $this->createOrder($buyer, $vendor, $address, 'delivered');
        DB::table('pm_orders')->where('id', $deliveredOrder)->update(['driver_id' => $deliveredDriver]);

        // Driver whose only own-vendor order is cancelled is hidden from the vendor.
        $cancelledUser = $this->activeUser('Driver', ['full_name' => 'Terminal Test Cancelled Only Driver']);
        $cancelledDriver = $this->createDriverFor($cancelledUser, [
            'location' => json_encode(['lat' => 32.22, 'lng' => 35.32]),
        ]);
        $cancelledOrder = $this->createOrder($buyer, $vendor, $address, 'cancelled');
        DB::table('pm_orders')->where('id', $cancelledOrder)->update(['driver_id' => $cancelledDriver]);

        $vendorResponse = $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Terminal Test Active Non Terminal Driver')
            ->assertSee('https://www.google.com/maps?q=31.91,35.21', false)
            ->assertSee('31.91, 35.21')
            ->assertDontSee('https://www.google.com/maps?q=32.11,35.31', false)
            ->assertDontSee('https://www.google.com/maps?q=32.22,35.32', false)
            ->assertDontSee('32.11')
            ->assertDontSee('35.31')
            ->assertDontSee('32.22')
            ->assertDontSee('35.32');

        $adminResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Terminal Test Active Non Terminal Driver')
            ->assertSee('Terminal Test Delivered Only Driver')
            ->assertSee('Terminal Test Cancelled Only Driver')
            ->assertSee('https://www.google.com/maps?q=31.91,35.21', false)
            ->assertSee('https://www.google.com/maps?q=32.11,35.31', false)
            ->assertSee('https://www.google.com/maps?q=32.22,35.32', false)
            ->assertSee('31.91, 35.21')
            ->assertSee('32.11, 35.31')
            ->assertSee('32.22, 35.32');

        $this->assertNotNull($vendorResponse);
        $this->assertNotNull($adminResponse);
    }

    public function test_recent_orders_are_limited_to_latest_eight(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Recent Limit Home Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Recent Limit Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Recent Limit Vendor']);
        $buyer = $this->createBuyer(['full_name' => 'Recent Limit Buyer']);
        $address = $this->createAddress($buyer);

        $orderIds = [];
        for ($i = 0; $i < 10; $i++) {
            $orderIds[] = $this->createOrder($buyer, $vendor, $address);
        }

        $response = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-table="recent-orders"', false)
            ->assertSee('Recent orders');

        // Match the full href so order ids like 1 do not collide with 10.
        foreach (array_slice($orderIds, 0, 2) as $oldestId) {
            $response->assertDontSee('href="'.route('dash.orders.show', ['order' => $oldestId]).'"', false);
        }

        foreach (array_slice($orderIds, 2) as $recentId) {
            $response->assertSee('href="'.route('dash.orders.show', ['order' => $recentId]).'"', false);
        }

        $this->assertNotNull($response);
    }
}
