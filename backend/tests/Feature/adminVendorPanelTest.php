<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class adminVendorPanelTest extends TestCase
{
    use RefreshDatabase;

    private int $restaurantTypeId;

    private int $groceryTypeId;

    private int $activeStatusId;

    private int $inactiveStatusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->restaurantTypeId = $this->typeId('restaurant');
        $this->groceryTypeId = $this->typeId('grocery');
        $this->activeStatusId = $this->statusId('active');
        $this->inactiveStatusId = $this->statusId('inactive');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function activeUser(string $role = 'Admin', array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => 'password123',
        ], $overrides));

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    private function typeId(string $code): int
    {
        return (int) DB::table('vn_types_of_vendors')->where('code', $code)->value('id');
    }

    private function statusId(string $code): int
    {
        return (int) DB::table('vn_vendors_status')->where('code', $code)->value('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(User $owner, array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'Panel Vendor',
            'description' => 'Panel vendor description',
            'type_id' => $this->restaurantTypeId,
            'status_id' => $this->activeStatusId,
            'parent_id' => null,
            'user_id' => $owner->id,
            'location' => ['lat' => 31.95, 'lng' => 35.91],
            'maximum_distance' => 5,
            'starting_time' => '08:00',
            'closing_time' => '22:00',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createVendor(User $owner, array $overrides = []): Vendor
    {
        return Vendor::create(array_merge([
            'company_name' => 'Existing Vendor',
            'description' => 'Existing vendor description',
            'location' => ['lat' => 31.95, 'lng' => 35.91],
            'maximum_distance' => 5,
            'starting_time' => '08:00:00',
            'closing_time' => '22:00:00',
            'parent_id' => null,
            'user_id' => $owner->id,
            'type_id' => $this->restaurantTypeId,
            'status_id' => $this->activeStatusId,
            'deactivated' => null,
        ], $overrides));
    }

    public function test_guests_and_vendor_role_are_rejected_from_vendor_routes(): void
    {
        $owner = $this->activeUser('Vendor', ['mobile_no' => '0599000200']);
        $vendor = $this->createVendor($owner);

        $this->get(route('dash.vendors.index'))->assertRedirect(route('login'));

        $this->actingAs($owner, 'web')
            ->get(route('dash.vendors.index'))
            ->assertForbidden();

        $this->actingAs($owner, 'web')
            ->get(route('dash.vendors.create'))
            ->assertForbidden();

        $this->actingAs($owner, 'web')
            ->post(route('dash.vendors.store'), $this->validPayload($owner))
            ->assertForbidden();

        $this->actingAs($owner, 'web')
            ->get(route('dash.vendors.edit', $vendor))
            ->assertForbidden();

        $this->actingAs($owner, 'web')
            ->put(route('dash.vendors.update', $vendor), $this->validPayload($owner))
            ->assertForbidden();

        $this->actingAs($owner, 'web')
            ->delete(route('dash.vendors.destroy', $vendor))
            ->assertForbidden();

        $this->assertDatabaseCount('vn_vendors', 1);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000210']);
        $owner = $this->activeUser('Vendor', [
            'full_name' => 'Vendor Account Owner',
            'mobile_no' => '0599000211',
        ]);
        $vendor = $this->createVendor($owner, ['company_name' => 'Visible Vendor']);

        $this->actingAs($admin, 'web')
            ->get(route('dash.vendors.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('المتاجر')
            ->assertSee('إضافة متجر')
            ->assertSee('Visible Vendor')
            ->assertSee('Vendor Account Owner');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.vendors.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Vendors')
            ->assertSee('Add vendor')
            ->assertSee('Visible Vendor');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.vendors.create'))
            ->assertOk()
            ->assertSee('إضافة متجر')
            ->assertSee('name="company_name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="user_id"', false)
            ->assertSee('name="type_id"', false)
            ->assertSee('name="status_id"', false)
            ->assertSee('name="parent_id"', false)
            ->assertSee('name="location[lat]"', false)
            ->assertSee('name="location[lng]"', false)
            ->assertSee('name="maximum_distance"', false)
            ->assertSee('name="starting_time"', false)
            ->assertSee('name="closing_time"', false)
            ->assertDontSee($owner->password, false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.vendors.edit', $vendor))
            ->assertOk()
            ->assertSee('Edit vendor')
            ->assertSee('Visible Vendor')
            ->assertSee('Vendor Account Owner')
            ->assertSee('name="parent_id"', false)
            ->assertDontSee($owner->password, false);
    }

    public function test_admin_creates_vendor_linked_to_vendor_role_account(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000220']);
        $owner = $this->activeUser('Vendor', ['mobile_no' => '0599000221']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.vendors.store'), $this->validPayload($owner, [
                'company_name' => 'Created Vendor',
                'maximum_distance' => 12.5,
            ]))
            ->assertRedirect(route('dash.vendors.index'))
            ->assertSessionHas('status');

        $vendor = Vendor::query()->where('company_name', 'Created Vendor')->firstOrFail();

        $this->assertSame('Panel vendor description', $vendor->description);
        $this->assertSame($this->restaurantTypeId, (int) $vendor->type_id);
        $this->assertSame($this->inactiveStatusId, (int) $vendor->status_id);
        $this->assertNotNull($vendor->deactivated);
        $this->put(route('dash.vendors.update', $vendor), $this->validPayload($owner))->assertSessionHasErrors('status_id');
        $this->createVendor($owner, ['parent_id' => $vendor->id, 'company_name' => 'Active branch']);
        $this->put(route('dash.vendors.update', $vendor), $this->validPayload($owner, ['company_name' => 'Created Vendor', 'maximum_distance' => 12.5]))->assertSessionHasNoErrors();
        $vendor->refresh();
        $this->assertSame($this->activeStatusId, (int) $vendor->status_id);
        $this->assertSame($owner->id, (int) $vendor->user_id);
        $this->assertNull($vendor->parent_id);
        $this->assertSame(['lat' => 31.95, 'lng' => 35.91], $vendor->location);
        $this->assertSame(12.5, (float) $vendor->maximum_distance);
        $this->assertSame('08:00:00', $vendor->starting_time);
        $this->assertSame('22:00:00', $vendor->closing_time);
        $this->assertNull($vendor->deactivated);
    }

    public function test_admin_updates_vendor_and_rejects_parent_cycles_and_bad_coordinates(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000230']);
        $owner = $this->activeUser('Vendor', ['mobile_no' => '0599000231']);
        $parent = $this->createVendor($owner, ['company_name' => 'Parent Vendor']);
        $child = $this->createVendor($owner, [
            'company_name' => 'Child Vendor',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($admin, 'web')
            ->from(route('dash.vendors.edit', $parent))
            ->put(route('dash.vendors.update', $parent), $this->validPayload($owner, [
                'company_name' => 'Parent Vendor',
                'parent_id' => $child->id,
            ]))
            ->assertRedirect(route('dash.vendors.edit', $parent))
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($admin, 'web')
            ->from(route('dash.vendors.edit', $parent))
            ->put(route('dash.vendors.update', $parent), $this->validPayload($owner, [
                'company_name' => 'Parent Vendor',
                'parent_id' => $parent->id,
            ]))
            ->assertRedirect(route('dash.vendors.edit', $parent))
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($admin, 'web')
            ->from(route('dash.vendors.edit', $child))
            ->put(route('dash.vendors.update', $child), $this->validPayload($owner, [
                'company_name' => 'Child Vendor',
                'lat' => 91,
                'lng' => 181,
            ]))
            ->assertRedirect(route('dash.vendors.edit', $child))
            ->assertSessionHasErrors(['lat', 'lng']);

        $this->assertNull($parent->refresh()->parent_id);
        $this->assertSame($parent->id, (int) $child->refresh()->parent_id);

        $this->actingAs($admin, 'web')
            ->put(route('dash.vendors.update', $parent), $this->validPayload($owner, [
                'company_name' => 'Updated Vendor',
                'type_id' => $this->groceryTypeId,
                'status_id' => $this->inactiveStatusId,
                'parent_id' => null,
                'lat' => 32.5,
                'lng' => 36.2,
                'maximum_distance' => 9.75,
                'starting_time' => '09:30',
                'closing_time' => '23:15',
            ]))
            ->assertRedirect(route('dash.vendors.index'))
            ->assertSessionHas('status');

        $parent->refresh();
        $this->assertSame('Updated Vendor', $parent->company_name);
        $this->assertSame($this->groceryTypeId, (int) $parent->type_id);
        $this->assertSame($this->inactiveStatusId, (int) $parent->status_id);
        $this->assertSame(['lat' => 32.5, 'lng' => 36.2], $parent->location);
        $this->assertSame(9.75, (float) $parent->maximum_distance);
        $this->assertSame('09:30:00', $parent->starting_time);
        $this->assertSame('23:15:00', $parent->closing_time);
        $this->assertNotNull($parent->deactivated);

        $this->actingAs($admin, 'web')
            ->put(route('dash.vendors.update', $parent), $this->validPayload($owner, [
                'company_name' => 'Updated Vendor',
                'status_id' => $this->activeStatusId,
            ]))
            ->assertRedirect(route('dash.vendors.index'));

        $this->assertNull($parent->refresh()->deactivated);
    }

    public function test_non_vendor_role_account_cannot_be_linked_on_create_or_update(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000240']);
        $vendorOwner = $this->activeUser('Vendor', ['mobile_no' => '0599000241']);
        $regularUser = $this->activeUser('User', ['mobile_no' => '0599000242']);
        $vendor = $this->createVendor($vendorOwner, ['company_name' => 'Kept Vendor']);

        $this->actingAs($admin, 'web')
            ->from(route('dash.vendors.create'))
            ->post(route('dash.vendors.store'), $this->validPayload($regularUser, [
                'company_name' => 'Rejected Vendor',
            ]))
            ->assertRedirect(route('dash.vendors.create'))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('vn_vendors', ['company_name' => 'Rejected Vendor']);

        $this->actingAs($admin, 'web')
            ->from(route('dash.vendors.edit', $vendor))
            ->put(route('dash.vendors.update', $vendor), $this->validPayload($regularUser, [
                'company_name' => 'Kept Vendor',
            ]))
            ->assertRedirect(route('dash.vendors.edit', $vendor))
            ->assertSessionHasErrors('user_id');

        $this->assertSame($vendorOwner->id, (int) $vendor->refresh()->user_id);
    }

    public function test_admin_deletes_vendor_and_detaches_branches(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000250']);
        $owner = $this->activeUser('Vendor', ['mobile_no' => '0599000251']);
        $parent = $this->createVendor($owner, ['company_name' => 'Deleted Parent']);
        $child = $this->createVendor($owner, [
            'company_name' => 'Remaining Child',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.vendors.destroy', $parent))
            ->assertRedirect(route('dash.vendors.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('vn_vendors', ['id' => $parent->id]);
        $this->assertNull($child->refresh()->parent_id);
        $this->assertNotSoftDeleted('vn_vendors', ['id' => $child->id]);

        $this->actingAs($admin, 'web')
            ->get(route('dash.vendors.index'))
            ->assertOk()
            ->assertDontSee('Deleted Parent')
            ->assertSee('Remaining Child');
    }

    public function test_workflow_prefix_is_normalized_unique_and_migration_is_guarded(): void
    {
        $migration = require database_path('migrations/2026_12_21_000001_add_vendor_prefix_and_primary_branch.php');
        $this->assertTrue(Schema::hasColumns('vn_vendors', ['product_code_prefix', 'is_primary']));
        $migration->up();
        $this->actingAs($this->activeUser(), 'web');
        $owner = $this->activeUser('Vendor');
        $this->post(route('dash.vendors.store'), $this->validPayload($owner, ['product_code_prefix' => 'mzaj']))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('vn_vendors', ['user_id' => $owner->id, 'product_code_prefix' => 'MZAJ', 'is_primary' => false]);
        $other = $this->activeUser('Vendor');
        foreach (['MZAJ', 'M12A', 'ABCDZ'] as $prefix) {
            $this->post(route('dash.vendors.store'), $this->validPayload($other, ['product_code_prefix' => $prefix]))
                ->assertSessionHasErrors('product_code_prefix');
        }
    }
}
