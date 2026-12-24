<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_buyer_can_rate_delivered_order_product_and_duplicates_are_rejected(): void
    {
        $this->postJson('/api/v1/orders/1/ratings', [
            'product_id' => 1,
            'rating' => 5,
        ])->assertUnauthorized();

        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $vendor = $this->createVendor();
        $product = $this->createProduct($vendor);
        $otherProduct = $this->createProduct($vendor);
        $variation = $this->createVariation($product);
        $delivered = $this->createOrder($buyer, $vendor, 'delivered');
        $pending = $this->createOrder($buyer, $vendor, 'confirmed');
        $otherOrder = $this->createOrder($otherBuyer, $vendor, 'delivered');
        $this->addDetail($delivered, $product, $variation);
        $this->addDetail($pending, $product, $variation);
        $this->addDetail($otherOrder, $product, $variation);

        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/v1/orders/{$delivered->id}/ratings", [
                'product_id' => $product->id,
                'rating' => 5,
                'feedback' => 'Great food',
            ])
            ->assertCreated()
            ->assertJsonPath('order_id', $delivered->id)
            ->assertJsonPath('product_id', $product->id)
            ->assertJsonPath('rating', 5)
            ->assertJsonPath('feedback', 'Great food');
        $this->assertSame(1, $product->fresh()->number_of_raters);
        $this->assertSame('100.00', $product->fresh()->percentage_of_rating);

        $this->assertDatabaseHas('um_ratings', [
            'user_id' => $buyer->id,
            'order_id' => $delivered->id,
            'product_id' => $product->id,
            'rating' => '5',
            'feedback' => 'Great food',
        ]);

        // Same buyer/order/product is rejected and keeps one row.
        $this->withToken($token)
            ->postJson("/api/v1/orders/{$delivered->id}/ratings", [
                'product_id' => $product->id,
                'rating' => 4,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id']);
        $this->assertDatabaseCount('um_ratings', 1);

        $invalidPayloads = [
            [['product_id' => $otherProduct->id, 'rating' => 5], 'product_id', $delivered->id, $buyer],
            [['product_id' => $product->id, 'rating' => 0], 'rating', $delivered->id, $buyer],
            [['product_id' => $product->id, 'rating' => 6], 'rating', $delivered->id, $buyer],
            [['product_id' => $product->id, 'rating' => 'five'], 'rating', $delivered->id, $buyer],
        ];

        foreach ($invalidPayloads as [$payload, $field, $orderId, $user]) {
            $this->withToken($user->createToken('test')->plainTextToken)
                ->postJson("/api/v1/orders/{$orderId}/ratings", $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }

        $this->withToken($token)
            ->postJson("/api/v1/orders/{$delivered->id}/ratings", ['product_id' => $product->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating']);

        // Orders that are not delivered reject ratings.
        $this->withToken($token)
            ->postJson("/api/v1/orders/{$pending->id}/ratings", [
                'product_id' => $product->id,
                'rating' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        // Another buyer's order is hidden, even when delivered with valid payload.
        $this->withToken($token)
            ->postJson("/api/v1/orders/{$otherOrder->id}/ratings", [
                'product_id' => $product->id,
                'rating' => 5,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('um_ratings', 1);
    }

    public function test_contact_validates_stores_message_and_is_throttled(): void
    {
        $this->postJson('/api/v1/contact', [
            'email' => 'buyer@example.com',
            'content' => 'Need help with my order.',
        ])->assertCreated()
            ->assertJsonPath('is_read', false);

        $this->assertDatabaseHas('cms_contact_us', [
            'email' => 'buyer@example.com',
            'mobile_no' => null,
            'content' => 'Need help with my order.',
            'is_read' => false,
        ]);

        $this->postJson('/api/v1/contact', [
            'mobile_no' => '0590000000',
            'content' => 'Call me.',
        ])->assertCreated();

        $this->assertDatabaseHas('cms_contact_us', [
            'email' => null,
            'mobile_no' => '0590000000',
            'content' => 'Call me.',
        ]);

        $this->postJson('/api/v1/contact', [
            'email' => 'not-an-email',
            'content' => 'x',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/contact', [
            'content' => 'x',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'mobile_no']);

        $this->postJson('/api/v1/contact', [
            'email' => 'buyer@example.com',
        ])->assertUnprocessable()->assertJsonValidationErrors(['content']);
    }

    public function test_contact_is_throttled(): void
    {
        // The route allows 5 writes per minute; the sixth is throttled.
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/contact', [
                'email' => "buyer{$i}@example.com",
                'content' => 'Message '.$i,
            ])->assertCreated();
        }

        $this->postJson('/api/v1/contact', [
            'email' => 'buyer@example.com',
            'content' => 'Too many.',
        ])->assertTooManyRequests();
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
            'idempotency_key' => 'feedback-'.uniqid(),
            'order_driver_reach_time' => null,
        ]);
    }

    private function addDetail(Order $order, $product, $variation): void
    {
        OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variation_id' => $variation->id,
            'quantity' => 1,
            'price' => 10.00,
            'total' => 10.00,
        ]);
    }
}
