<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class vendorSubVendorPanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    private int $activeStatusId;

    private int $inactiveStatusId;

    private int $restaurantTypeId;

    private int $groceryTypeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();

        $this->activeStatusId = $this->catalogLookupId('vn_vendors_status', 'active');
        $this->inactiveStatusId = $this->catalogLookupId('vn_vendors_status', 'inactive');
        $this->restaurantTypeId = $this->catalogLookupId('vn_types_of_vendors', 'restaurant');
        $this->groceryTypeId = $this->catalogLookupId('vn_types_of_vendors', 'grocery');
    }

    private function activeUser(string $role): User
    {
        $user = $this->createBuyer();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'Branch One',
            'description' => 'Branch description',
            'location' => ['lat' => 31.95, 'lng' => 35.91],
            'maximum_distance' => 6.5,
            'starting_time' => '08:00',
            'closing_time' => '22:00',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createBranch(Vendor $parent, User $owner, array $overrides = []): Vendor
    {
        return $this->createVendor($owner, array_merge([
            'company_name' => 'Catalog Branch',
            'parent_id' => $parent->id,
        ], $overrides));
    }

    public function test_guests_non_panel_roles_and_orphan_vendors_are_rejected(): void
    {
        $buyer = $this->activeUser('User');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $orphan = $this->activeUser('Vendor');

        $this->get(route('dash.branches.index'))->assertRedirect(route('login'));

        $this->actingAs($buyer, 'web')
            ->get(route('dash.branches.index'))
            ->assertForbidden();

        $this->actingAs($buyer, 'web')
            ->post(route('dash.branches.store'), $this->payload())
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->get(route('dash.branches.create'))
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->post(route('dash.branches.store'), $this->payload())
            ->assertForbidden();

        // Top-level vendors are not branches and must not be editable through the branch panel.
        $this->actingAs($owner, 'web')
            ->get(route('dash.branches.edit', $vendor))
            ->assertForbidden();

        $this->assertDatabaseCount('vn_vendors', 1);
    }

    public function test_admin_and_vendor_are_scoped_and_cross_vendor_writes_are_rejected(): void
    {
        $admin = $this->activeUser('Admin');
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Vendor A']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Vendor B']);
        $branchA = $this->createBranch($vendorA, $ownerA, ['company_name' => 'Branch A']);
        $branchB = $this->createBranch($vendorB, $ownerB, ['company_name' => 'Branch B']);
        $grandchild = $this->createBranch($branchA, $ownerA, ['company_name' => 'Grandchild A']);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.branches.index'))
            ->assertOk()
            ->assertSee('Branch A')
            ->assertDontSee('Branch B')
            ->assertDontSee('Grandchild A');

        $this->actingAs($admin, 'web')
            ->get(route('dash.branches.index'))
            ->assertOk()
            ->assertSee('Branch A')
            ->assertSee('Branch B');

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.branches.edit', $branchB))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.branches.update', $branchB), $this->payload([
                'company_name' => 'Tampered Branch B',
            ]))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.branches.destroy', $branchB))
            ->assertForbidden();

        // Grandchildren are not direct children and are out of vendor scope.
        $this->actingAs($ownerA, 'web')
            ->get(route('dash.branches.edit', $grandchild))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.branches.destroy', $grandchild))
            ->assertForbidden();

        $branchB->refresh();
        $this->assertSame('Branch B', $branchB->company_name);
        $this->assertSame($vendorB->id, (int) $branchB->parent_id);
        $this->assertNotSoftDeleted('vn_vendors', ['id' => $branchB->id]);
        $this->assertNotSoftDeleted('vn_vendors', ['id' => $grandchild->id]);
        $this->assertDatabaseHas('vn_vendors', ['id' => $branchA->id, 'parent_id' => $vendorA->id]);
    }

    public function test_vendor_manages_own_direct_branches_and_cannot_reparent_or_escalate_ownership(): void
    {
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Vendor A']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Vendor B']);
        $createUrl = route('dash.branches.create');

        // Invalid coordinates and negative distance are rejected before any write.
        $this->actingAs($ownerA, 'web')
            ->from($createUrl)
            ->post(route('dash.branches.store'), $this->payload([
                'location' => ['lat' => 91, 'lng' => 181],
                'maximum_distance' => -1,
            ]))
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors(['lat', 'lng', 'maximum_distance']);

        $this->assertDatabaseCount('vn_vendors', 2);

        // Spoofed ownership and approval-like fields must be ignored for vendor writes.
        $this->actingAs($ownerA, 'web')
            ->post(route('dash.branches.store'), $this->payload([
                'company_name' => 'Owned Branch',
                'parent_id' => $vendorB->id,
                'user_id' => $ownerB->id,
                'type_id' => $this->groceryTypeId,
                'status_id' => $this->inactiveStatusId,
            ]))
            ->assertRedirect(route('dash.branches.index'))
            ->assertSessionHas('status');

        $branch = Vendor::query()->where('company_name', 'Owned Branch')->firstOrFail();
        $this->assertSame($vendorA->id, (int) $branch->parent_id);
        $this->assertSame($ownerA->id, (int) $branch->user_id);
        $this->assertSame($this->restaurantTypeId, (int) $branch->type_id);
        $this->assertSame($this->activeStatusId, (int) $branch->status_id);
        $this->assertNull($branch->deactivated);
        $this->assertSame('08:00:00', $branch->starting_time);
        $this->assertSame('22:00:00', $branch->closing_time);
        $this->assertSame(['lat' => 31.95, 'lng' => 35.91], $branch->location);

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.branches.update', $branch), $this->payload([
                'company_name' => 'Updated Owned Branch',
                'location' => ['lat' => 32.1, 'lng' => 36.2],
                'maximum_distance' => 9,
                'starting_time' => '09:30',
                'closing_time' => '23:15',
                // Spoofed parent/owner/type/status must not move or escalate the branch.
                'parent_id' => $vendorB->id,
                'user_id' => $ownerB->id,
                'type_id' => $this->groceryTypeId,
                'status_id' => $this->inactiveStatusId,
            ]))
            ->assertRedirect(route('dash.branches.index'))
            ->assertSessionHas('status');

        $branch->refresh();
        $this->assertSame('Updated Owned Branch', $branch->company_name);
        $this->assertSame($vendorA->id, (int) $branch->parent_id);
        $this->assertSame($ownerA->id, (int) $branch->user_id);
        $this->assertSame($this->restaurantTypeId, (int) $branch->type_id);
        $this->assertSame($this->activeStatusId, (int) $branch->status_id);
        $this->assertSame(['lat' => 32.1, 'lng' => 36.2], $branch->location);
        $this->assertSame('09:30:00', $branch->starting_time);
        $this->assertSame('23:15:00', $branch->closing_time);
        $this->assertNotSoftDeleted('vn_vendors', ['id' => $branch->id]);

        $this->createBranch($vendorA, $ownerA, ['company_name' => 'Remaining branch']);
        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.branches.destroy', $branch))
            ->assertRedirect(route('dash.branches.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('vn_vendors', ['id' => $branch->id]);
        $this->assertNotSoftDeleted('vn_vendors', ['id' => $vendorB->id]);
    }

    public function test_admin_manages_all_branches_with_validation_cycle_guard_and_detach_on_delete(): void
    {
        $admin = $this->activeUser('Admin');
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $buyer = $this->activeUser('User');
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Admin Vendor A']);

        // Branches may only be linked to Vendor-role accounts.
        $this->actingAs($admin, 'web')
            ->from(route('dash.branches.create'))
            ->post(route('dash.branches.store'), $this->payload([
                'parent_id' => $vendorA->id,
                'user_id' => $buyer->id,
                'type_id' => $this->restaurantTypeId,
                'status_id' => $this->activeStatusId,
            ]))
            ->assertRedirect(route('dash.branches.create'))
            ->assertSessionHasErrors('user_id');

        $this->actingAs($admin, 'web')
            ->post(route('dash.branches.store'), $this->payload([
                'company_name' => 'Admin Branch',
                'parent_id' => $vendorA->id,
                'user_id' => $ownerB->id,
                'type_id' => $this->groceryTypeId,
                'status_id' => $this->inactiveStatusId,
            ]))
            ->assertRedirect(route('dash.branches.index'))
            ->assertSessionHas('status');

        $branch = Vendor::query()->where('company_name', 'Admin Branch')->firstOrFail();
        $this->assertSame($vendorA->id, (int) $branch->parent_id);
        $this->assertSame($ownerB->id, (int) $branch->user_id);
        $this->assertSame($this->groceryTypeId, (int) $branch->type_id);
        $this->assertSame($this->inactiveStatusId, (int) $branch->status_id);
        $this->assertNotNull($branch->deactivated);

        $child = $this->createBranch($branch, $ownerB, ['company_name' => 'Nested Child']);

        // Self and descendant parents are rejected to prevent hierarchy cycles.
        $this->actingAs($admin, 'web')
            ->from(route('dash.branches.edit', $branch))
            ->put(route('dash.branches.update', $branch), $this->payload([
                'company_name' => 'Admin Branch',
                'parent_id' => $child->id,
                'user_id' => $ownerB->id,
                'type_id' => $this->groceryTypeId,
                'status_id' => $this->inactiveStatusId,
            ]))
            ->assertRedirect(route('dash.branches.edit', $branch))
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($admin, 'web')
            ->from(route('dash.branches.edit', $branch))
            ->put(route('dash.branches.update', $branch), $this->payload([
                'company_name' => 'Admin Branch',
                'parent_id' => $branch->id,
                'user_id' => $ownerB->id,
                'type_id' => $this->groceryTypeId,
                'status_id' => $this->inactiveStatusId,
            ]))
            ->assertRedirect(route('dash.branches.edit', $branch))
            ->assertSessionHasErrors('parent_id');

        $this->assertSame($vendorA->id, (int) $branch->refresh()->parent_id);

        $this->actingAs($admin, 'web')
            ->put(route('dash.branches.update', $branch), $this->payload([
                'company_name' => 'Admin Branch Updated',
                'parent_id' => $vendorA->id,
                'user_id' => $ownerB->id,
                'type_id' => $this->groceryTypeId,
                'status_id' => $this->activeStatusId,
            ]))
            ->assertRedirect(route('dash.branches.index'));

        $branch->refresh();
        $this->assertSame('Admin Branch Updated', $branch->company_name);
        $this->assertSame($this->activeStatusId, (int) $branch->status_id);
        $this->assertNull($branch->deactivated);

        $this->createBranch($vendorA, $ownerA, ['company_name' => 'Remaining branch']);
        $this->actingAs($admin, 'web')
            ->delete(route('dash.branches.destroy', $branch))
            ->assertRedirect(route('dash.branches.index'));

        $this->assertSoftDeleted('vn_vendors', ['id' => $branch->id]);
        $this->assertNull($child->refresh()->parent_id);
        $this->assertNotSoftDeleted('vn_vendors', ['id' => $child->id]);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Visible Vendor']);
        $branch = $this->createBranch($vendor, $owner, ['company_name' => 'Visible Branch']);

        $this->actingAs($admin, 'web')
            ->get(route('dash.branches.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الفروع')
            ->assertSee('إضافة فرع')
            ->assertSee('Visible Branch')
            ->assertSee('Visible Vendor');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.branches.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Branches')
            ->assertSee('Add branch')
            ->assertSee('Visible Branch');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.branches.create'))
            ->assertOk()
            ->assertSee('إضافة فرع')
            ->assertSee('name="company_name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="parent_id"', false)
            ->assertSee('name="user_id"', false)
            ->assertSee('name="type_id"', false)
            ->assertSee('name="status_id"', false)
            ->assertSee('name="location[lat]"', false)
            ->assertSee('name="location[lng]"', false)
            ->assertSee('name="maximum_distance"', false)
            ->assertSee('name="starting_time"', false)
            ->assertSee('name="closing_time"', false);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.branches.create'))
            ->assertOk()
            ->assertSee('إضافة فرع')
            ->assertSee('name="company_name"', false)
            ->assertSee('name="location[lat]"', false)
            ->assertDontSee('name="parent_id"', false)
            ->assertDontSee('name="user_id"', false)
            ->assertDontSee('name="type_id"', false)
            ->assertDontSee('name="status_id"', false);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.branches.edit', $branch))
            ->assertOk()
            ->assertSee('Edit branch')
            ->assertSee('Visible Branch')
            ->assertSee('name="company_name"', false)
            ->assertDontSee('name="parent_id"', false)
            ->assertDontSee('name="user_id"', false);
    }

    public function test_workflow_primary_branch_is_unique_within_one_parent(): void
    {
        $owner = $this->activeUser('Vendor');
        $parent = $this->createVendor($owner);
        $this->actingAs($owner, 'web');
        foreach (['First branch', 'Second branch'] as $name) {
            $this->post(route('dash.branches.store'), $this->payload(['company_name' => $name, 'is_primary' => 1]))
                ->assertSessionHasNoErrors()->assertRedirect();
        }
        $primary = Vendor::where('parent_id', $parent->id)->where('is_primary', true)->sole();
        $this->assertSame('Second branch', $primary->company_name);
        $this->actingAs($this->activeUser('Admin'), 'web')->get(route('dash.vendors.index'))
            ->assertOk()->assertSee('<details', false)->assertSee('Second branch');
    }
}
