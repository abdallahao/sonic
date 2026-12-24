<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Driver;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class OrderModelsTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();
    }

    public function test_models_map_tables_casts_and_order_relations(): void
    {
        $buyer = $this->createBuyer();
        $sellerOwner = $this->createBuyer();
        $driverUser = $this->createBuyer();

        $vendor = $this->createVendor($sellerOwner);
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product, ['price' => 12.25]);
        $address = $this->createAddress($buyer);
        $driver = $this->createDriver($driverUser);
        $statusId = $this->catalogLookupId('pm_order_status', 'confirmed');

        $order = Order::create($this->orderAttributes($buyer, $vendor, $address, $statusId, [
            'driver_id' => $driver->id,
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'total' => 42.50,
            'delivery_fee' => 5.00,
            'after_discount' => 40.00,
            'order_driver_reach_time' => '2026-01-02 10:30:00',
        ]));

        $detail = OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variation_id' => $variation->id,
            'quantity' => 2,
            'price' => 12.25,
            'total' => 24.50,
        ]);

        $this->assertSame('pm_orders', $order->getTable());
        $this->assertSame('pm_order_details', $detail->getTable());

        $freshOrder = $order->fresh();
        $this->assertSame(['lat' => 31.90, 'lng' => 35.20], $freshOrder->location);
        $this->assertSame('42.50', $freshOrder->total);
        $this->assertSame('5.00', $freshOrder->delivery_fee);
        $this->assertSame('40.00', $freshOrder->after_discount);
        $this->assertSame('2026-01-02 10:30:00', $freshOrder->order_driver_reach_time->format('Y-m-d H:i:s'));

        $freshDetail = $detail->fresh();
        $this->assertSame(2, $freshDetail->quantity);
        $this->assertSame('12.25', $freshDetail->price);
        $this->assertSame('24.50', $freshDetail->total);

        $this->assertTrue($freshOrder->buyer->is($buyer));
        $this->assertTrue($freshOrder->seller->is($vendor));
        $this->assertTrue($freshOrder->driver->is($driver));
        $this->assertSame('confirmed', $freshOrder->status->code);
        $this->assertTrue($freshOrder->address->is($address));
        $this->assertTrue($freshOrder->details->contains($detail));

        $this->assertTrue($freshDetail->order->is($order));
        $this->assertTrue($freshDetail->product->is($product));
        $this->assertTrue($freshDetail->variation->is($variation));

        $this->assertTrue($driver->orders->contains($order));

        $driver->bufferedOrders()->attach($order->id, ['status' => 'pending']);

        $buffered = $driver->fresh()->bufferedOrders;
        $this->assertCount(1, $buffered);
        $this->assertTrue($buffered->first()->is($order));
        $this->assertSame('pending', $buffered->first()->pivot->status);
    }

    public function test_database_rejects_duplicate_idempotency_key_and_protected_deletes(): void
    {
        $buyer = $this->createBuyer();
        $vendor = $this->createVendor($this->createBuyer());
        $product = $this->createProduct($vendor);
        $variation = $this->createVariation($product);
        $address = $this->createAddress($buyer);
        $statusId = $this->catalogLookupId('pm_order_status', 'pending_payment');

        $order = Order::create($this->orderAttributes($buyer, $vendor, $address, $statusId, [
            'idempotency_key' => 'same-key',
        ]));

        $detail = OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variation_id' => $variation->id,
            'quantity' => 1,
            'price' => 10.00,
            'total' => 10.00,
        ]);

        // Same buyer cannot reuse an idempotency key.
        try {
            Order::create($this->orderAttributes($buyer, $vendor, $address, $statusId, [
                'idempotency_key' => 'same-key',
            ]));
            $this->fail('Duplicate buyer idempotency key was accepted.');
        } catch (QueryException) {
            $this->assertDatabaseCount('pm_orders', 1);
        }

        // Restrict foreign keys preserve order history instead of cascading deletes.
        try {
            $order->delete();
            $this->fail('Deleting an order with details was accepted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('pm_orders', ['id' => $order->id]);
            $this->assertDatabaseHas('pm_order_details', ['id' => $detail->id]);
        }
    }

    private function createAddress(User $user): Address
    {
        $address = new Address([
            'name' => 'Home',
            'details' => 'Main street 1',
            'mobile_no' => '0590000000',
            'location' => ['lat' => 31.91, 'lng' => 35.21],
        ]);
        // user_id is intentionally not fillable on Address, so set it directly.
        $address->user_id = $user->id;
        $address->save();

        return $address;
    }

    private function createDriver(User $user): Driver
    {
        return Driver::create([
            'location' => ['lat' => 31.90, 'lng' => 35.20],
            'driving_license_no' => 'LIC-ORDER-001',
            'driving_license_ended' => '2030-01-01',
            'user_id' => $user->id,
            'type_id' => $this->catalogLookupId('dr_drivers_types', 'car'),
            'status_id' => $this->catalogLookupId('dr_drivers_status', 'active'),
            'deactivated' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function orderAttributes(User $buyer, Vendor $vendor, Address $address, int $statusId, array $overrides = []): array
    {
        return array_merge([
            'buyer_id' => $buyer->id,
            'seller_id' => $vendor->id,
            'driver_id' => null,
            'address_book_id' => $address->id,
            'location' => ['lat' => 31.91, 'lng' => 35.21],
            'total' => 10.00,
            'delivery_fee' => 0.00,
            'after_discount' => 10.00,
            'last_status' => $statusId,
            'checkout_status' => 'pending',
            'idempotency_key' => 'key-'.uniqid(),
            'order_driver_reach_time' => null,
        ], $overrides);
    }
}
