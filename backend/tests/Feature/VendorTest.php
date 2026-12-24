<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\SonicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VendorTest extends TestCase
{
    use RefreshDatabase;

    private int $vendorTypeId;

    private int $vendorActiveId;

    private int $vendorInactiveId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SonicSeeder::class);

        $this->vendorTypeId = (int) DB::table('vn_types_of_vendors')->where('code', 'restaurant')->value('id');
        $this->vendorActiveId = (int) DB::table('vn_vendors_status')->where('code', 'active')->value('id');
        $this->vendorInactiveId = (int) DB::table('vn_vendors_status')->where('code', 'inactive')->value('id');
    }

    public function test_index_returns_only_active_vendors_and_active_types_with_public_fields(): void
    {
        $owner = User::factory()->create();
        $visible = $this->createVendor($owner, ['company_name' => 'Visible Vendor']);

        $this->createVendor($owner, [
            'company_name' => 'Inactive Status',
            'status_id' => $this->vendorInactiveId,
        ]);
        $this->createVendor($owner, ['company_name' => 'Deactivated', 'deactivated' => now()]);
        $this->createVendor($owner, ['company_name' => 'Deleted'])->delete();

        $inactiveTypeId = DB::table('vn_types_of_vendors')->insertGetId([
            'code' => 'inactive-type',
            'name' => 'Inactive Type',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->createVendor($owner, ['company_name' => 'Inactive Type', 'type_id' => $inactiveTypeId]);

        $response = $this->getJson('/api/v1/vendors')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('data.0.company_name', 'Visible Vendor')
            ->assertJsonPath('data.0.location.lat', 31.95);

        foreach (['user_id', 'status_id', 'parent_id', 'deactivated', 'deleted_at', 'created_at', 'updated_at'] as $private) {
            $response->assertJsonMissingPath('data.0.'.$private);
        }
    }

    public function test_index_searches_by_name_and_paginates(): void
    {
        $owner = User::factory()->create();
        $pizzaOne = $this->createVendor($owner, ['company_name' => 'Pizza One']);
        $this->createVendor($owner, ['company_name' => 'Pizza Two']);
        $this->createVendor($owner, ['company_name' => 'Burger Barn']);

        $this->getJson('/api/v1/vendors?name=Pizza&per_page=1&page=1')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('data.0.id', $pizzaOne->id);

        $this->getJson('/api/v1/vendors?name=Pizza&per_page=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.company_name', 'Pizza Two');

        $this->getJson('/api/v1/vendors?name=Burger')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.company_name', 'Burger Barn');
    }

    public function test_index_filters_nearby_within_maximum_distance_nearest_first(): void
    {
        $owner = User::factory()->create();
        // Origin 31.95, 35.91; each 0.01 degree of latitude is about 1.11 km.
        $origin = $this->createVendor($owner, ['company_name' => 'At Origin', 'location' => ['lat' => 31.95, 'lng' => 35.91]]);
        $oneKm = $this->createVendor($owner, ['company_name' => 'One Km', 'location' => ['lat' => 31.96, 'lng' => 35.91]]);
        $fourKm = $this->createVendor($owner, [
            'company_name' => 'Four Km',
            'location' => ['lat' => 31.99, 'lng' => 35.91],
            'maximum_distance' => 10,
        ]);
        $this->createVendor($owner, [
            'company_name' => 'Too Far',
            'location' => ['lat' => 32.15, 'lng' => 35.91],
            'maximum_distance' => 5,
        ]);

        $response = $this->getJson('/api/v1/vendors?lat=31.95&lng=35.91')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $origin->id)
            ->assertJsonPath('data.1.id', $oneKm->id)
            ->assertJsonPath('data.2.id', $fourKm->id)
            ->assertJsonPath('data.0.distance_km', 0)
            ->assertJsonPath('data.1.distance_km', 1.11)
            ->assertJsonPath('data.2.distance_km', 4.45);

        $this->getJson('/api/v1/vendors?lat=31.95&lng=35.91&per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $fourKm->id)
            ->assertJsonPath('total', 3);
    }

    public function test_index_rejects_unpaired_or_invalid_coordinates(): void
    {
        $this->getJson('/api/v1/vendors?lat=31.95')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lng']);

        $this->getJson('/api/v1/vendors?lng=35.91')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lat']);

        $this->getJson('/api/v1/vendors?lat=91&lng=35.91')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lat']);

        $this->getJson('/api/v1/vendors?lat=31.95&lng=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lng']);
    }

    public function test_show_returns_active_vendor_with_public_fields_and_hides_others(): void
    {
        $owner = User::factory()->create();
        $vendor = $this->createVendor($owner);

        $response = $this->getJson('/api/v1/vendors/'.$vendor->id)
            ->assertOk()
            ->assertJsonPath('id', $vendor->id)
            ->assertJsonPath('company_name', 'Test Vendor');

        foreach (['user_id', 'status_id', 'parent_id', 'deactivated', 'deleted_at'] as $private) {
            $response->assertJsonMissingPath($private);
        }

        $inactive = $this->createVendor($owner, ['status_id' => $this->vendorInactiveId]);
        $deactivated = $this->createVendor($owner, ['deactivated' => now()]);
        $inactiveTypeId = DB::table('vn_types_of_vendors')->insertGetId([
            'code' => 'inactive-type',
            'name' => 'Inactive Type',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $inactiveType = $this->createVendor($owner, ['type_id' => $inactiveTypeId]);
        $deleted = $this->createVendor($owner);
        $deleted->delete();

        $this->getJson('/api/v1/vendors/'.$inactive->id)->assertNotFound();
        $this->getJson('/api/v1/vendors/'.$deactivated->id)->assertNotFound();
        $this->getJson('/api/v1/vendors/'.$inactiveType->id)->assertNotFound();
        $this->getJson('/api/v1/vendors/'.$deleted->id)->assertNotFound();
        $this->getJson('/api/v1/vendors/999999')->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createVendor(User $user, array $overrides = []): Vendor
    {
        return Vendor::create(array_merge([
            'company_name' => 'Test Vendor',
            'description' => 'Test vendor description',
            'location' => ['lat' => 31.95, 'lng' => 35.91],
            'maximum_distance' => 5,
            'starting_time' => '08:00:00',
            'closing_time' => '22:00:00',
            'parent_id' => null,
            'user_id' => $user->id,
            'type_id' => $this->vendorTypeId,
            'status_id' => $this->vendorActiveId,
            'deactivated' => null,
        ], $overrides));
    }
}
