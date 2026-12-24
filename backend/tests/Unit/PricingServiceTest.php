<?php

namespace Tests\Unit;

use App\Services\CartService;
use App\Services\PricingService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

final class PricingServiceTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalog();
    }

    public function test_decimal_totals_and_discount_rounding(): void
    {
        $buyer = $this->createBuyer();
        $variation = $this->createVariation($this->createProduct($this->createVendor()), ['price' => '0.29', 'quantity' => 3]);
        app(CartService::class)->addItem($buyer->id, $variation->id, 3);
        $quote = app(PricingService::class)->quote($buyer);
        $this->assertSame('0.87', $quote['subtotal']);
        $this->assertSame(1, Money::discount(5, '10.00'));
        $this->assertSame(5, Money::discount(5, '110'));
        $this->assertSame(0, Money::discount(5, '-1'));
        $this->assertSame(101, Money::cents('1.005'));
    }
}
