<?php

namespace Tests\Unit;

use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

final class CartServiceTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalog();
    }

    public function test_merge_is_atomic_with_a_missing_second_variation(): void
    {
        $buyer = $this->createBuyer();
        $variation = $this->createVariation($this->createProduct($this->createVendor()));
        $service = app(CartService::class);
        try {
            $service->merge($buyer->id, [
                ['variation_id' => $variation->id, 'quantity' => 1],
                ['variation_id' => $variation->id + 1, 'quantity' => 1],
            ]);
            $this->fail('An unknown variation must abort the merge');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('variation_id', $e->errors());
        }
        $this->assertSame([], $service->getCart($buyer->id)['items']);
        $this->assertDatabaseCount('pm_carts', 0);
    }
}
