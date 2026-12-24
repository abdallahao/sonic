<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class BranchGuardTest extends TestCase
{
    use BuildsCatalog,RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalog();
    }

    private function actor(string $role): User
    {
        $u = $this->createBuyer();
        $u->assignRole($role);

        return $u;
    }

    public function test_only_active_branch_is_primary_and_protected(): void
    {
        $owner = $this->actor('Vendor');
        $v = $this->createVendor($owner);
        $this->actingAs($owner, 'web')->post(route('dash.branches.store'), ['company_name' => 'First', 'description' => 'Test', 'location' => ['lat' => 31, 'lng' => 35], 'maximum_distance' => 5, 'starting_time' => '08:00', 'closing_time' => '22:00'])->assertSessionHasNoErrors();
        $branch = Vendor::whereParentId($v->id)->sole();
        $this->assertTrue($branch->is_primary);
        $this->delete(route('dash.branches.destroy', $branch))->assertSessionHasErrors('status_id');
        $this->actingAs($this->actor('Admin'), 'web')->delete(route('dash.vendors.destroy', $branch))->assertSessionHasErrors('status_id');
        $this->assertNotSoftDeleted($branch);
    }
}
