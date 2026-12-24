<?php

namespace Tests\Unit;

use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

final class CheckoutServiceTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalog();
    }

    public function test_empty_cart_cannot_reserve_an_idempotency_key(): void
    {
        $buyer = $this->createBuyer();
        try {
            app(CheckoutService::class)->checkout($buyer, 1, 'empty-cart');
            $this->fail('An empty cart must fail');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }
        $this->assertDatabaseMissing('pm_orders', ['buyer_id' => $buyer->id, 'idempotency_key' => 'empty-cart']);
    }
}
