<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class adminOrderPanelTest extends TestCase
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
            'is_online' => true, 'last_seen_at' => now(), 'location_updated_at' => now(),
            'driving_license_no' => 'LIC-ORDER-'.$user->id,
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
    private function createOrder(User $buyer, Vendor $vendor, int $addressId, string $statusCode, array $overrides = []): int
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
            'idempotency_key' => 'order-'.(++$this->sequence).'-'.uniqid(),
            'order_driver_reach_time' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    private function addOrderDetail(int $orderId, Product $product, int $variationId, int $quantity, float $price, float $total): void
    {
        $now = now();

        DB::table('pm_order_details')->insert([
            'order_id' => $orderId,
            'product_id' => $product->id,
            'variation_id' => $variationId,
            'quantity' => $quantity,
            'price' => $price,
            'total' => $total,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function addOrderState(int $orderId, Vendor $vendor, string $statusCode, ?User $actor = null, ?int $driverId = null, ?string $createdAt = null): void
    {
        $time = $createdAt ?? now();

        DB::table('pm_order_state')->insert([
            'order_id' => $orderId,
            'driver_id' => $driverId,
            'vendor_id' => $vendor->id,
            'status_id' => $this->catalogLookupId('pm_order_status', $statusCode),
            'created_by' => $actor?->id,
            'created_at' => $time,
            'updated_at' => $time,
        ]);
    }

    public function test_guests_and_disallowed_roles_are_rejected_from_order_routes(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Order Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Order Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Guarded Order Vendor']);
        $buyer = $this->createBuyer(['full_name' => 'Guarded Order Buyer']);
        $addressId = $this->createAddress($buyer);
        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'paid');

        $indexUrl = route('dash.orders.index');
        $showUrl = route('dash.orders.show', ['order' => $orderId]);

        $this->get($indexUrl)->assertRedirect(route('login'));
        $this->get($showUrl)->assertRedirect(route('login'));

        $buyerUser = $this->activeUser('User', ['full_name' => 'Disallowed Order User']);

        foreach ([$buyerUser] as $user) {
            $this->actingAs($user, 'web')->get($indexUrl)->assertForbidden();
            $this->actingAs($user, 'web')->get($showUrl)->assertForbidden();
        }

        // Vendor is allowed to access its own order index and show pages.
        $this->actingAs($owner, 'web')->get($indexUrl)->assertOk();
        $this->actingAs($owner, 'web')->get($showUrl)->assertOk();

        // Admin is also allowed.
        $this->actingAs($admin, 'web')->get($indexUrl)->assertOk();
        $this->actingAs($admin, 'web')->get($showUrl)->assertOk();
    }

    public function test_index_is_bilingual_and_scopes_orders_by_role(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Scoping Admin']);

        $ownerA = $this->activeUser('Vendor', ['full_name' => 'Alpha Owner']);
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Alpha Vendor Company']);
        $buyerA = $this->createBuyer(['full_name' => 'Alpha Buyer Name', 'mobile_no' => '0591111001']);
        $addressA = $this->createAddress($buyerA, ['details' => 'Alpha Street 1']);
        $productA = $this->createProduct($vendorA, ['name' => 'Alpha Unique Product']);
        $variationA = $this->createVariation($productA);
        $orderA = $this->createOrder($buyerA, $vendorA, $addressA, 'paid');
        $this->addOrderDetail($orderA, $productA, $variationA->id, 1, 100.00, 100.00);
        $this->addOrderState($orderA, $vendorA, 'paid', $buyerA);

        $ownerB = $this->activeUser('Vendor', ['full_name' => 'Beta Owner']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Beta Vendor Company']);
        $buyerB = $this->createBuyer(['full_name' => 'Beta Buyer Name', 'mobile_no' => '0592222002']);
        $addressB = $this->createAddress($buyerB, ['details' => 'Beta Street 2']);
        $productB = $this->createProduct($vendorB, ['name' => 'Beta Unique Product']);
        $variationB = $this->createVariation($productB);
        $orderB = $this->createOrder($buyerB, $vendorB, $addressB, 'confirmed');
        $this->addOrderDetail($orderB, $productB, $variationB->id, 1, 90.00, 90.00);
        $this->addOrderState($orderB, $vendorB, 'confirmed', $buyerB);

        $adminAr = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.orders.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الطلبات')
            ->assertSee('Alpha Buyer Name')
            ->assertSee('Alpha Vendor Company')
            ->assertSee('Beta Buyer Name')
            ->assertSee('Beta Vendor Company')
            ->assertSee(route('dash.orders.show', ['order' => $orderA]), false)
            ->assertSee(route('dash.orders.show', ['order' => $orderB]), false);

        $adminEn = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.orders.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Orders')
            ->assertSee('Alpha Buyer Name')
            ->assertSee('Alpha Vendor Company')
            ->assertSee('Beta Buyer Name')
            ->assertSee('Beta Vendor Company');

        $vendorPage = $this->actingAs($ownerA, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.orders.index'))
            ->assertOk()
            ->assertSee('Orders')
            ->assertSee('Alpha Buyer Name')
            ->assertSee('Alpha Vendor Company')
            ->assertSee('Alpha Unique Product')
            ->assertSee(route('dash.orders.show', ['order' => $orderA]), false)
            ->assertDontSee('Beta Buyer Name')
            ->assertDontSee('Beta Vendor Company')
            ->assertDontSee('Beta Unique Product')
            ->assertDontSee(route('dash.orders.show', ['order' => $orderB]), false);

        $this->assertNotNull($adminAr);
        $this->assertNotNull($adminEn);
        $this->assertNotNull($vendorPage);
    }

    public function test_show_displays_order_details_items_and_status_timeline(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Details Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Details Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Details Seller Company']);

        $foreignOwner = $this->activeUser('Vendor', ['full_name' => 'Foreign Vendor Owner']);
        $foreignVendor = $this->createVendor($foreignOwner, ['company_name' => 'Foreign Seller Company']);
        $foreignBuyer = $this->createBuyer(['full_name' => 'Foreign Buyer Secret', 'mobile_no' => '0598888008']);
        $foreignAddress = $this->createAddress($foreignBuyer);
        $foreignProduct = $this->createProduct($foreignVendor, ['name' => 'Foreign Secret Product']);
        $foreignVariation = $this->createVariation($foreignProduct);
        $foreignOrder = $this->createOrder($foreignBuyer, $foreignVendor, $foreignAddress, 'paid');
        $this->addOrderDetail($foreignOrder, $foreignProduct, $foreignVariation->id, 1, 10.00, 10.00);
        $this->addOrderState($foreignOrder, $foreignVendor, 'paid', $foreignBuyer);

        $buyer = $this->createBuyer([
            'full_name' => 'Buyer Lina Haddad',
            'mobile_no' => '0591111111',
        ]);
        $addressId = $this->createAddress($buyer, [
            'name' => 'Home Address Marker',
            'details' => 'Street 42 Building 7',
            'mobile_no' => '0591234567',
        ]);

        $driverUser = $this->createBuyer(['full_name' => 'Driver Omar Fast']);
        $driverId = $this->createDriverFor($driverUser);

        $actorOne = $this->createBuyer(['full_name' => 'Timeline Actor One']);
        $actorTwo = $this->createBuyer(['full_name' => 'Timeline Actor Two']);

        $productOne = $this->createProduct($vendor, ['name' => 'Shawarma Plate']);
        $variationOne = $this->createVariation($productOne, ['price' => 50.00]);
        $productTwo = $this->createProduct($vendor, ['name' => 'Fresh Lemonade']);
        $variationTwo = $this->createVariation($productTwo, ['price' => 25.50]);

        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'delivered', [
            'driver_id' => $driverId,
            'total' => 125.50,
            'delivery_fee' => 15.00,
            'after_discount' => 110.50,
        ]);

        $this->addOrderDetail($orderId, $productOne, $variationOne->id, 2, 50.00, 100.00);
        $this->addOrderDetail($orderId, $productTwo, $variationTwo->id, 3, 25.50, 76.50);

        $this->addOrderState($orderId, $vendor, 'paid', $actorOne, null, now()->subMinutes(30)->toDateTimeString());
        $this->addOrderState($orderId, $vendor, 'preparing', $actorTwo, null, now()->subMinutes(20)->toDateTimeString());
        $this->addOrderState($orderId, $vendor, 'delivered', $actorTwo, $driverId, now()->subMinutes(5)->toDateTimeString());

        $showUrl = route('dash.orders.show', ['order' => $orderId]);

        $arResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تفاصيل الطلب')
            ->assertSee('Buyer Lina Haddad')
            ->assertSee('0591111111')
            ->assertSee('Details Seller Company')
            ->assertSee('Driver Omar Fast')
            ->assertSee('Paid')
            ->assertSee('Preparing')
            ->assertSee('Delivered')
            ->assertSee('Shawarma Plate')
            ->assertSee('Fresh Lemonade')
            ->assertSee('125.50')
            ->assertSee('15.00')
            ->assertSee('110.50')
            ->assertSee('Home Address Marker')
            ->assertSee('Street 42 Building 7')
            ->assertSee('Timeline Actor One')
            ->assertSee('Timeline Actor Two');

        $enResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Order Details')
            ->assertSee('Buyer Lina Haddad')
            ->assertSee('0591111111')
            ->assertSee('Details Seller Company')
            ->assertSee('Driver Omar Fast')
            ->assertSee('Shawarma Plate')
            ->assertSee('Fresh Lemonade')
            ->assertSee('125.50')
            ->assertSee('15.00')
            ->assertSee('110.50')
            ->assertSee('Street 42 Building 7')
            ->assertSee('Timeline Actor One')
            ->assertSee('Timeline Actor Two');

        // The owning vendor can view details for its own order.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Order Details')
            ->assertSee('Buyer Lina Haddad')
            ->assertSee('Details Seller Company')
            ->assertSee('Driver Omar Fast')
            ->assertSee('Shawarma Plate')
            ->assertSee('Fresh Lemonade')
            ->assertSee('125.50');

        // Foreign vendor cannot view the order and sees no foreign data.
        $foreignResponse = $this->actingAs($foreignOwner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertNotFound();

        $foreignResponse->assertDontSee('Buyer Lina Haddad');
        $foreignResponse->assertDontSee('Shawarma Plate');
        $foreignResponse->assertDontSee('Fresh Lemonade');
        $foreignResponse->assertDontSee('Details Seller Company');

        // Missing and non-numeric ids are 404 for admin and vendor.
        foreach ([$admin, $owner] as $user) {
            $this->actingAs($user, 'web')
                ->get(route('dash.orders.show', ['order' => 999999]))
                ->assertNotFound();

            $this->actingAs($user, 'web')
                ->get(route('dash.orders.show', ['order' => 'abc']))
                ->assertNotFound();
        }

        $this->assertNotNull($arResponse);
        $this->assertNotNull($enResponse);
    }

    public function test_foreign_vendor_and_disallowed_roles_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Rejection Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Rejection Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Rejection Vendor']);
        $buyer = $this->createBuyer(['full_name' => 'Rejection Buyer Name', 'mobile_no' => '0593333003']);
        $addressId = $this->createAddress($buyer, ['details' => 'Rejection Street 9']);
        $product = $this->createProduct($vendor, ['name' => 'Rejection Product Name']);
        $variation = $this->createVariation($product);
        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'paid');
        $this->addOrderDetail($orderId, $product, $variation->id, 1, 100.00, 100.00);
        $this->addOrderState($orderId, $vendor, 'paid', $buyer);

        $showUrl = route('dash.orders.show', ['order' => $orderId]);

        $userRole = $this->activeUser('User', ['full_name' => 'Rejected User Role']);

        $this->actingAs($userRole, 'web')->get(route('dash.orders.index'))->assertForbidden();
        $this->actingAs($userRole, 'web')->get($showUrl)->assertForbidden();

        $foreignOwner = $this->activeUser('Vendor', ['full_name' => 'Rejection Foreign Owner']);
        $this->createVendor($foreignOwner, ['company_name' => 'Rejection Foreign Company']);

        $foreignResponse = $this->actingAs($foreignOwner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertNotFound();

        $foreignResponse->assertDontSee('Rejection Buyer Name');
        $foreignResponse->assertDontSee('Rejection Product Name');
        $foreignResponse->assertDontSee('Rejection Street 9');
        $foreignResponse->assertDontSee('0593333003');

        $foreignIndex = $this->actingAs($foreignOwner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.orders.index'))
            ->assertOk();

        $foreignIndex->assertDontSee('Rejection Buyer Name');
        $foreignIndex->assertDontSee('Rejection Product Name');

        // Admin and the owning vendor still have access.
        $this->actingAs($admin, 'web')->get($showUrl)->assertOk();
        $this->actingAs($owner, 'web')->get($showUrl)->assertOk();
    }

    public function test_workflow_csv_respects_ownership_search_and_escapes_spreadsheet_formulas(): void
    {
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => '@Market']);
        foreach (['=1+1', '+123', '-123', '  =SUM(2,3)', 'Normal name'] as $name) {
            $buyer = $this->createBuyer(['full_name' => $name]);
            $this->createOrder($buyer, $vendor, $this->createAddress($buyer), 'paid');
        }
        $foreign = $this->createBuyer(['full_name' => 'Foreign Customer']);
        $this->createOrder($foreign, $this->createVendor(), $this->createAddress($foreign), 'paid');

        $this->actingAs($owner, 'web');
        $response = $this->get(route('dash.orders.export'))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        foreach (['=1+1', '+123', '-123', '  =SUM(2,3)', '@Market'] as $value) {
            $this->assertStringContainsString("'".$value, $csv);
        }
        $this->assertStringNotContainsString('Foreign Customer', $csv);
        $filtered = $this->get(route('dash.orders.export', ['q' => 'normal']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Normal name', $filtered);
        $this->assertStringNotContainsString('=1+1', $filtered);
        $this->actingAs($this->activeUser('Admin'), 'web');
        $this->assertStringContainsString('Foreign Customer', $this->get(route('dash.orders.export'))->streamedContent());
    }
}
