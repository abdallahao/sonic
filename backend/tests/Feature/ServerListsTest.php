<?php

namespace Tests\Feature;

use App\Http\Middleware\DashboardAccess;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class ServerListsTest extends TestCase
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

    public function test_dashboard_dispatches_a_write_only_once(): void
    {
        $calls = 0;
        $this->app['router']->post('/dashboard/test-write', function () use (&$calls) {
            $calls++;

            return response()->noContent();
        })->middleware(['web', DashboardAccess::class])->name('dash.products.testWrite');

        $this->actingAs($this->actor('Admin'), 'web')->post('/dashboard/test-write')->assertNoContent();
        $this->assertSame(1, $calls);
    }

    public function test_filters_apply_before_product_pages_and_never_expand_vendor_scope(): void
    {
        $owner = $this->actor('Vendor');
        $v = $this->createVendor($owner);
        $cat = $this->createCategory();
        for ($i = 0; $i < 12; $i++) {
            $this->createProduct($v, $cat, ['name' => "Matched $i"]);
        }
        $this->createProduct($this->createVendor(), $cat, ['name' => 'Matched Foreign']);
        $this->actingAs($owner, 'web')->get(route('dash.products.index', ['q' => 'Matched', 'page' => 2, 'per_page' => 10]))->assertOk()->assertSee('Matched 11')->assertDontSee('Matched Foreign')->assertDontSee('Matched 0')->assertSee('q=Matched', false);
        $this->get(route('dash.products.index', ['q' => 'missing']))->assertViewHas('products', fn ($p) => $p->total() === 0);
        $this->get(route('dash.products.index', ['per_page' => 5000]))->assertSessionHasErrors('per_page');
    }

    public function test_branch_tree_includes_children_beyond_current_page_and_filters_survive_edit(): void
    {
        $admin = $this->actor('Admin');
        $owner = $this->actor('Vendor');
        $v = $this->createVendor($owner, ['company_name' => 'North']);
        for ($i = 0; $i < 11; $i++) {
            $this->createVendor($owner, ['company_name' => "Branch $i", 'parent_id' => $v->id]);
        }
        $this->actingAs($admin, 'web')->get(route('dash.vendors.index', ['q' => 'North', 'per_page' => 10]))->assertOk()->assertSee('Branch 10')->assertViewHas('vendors', fn ($page) => $page->total() === 1);
        $cat = $this->createCategory(['name' => 'North category']);
        $url = route('dash.categories.index', ['q' => 'North']);
        $this->get($url)->assertOk();
        $this->put(route('dash.categories.update', $cat), $cat->only('name', 'description', 'status_id', 'vendor_type'))->assertSessionHasNoErrors()->assertRedirect($url);
    }
}
