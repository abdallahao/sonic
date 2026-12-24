<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class vendorOrderPanelTest extends TestCase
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
            'driving_license_no' => 'LIC-FULFILL-'.$user->id,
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
            'idempotency_key' => 'fulfillment-order-'.(++$this->sequence).'-'.uniqid(),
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

    private function orderStatusId(int $orderId): int
    {
        return (int) DB::table('pm_orders')->where('id', $orderId)->value('last_status');
    }

    private function orderStateCount(int $orderId): int
    {
        return DB::table('pm_order_state')->where('order_id', $orderId)->count();
    }

    private function driverStateCount(int $orderId): int
    {
        return DB::table('pm_driver_order_state')->where('order_id', $orderId)->count();
    }

    public function test_guests_and_disallowed_roles_are_rejected_from_fulfillment_routes(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Fulfillment Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Fulfillment Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Fulfillment Seller Company']);
        $buyer = $this->createBuyer(['full_name' => 'Fulfillment Buyer Name', 'mobile_no' => '0591111222']);
        $addressId = $this->createAddress($buyer);
        $product = $this->createProduct($vendor, ['name' => 'Fulfillment Product Name']);
        $variation = $this->createVariation($product);
        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'paid');
        $this->addOrderDetail($orderId, $product, $variation->id, 1, 100.00, 100.00);
        $this->addOrderState($orderId, $vendor, 'paid', $buyer);

        $indexUrl = route('dash.fulfillment.index');
        $showUrl = route('dash.fulfillment.show', ['order' => $orderId]);
        $statusUrl = route('dash.fulfillment.status', ['order' => $orderId]);

        $this->get($indexUrl)->assertRedirect(route('login'));
        $this->get($showUrl)->assertRedirect(route('login'));
        $this->post($statusUrl, ['status' => 'confirmed'])->assertRedirect(route('login'));
        $this->assertSame($this->catalogLookupId('pm_order_status', 'paid'), $this->orderStatusId($orderId));
        $this->assertSame(1, $this->orderStateCount($orderId));

        $userRole = $this->activeUser('User', ['full_name' => 'Disallowed Fulfillment User']);
        $driverRole = $this->activeUser('Driver', ['full_name' => 'Disallowed Fulfillment Driver']);
        $this->createDriverFor($driverRole);

        foreach ([$userRole, $driverRole] as $user) {
            $this->actingAs($user, 'web')->get($indexUrl)->assertForbidden();
            $this->actingAs($user, 'web')->get($showUrl)->assertForbidden();
            $this->actingAs($user, 'web')->post($statusUrl, ['status' => 'confirmed'])->assertForbidden();
        }

        $this->assertSame($this->catalogLookupId('pm_order_status', 'paid'), $this->orderStatusId($orderId));
        $this->assertSame(1, $this->orderStateCount($orderId));

        // Admin and the owning vendor are allowed.
        $this->actingAs($admin, 'web')->withSession(['locale' => 'en'])->get($indexUrl)->assertOk();
        $this->actingAs($admin, 'web')->withSession(['locale' => 'en'])->get($showUrl)->assertOk();
        $this->actingAs($owner, 'web')->withSession(['locale' => 'en'])->get($indexUrl)->assertOk();
        $this->actingAs($owner, 'web')->withSession(['locale' => 'en'])->get($showUrl)->assertOk();

        // An orphan vendor (role without a vendor row) sees an empty index and 404 on show/status.
        $orphan = $this->activeUser('Vendor', ['full_name' => 'Orphan Fulfillment Vendor']);

        $this->actingAs($orphan, 'web')
            ->withSession(['locale' => 'en'])
            ->get($indexUrl)
            ->assertOk()
            ->assertSee('Fulfillment')
            ->assertSee('No orders to fulfill.')
            ->assertDontSee('Fulfillment Buyer Name')
            ->assertDontSee('Fulfillment Seller Company');

        $this->actingAs($orphan, 'web')
            ->get($showUrl)
            ->assertNotFound();

        $this->actingAs($orphan, 'web')
            ->post($statusUrl, ['status' => 'confirmed'])
            ->assertNotFound();

        $this->assertSame($this->catalogLookupId('pm_order_status', 'paid'), $this->orderStatusId($orderId));
        $this->assertSame(1, $this->orderStateCount($orderId));
    }

    public function test_index_is_bilingual_and_scopes_orders_by_role(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Index Scoping Admin']);

        $ownerA = $this->activeUser('Vendor', ['full_name' => 'Alpha Fulfillment Owner']);
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Alpha Fulfillment Company']);
        $buyerA = $this->createBuyer(['full_name' => 'Alpha Fulfillment Buyer', 'mobile_no' => '0591111001']);
        $addressA = $this->createAddress($buyerA, ['details' => 'Alpha Fulfillment Street']);
        $productA = $this->createProduct($vendorA, ['name' => 'Alpha Fulfillment Product']);
        $variationA = $this->createVariation($productA);
        $orderA = $this->createOrder($buyerA, $vendorA, $addressA, 'paid');
        $this->addOrderDetail($orderA, $productA, $variationA->id, 1, 100.00, 100.00);
        $this->addOrderState($orderA, $vendorA, 'paid', $buyerA);

        $ownerB = $this->activeUser('Vendor', ['full_name' => 'Beta Fulfillment Owner']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Beta Fulfillment Company']);
        $buyerB = $this->createBuyer(['full_name' => 'Beta Fulfillment Buyer', 'mobile_no' => '0592222002']);
        $addressB = $this->createAddress($buyerB, ['details' => 'Beta Fulfillment Street']);
        $productB = $this->createProduct($vendorB, ['name' => 'Beta Fulfillment Product']);
        $variationB = $this->createVariation($productB);
        $orderB = $this->createOrder($buyerB, $vendorB, $addressB, 'confirmed');
        $this->addOrderDetail($orderB, $productB, $variationB->id, 1, 90.00, 90.00);
        $this->addOrderState($orderB, $vendorB, 'confirmed', $buyerB);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.fulfillment.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('التجهيز والتوصيل')
            ->assertSee('الطلبات قيد التجهيز')
            ->assertSee('التفاصيل')
            ->assertSee('Alpha Fulfillment Buyer')
            ->assertSee('Alpha Fulfillment Company')
            ->assertSee('Beta Fulfillment Buyer')
            ->assertSee('Beta Fulfillment Company')
            ->assertSee(route('dash.fulfillment.show', ['order' => $orderA]), false)
            ->assertSee(route('dash.fulfillment.show', ['order' => $orderB]), false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.fulfillment.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Fulfillment')
            ->assertSee('Orders to prepare')
            ->assertSee('Details')
            ->assertSee('Alpha Fulfillment Buyer')
            ->assertSee('Alpha Fulfillment Company')
            ->assertSee('Beta Fulfillment Buyer')
            ->assertSee('Beta Fulfillment Company');

        // Vendor A only sees its own orders; Vendor B's data must not leak.
        $this->actingAs($ownerA, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.fulfillment.index'))
            ->assertOk()
            ->assertSee('Fulfillment')
            ->assertSee('Orders to prepare')
            ->assertSee('Alpha Fulfillment Buyer')
            ->assertSee('Alpha Fulfillment Company')
            ->assertSee('Alpha Fulfillment Product')
            ->assertSee(route('dash.fulfillment.show', ['order' => $orderA]), false)
            ->assertDontSee('Beta Fulfillment Buyer')
            ->assertDontSee('Beta Fulfillment Company')
            ->assertDontSee('Beta Fulfillment Product')
            ->assertDontSee(route('dash.fulfillment.show', ['order' => $orderB]), false);

        // Vendor B sees only its own order and localized Arabic strings.
        $this->actingAs($ownerB, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.fulfillment.index'))
            ->assertOk()
            ->assertSee('التجهيز والتوصيل')
            ->assertSee('الطلبات قيد التجهيز')
            ->assertSee('Beta Fulfillment Buyer')
            ->assertSee('Beta Fulfillment Company')
            ->assertDontSee('Alpha Fulfillment Buyer')
            ->assertDontSee('Alpha Fulfillment Company')
            ->assertDontSee('Alpha Fulfillment Product')
            ->assertDontSee(route('dash.fulfillment.show', ['order' => $orderA]), false);
    }

    public function test_show_is_bilingual_scoped_and_missing_or_foreign_orders_are_404(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Details Fulfillment Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Details Fulfillment Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Details Fulfillment Company']);

        $foreignOwner = $this->activeUser('Vendor', ['full_name' => 'Foreign Fulfillment Owner']);
        $foreignVendor = $this->createVendor($foreignOwner, ['company_name' => 'Foreign Fulfillment Company']);
        $foreignBuyer = $this->createBuyer(['full_name' => 'Foreign Fulfillment Secret Buyer', 'mobile_no' => '0598888008']);
        $foreignAddress = $this->createAddress($foreignBuyer, ['details' => 'Foreign Fulfillment Secret Street']);
        $foreignProduct = $this->createProduct($foreignVendor, ['name' => 'Foreign Fulfillment Secret Product']);
        $foreignVariation = $this->createVariation($foreignProduct);
        $foreignOrder = $this->createOrder($foreignBuyer, $foreignVendor, $foreignAddress, 'paid');
        $this->addOrderDetail($foreignOrder, $foreignProduct, $foreignVariation->id, 1, 10.00, 10.00);
        $this->addOrderState($foreignOrder, $foreignVendor, 'paid', $foreignBuyer);

        $buyer = $this->createBuyer(['full_name' => 'Fulfillment Buyer Lina', 'mobile_no' => '0593333444']);
        $addressId = $this->createAddress($buyer, [
            'name' => 'Fulfillment Address Marker',
            'details' => 'Fulfillment Street 42',
            'mobile_no' => '0591234567',
        ]);
        $product = $this->createProduct($vendor, ['name' => 'Fulfillment Shawarma Plate']);
        $variation = $this->createVariation($product, ['price' => 50.00]);
        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'preparing');
        $this->addOrderDetail($orderId, $product, $variation->id, 2, 50.00, 100.00);
        $this->addOrderState($orderId, $vendor, 'paid', $buyer, null, now()->subMinutes(20)->toDateTimeString());
        $this->addOrderState($orderId, $vendor, 'preparing', $owner, null, now()->subMinutes(5)->toDateTimeString());

        $showUrl = route('dash.fulfillment.show', ['order' => $orderId]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تجهيز الطلب')
            ->assertSee('العودة إلى التجهيز والتوصيل')
            ->assertSee('ملخص الطلب')
            ->assertSee('منتجات الطلب')
            ->assertSee('سجل حالات الطلب')
            ->assertSee('تحديث حالة الطلب')
            ->assertSee('Fulfillment Buyer Lina')
            ->assertSee('Fulfillment Shawarma Plate')
            ->assertSee('Details Fulfillment Company');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Order Fulfillment')
            ->assertSee('Back to fulfillment')
            ->assertSee('Order summary')
            ->assertSee('Order items')
            ->assertSee('Status timeline')
            ->assertSee('Update order status')
            ->assertSee('Fulfillment Buyer Lina')
            ->assertSee('Fulfillment Shawarma Plate')
            ->assertSee('Details Fulfillment Company');

        // Owning vendor can view its own order details.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Order Fulfillment')
            ->assertSee('Fulfillment Buyer Lina')
            ->assertSee('Fulfillment Shawarma Plate');

        // Foreign vendor sees 404 and no foreign order data.
        $foreignShow = $this->actingAs($foreignOwner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertNotFound();

        $foreignShow->assertDontSee('Fulfillment Buyer Lina');
        $foreignShow->assertDontSee('Fulfillment Shawarma Plate');
        $foreignShow->assertDontSee('Details Fulfillment Company');

        // Missing and non-numeric order ids are 404 for admin and vendor.
        foreach ([$admin, $owner] as $user) {
            $this->actingAs($user, 'web')
                ->withSession(['locale' => 'en'])
                ->get(route('dash.fulfillment.show', ['order' => 999999]))
                ->assertNotFound();

            $this->actingAs($user, 'web')
                ->withSession(['locale' => 'en'])
                ->get(route('dash.fulfillment.show', ['order' => 'abc']))
                ->assertNotFound();

            $this->actingAs($user, 'web')
                ->post(route('dash.fulfillment.status', ['order' => 999999]), ['status' => 'confirmed'])
                ->assertNotFound();
        }
    }

    public function test_vendor_advances_own_order_through_preparation_flow(): void
    {
        $owner = $this->activeUser('Vendor', ['full_name' => 'Flow Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Flow Seller Company']);
        $otherOwner = $this->activeUser('Vendor', ['full_name' => 'Flow Other Owner']);
        $otherVendor = $this->createVendor($otherOwner, ['company_name' => 'Flow Other Company']);

        $buyer = $this->createBuyer(['full_name' => 'Flow Buyer', 'mobile_no' => '0594444555']);
        $addressId = $this->createAddress($buyer);
        $product = $this->createProduct($vendor, ['name' => 'Flow Product']);
        $variation = $this->createVariation($product);
        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'paid');
        $this->addOrderDetail($orderId, $product, $variation->id, 1, 100.00, 100.00);
        $this->addOrderState($orderId, $vendor, 'paid', $buyer);

        $showUrl = route('dash.fulfillment.show', ['order' => $orderId]);
        $statusUrl = route('dash.fulfillment.status', ['order' => $orderId]);

        $confirmedId = $this->catalogLookupId('pm_order_status', 'confirmed');
        $preparingId = $this->catalogLookupId('pm_order_status', 'preparing');
        $readyId = $this->catalogLookupId('pm_order_status', 'ready');

        // Spoofed ownership/actor fields in the payload must be ignored.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->from($showUrl)
            ->post($statusUrl, [
                'status' => 'confirmed',
                'vendor_id' => $otherVendor->id,
                'created_by' => $otherOwner->id,
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $this->assertSame($confirmedId, $this->orderStatusId($orderId));
        $this->assertSame(2, $this->orderStateCount($orderId));
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $confirmedId,
            'created_by' => $owner->id,
            'vendor_id' => $vendor->id,
        ]);
        $this->assertSame(0, $this->driverStateCount($orderId));

        // Follow the redirect to verify the English flash message.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Order status updated successfully.');

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->post($statusUrl, ['status' => 'preparing'])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $this->assertSame($preparingId, $this->orderStatusId($orderId));
        $this->assertSame(3, $this->orderStateCount($orderId));
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $preparingId,
            'created_by' => $owner->id,
            'vendor_id' => $vendor->id,
        ]);
        $this->assertSame(0, $this->driverStateCount($orderId));

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->post($statusUrl, ['status' => 'ready'])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $this->assertSame($readyId, $this->orderStatusId($orderId));
        $this->assertSame(4, $this->orderStateCount($orderId));
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $readyId,
            'created_by' => $owner->id,
            'vendor_id' => $vendor->id,
        ]);
        $this->assertSame(3, DB::table('pm_order_state')
            ->where('order_id', $orderId)
            ->where('created_by', $owner->id)
            ->where('vendor_id', $vendor->id)
            ->count());
        $this->assertSame(0, $this->driverStateCount($orderId));

        // After the final step, the vendor sees no available action in either locale.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('No fulfillment action is available for the current status.')
            ->assertDontSee('action="'.$statusUrl.'"', false);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('لا يوجد إجراء تجهيز متاح للحالة الحالية.')
            ->assertDontSee('action="'.$statusUrl.'"', false);
    }

    public function test_admin_can_advance_any_order_and_actions_are_bilingual(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Action Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Action Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Action Seller Company']);
        $buyer = $this->createBuyer(['full_name' => 'Action Buyer', 'mobile_no' => '0595555666']);
        $addressId = $this->createAddress($buyer);
        $product = $this->createProduct($vendor, ['name' => 'Action Product']);
        $variation = $this->createVariation($product);
        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'paid');
        $this->addOrderDetail($orderId, $product, $variation->id, 1, 80.00, 80.00);
        $this->addOrderState($orderId, $vendor, 'paid', $buyer);

        $showUrl = route('dash.fulfillment.show', ['order' => $orderId]);
        $statusUrl = route('dash.fulfillment.status', ['order' => $orderId]);

        // Paid: confirm action is shown in Arabic and English.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('تأكيد الطلب')
            ->assertSee($statusUrl, false)
            ->assertDontSee('لا يوجد إجراء تجهيز متاح للحالة الحالية.');

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Confirm order')
            ->assertSee('action="'.$statusUrl.'"', false)
            ->assertDontSee('No fulfillment action is available for the current status.');

        // Admin advances paid -> confirmed using the "status" payload.
        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->post($statusUrl, ['status' => 'confirmed'])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $confirmedId = $this->catalogLookupId('pm_order_status', 'confirmed');
        $this->assertSame($confirmedId, $this->orderStatusId($orderId));
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $confirmedId,
            'created_by' => $admin->id,
            'vendor_id' => $vendor->id,
        ]);
        $this->assertSame(0, $this->driverStateCount($orderId));

        // Confirmed: start-preparing action labels.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('بدء التجهيز');

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Start preparing');

        // Admin advances confirmed -> preparing using the "code" payload alias.
        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->post($statusUrl, ['code' => 'preparing'])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $preparingId = $this->catalogLookupId('pm_order_status', 'preparing');
        $this->assertSame($preparingId, $this->orderStatusId($orderId));
        $this->assertDatabaseHas('pm_order_state', [
            'order_id' => $orderId,
            'status_id' => $preparingId,
            'created_by' => $admin->id,
            'vendor_id' => $vendor->id,
        ]);

        // Preparing: mark-as-ready action labels.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('تحديد كجاهز');

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Mark as ready');

        // Admin advances preparing -> ready.
        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->post($statusUrl, ['status' => 'ready'])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $readyId = $this->catalogLookupId('pm_order_status', 'ready');
        $this->assertSame($readyId, $this->orderStatusId($orderId));
        $this->assertSame(4, $this->orderStateCount($orderId));
        $this->assertSame(3, DB::table('pm_order_state')
            ->where('order_id', $orderId)
            ->where('created_by', $admin->id)
            ->where('vendor_id', $vendor->id)
            ->count());
        $this->assertSame(0, $this->driverStateCount($orderId));

        // Ready: no next fulfillment action in either locale.
        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('No fulfillment action is available for the current status.')
            ->assertDontSee('action="'.$statusUrl.'"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($showUrl)
            ->assertOk()
            ->assertSee('لا يوجد إجراء تجهيز متاح للحالة الحالية.')
            ->assertDontSee('action="'.$statusUrl.'"', false);

        // Admin flash message in Arabic.
        $secondBuyer = $this->createBuyer(['full_name' => 'Arabic Flash Buyer', 'mobile_no' => '0596666777']);
        $secondAddress = $this->createAddress($secondBuyer);
        $secondOrder = $this->createOrder($secondBuyer, $vendor, $secondAddress, 'paid');
        $this->addOrderState($secondOrder, $vendor, 'paid', $secondBuyer);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->post(route('dash.fulfillment.status', ['order' => $secondOrder]), ['status' => 'confirmed'])
            ->assertRedirect(route('dash.fulfillment.show', ['order' => $secondOrder]))
            ->assertSessionHas('status');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.fulfillment.show', ['order' => $secondOrder]))
            ->assertOk()
            ->assertSee('تم تحديث حالة الطلب بنجاح.');
    }

    public function test_foreign_and_invalid_transitions_are_rejected_without_state_change(): void
    {
        $admin = $this->activeUser('Admin', ['full_name' => 'Invalid Admin']);
        $owner = $this->activeUser('Vendor', ['full_name' => 'Invalid Vendor Owner']);
        $vendor = $this->createVendor($owner, ['company_name' => 'Invalid Seller Company']);
        $foreignOwner = $this->activeUser('Vendor', ['full_name' => 'Invalid Foreign Owner']);
        $foreignVendor = $this->createVendor($foreignOwner, ['company_name' => 'Invalid Foreign Company']);

        $buyer = $this->createBuyer(['full_name' => 'Invalid Buyer', 'mobile_no' => '0597777888']);
        $addressId = $this->createAddress($buyer);
        $product = $this->createProduct($vendor, ['name' => 'Invalid Product']);
        $variation = $this->createVariation($product);
        $orderId = $this->createOrder($buyer, $vendor, $addressId, 'paid');
        $this->addOrderDetail($orderId, $product, $variation->id, 1, 60.00, 60.00);
        $this->addOrderState($orderId, $vendor, 'paid', $buyer);

        $showUrl = route('dash.fulfillment.show', ['order' => $orderId]);
        $statusUrl = route('dash.fulfillment.status', ['order' => $orderId]);
        $paidId = $this->catalogLookupId('pm_order_status', 'paid');

        // Foreign vendor update is hidden as 404 and changes nothing.
        $this->actingAs($foreignOwner, 'web')
            ->withSession(['locale' => 'en'])
            ->from($showUrl)
            ->post($statusUrl, ['status' => 'confirmed'])
            ->assertNotFound();

        $this->assertSame($paidId, $this->orderStatusId($orderId));
        $this->assertSame(1, $this->orderStateCount($orderId));

        // Owning vendor cannot update an order owned by another vendor (foreign vendor's own order).
        $foreignBuyer = $this->createBuyer(['full_name' => 'Foreign Order Buyer', 'mobile_no' => '0599999000']);
        $foreignAddress = $this->createAddress($foreignBuyer);
        $foreignOrder = $this->createOrder($foreignBuyer, $foreignVendor, $foreignAddress, 'paid');
        $this->addOrderState($foreignOrder, $foreignVendor, 'paid', $foreignBuyer);
        $foreignStatusUrl = route('dash.fulfillment.status', ['order' => $foreignOrder]);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->from($showUrl)
            ->post($foreignStatusUrl, ['status' => 'confirmed'])
            ->assertNotFound();

        $this->assertSame($paidId, $this->orderStatusId($foreignOrder));
        $this->assertSame(1, $this->orderStateCount($foreignOrder));

        // Invalid transitions for the owning vendor: skip, driver-only, unknown, and current status.
        foreach (['preparing', 'picked_up', 'on_the_way', 'unknown_code', 'paid'] as $invalidCode) {
            $this->actingAs($owner, 'web')
                ->withSession(['locale' => 'en'])
                ->from($showUrl)
                ->post($statusUrl, ['status' => $invalidCode])
                ->assertRedirect($showUrl)
                ->assertSessionHasErrors('status');

            $this->assertSame($paidId, $this->orderStatusId($orderId));
            $this->assertSame(1, $this->orderStateCount($orderId));
        }

        // Invalid transitions for Admin: skip, driver-only, and unknown codes.
        foreach (['ready', 'picked_up', 'delivered', 'nope'] as $invalidCode) {
            $this->actingAs($admin, 'web')
                ->withSession(['locale' => 'en'])
                ->from($showUrl)
                ->post($statusUrl, ['status' => $invalidCode])
                ->assertRedirect($showUrl)
                ->assertSessionHasErrors('status');

            $this->assertSame($paidId, $this->orderStatusId($orderId));
            $this->assertSame(1, $this->orderStateCount($orderId));
        }

        // Repeating a completed step is also rejected without adding state.
        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->post($statusUrl, ['status' => 'confirmed'])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $confirmedId = $this->catalogLookupId('pm_order_status', 'confirmed');
        $this->assertSame($confirmedId, $this->orderStatusId($orderId));
        $this->assertSame(2, $this->orderStateCount($orderId));

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->from($showUrl)
            ->post($statusUrl, ['status' => 'confirmed'])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('status');

        $this->assertSame($confirmedId, $this->orderStatusId($orderId));
        $this->assertSame(2, $this->orderStateCount($orderId));
    }
}
