<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class AddressesTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Home',
            'details' => 'Main street, building 5',
            'mobile_no' => '0591234567',
            'location' => ['lat' => 31.9539, 'lng' => 35.9106],
        ], $overrides);
    }

    public function test_address_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/addresses')->assertUnauthorized();
        $this->postJson('/api/v1/addresses', $this->payload())->assertUnauthorized();
        $this->getJson('/api/v1/addresses/1')->assertUnauthorized();
        $this->patchJson('/api/v1/addresses/1', ['name' => 'Work'])->assertUnauthorized();
        $this->deleteJson('/api/v1/addresses/1')->assertUnauthorized();
    }

    public function test_buyer_can_crud_own_addresses_with_soft_delete(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $token = $buyer->createToken('test')->plainTextToken;

        $id = $this->withToken($token)
            ->postJson('/api/v1/addresses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('name', 'Home')
            ->assertJsonPath('location.lat', 31.9539)
            ->assertJsonPath('location.lng', 35.9106)
            ->json('id');

        $this->assertDatabaseHas('um_address_books', [
            'id' => $id,
            'user_id' => $buyer->id,
            'name' => 'Home',
        ]);
        $this->assertDatabaseMissing('um_address_books', ['user_id' => $otherBuyer->id]);

        $this->withToken($token)
            ->getJson('/api/v1/addresses')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $id);

        $this->withToken($token)
            ->getJson("/api/v1/addresses/{$id}")
            ->assertOk()
            ->assertJsonPath('id', $id);

        $this->withToken($token)
            ->patchJson("/api/v1/addresses/{$id}", [
                'name' => 'Work',
                'location' => ['lat' => 32.2211, 'lng' => 35.2544],
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Work')
            ->assertJsonPath('location.lat', 32.2211)
            ->assertJsonPath('location.lng', 35.2544);

        $this->assertDatabaseHas('um_address_books', [
            'id' => $id,
            'name' => 'Work',
        ]);

        $this->withToken($token)
            ->deleteJson("/api/v1/addresses/{$id}")
            ->assertNoContent();

        $this->assertSoftDeleted('um_address_books', ['id' => $id]);

        $this->withToken($token)
            ->getJson('/api/v1/addresses')
            ->assertOk()
            ->assertJsonCount(0);

        $this->withToken($token)
            ->getJson("/api/v1/addresses/{$id}")
            ->assertNotFound();

        $this->withToken($token)
            ->deleteJson("/api/v1/addresses/{$id}")
            ->assertNotFound();
    }

    public function test_buyer_cannot_access_another_buyers_address(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $token = $buyer->createToken('test')->plainTextToken;
        $otherToken = $otherBuyer->createToken('test')->plainTextToken;

        $id = $this->withToken($token)
            ->postJson('/api/v1/addresses', $this->payload())
            ->assertCreated()
            ->json('id');

        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)
            ->getJson('/api/v1/addresses')
            ->assertOk()
            ->assertJsonCount(0);

        $this->withToken($otherToken)
            ->getJson("/api/v1/addresses/{$id}")
            ->assertNotFound();

        $this->withToken($otherToken)
            ->patchJson("/api/v1/addresses/{$id}", ['name' => 'Hijacked'])
            ->assertNotFound();

        $this->withToken($otherToken)
            ->deleteJson("/api/v1/addresses/{$id}")
            ->assertNotFound();

        $this->assertDatabaseHas('um_address_books', [
            'id' => $id,
            'name' => 'Home',
            'deleted_at' => null,
        ]);
    }

    public function test_invalid_payload_and_user_id_injection_are_rejected(): void
    {
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer();
        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/addresses', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'details', 'mobile_no', 'location']);

        foreach ([
            [['location' => ['lat' => 91, 'lng' => 35.91]], 'location.lat'],
            [['location' => ['lat' => -91, 'lng' => 35.91]], 'location.lat'],
            [['location' => ['lat' => 31.95, 'lng' => 181]], 'location.lng'],
            [['location' => ['lat' => 31.95, 'lng' => -181]], 'location.lng'],
            [['location' => ['lat' => 'abc', 'lng' => 35.91]], 'location.lat'],
            [['location' => ['lat' => 31.95]], 'location.lng'],
            [['location' => 'invalid'], 'location'],
        ] as [$badLocation, $errorKey]) {
            $this->withToken($token)
                ->postJson('/api/v1/addresses', $this->payload($badLocation))
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$errorKey]);
        }

        // user_id from the payload is rejected rather than trusted.
        $this->withToken($token)
            ->postJson('/api/v1/addresses', $this->payload(['user_id' => $otherBuyer->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);

        $this->assertDatabaseCount('um_address_books', 0);

        $id = $this->withToken($token)
            ->postJson('/api/v1/addresses', $this->payload())
            ->assertCreated()
            ->json('id');

        $this->withToken($token)
            ->patchJson("/api/v1/addresses/{$id}", [
                'user_id' => $otherBuyer->id,
                'name' => 'Changed',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);

        $this->withToken($token)
            ->patchJson("/api/v1/addresses/{$id}", [
                'location' => ['lat' => 100, 'lng' => 35.91],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['location.lat']);

        $this->assertDatabaseHas('um_address_books', [
            'id' => $id,
            'user_id' => $buyer->id,
            'name' => 'Home',
        ]);
    }
}
