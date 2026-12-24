<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class StoreCategoriesTest extends TestCase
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

    public function test_store_and_public_lifecycle_and_workbook(): void
    {
        $a = $this->actor('Vendor');
        $v = $this->createVendor($a);
        $b = $this->actor('Vendor');
        $this->createVendor($b);
        $this->actingAs($a, 'web');
        $url = route('dash.storeCategories.store');
        foreach (['store', 'public'] as $scope) {
            $this->post($url, ['name' => 'Local'.$scope, 'scope' => $scope])->assertSessionHasNoErrors();
        }
        $private = Category::whereName('Localstore')->sole();
        $pending = Category::whereName('Localpublic')->sole();
        $this->assertEquals($v->id, $private->vendor_id);
        $this->get($url)->assertOk()->assertSee('Localstore');
        $this->get($url.'/template')->assertOk();
        $bytes = $this->get($url.'/export')->assertOk()->getContent();
        $this->assertStringStartsWith('PK', $bytes);
        $this->actingAs($b, 'web')->get($url)->assertDontSee('Localstore');
        $this->get(route('dash.products.create'))->assertDontSee('Localstore');
        $this->post(route('dash.products.store'), ['name' => 'X', 'description' => 'x', 'category_id' => $private->id, 'currency_id' => $this->catalogLookupId('core_currencies', 'ILS')])->assertSessionHasErrors('category_id');
        $this->post($url, ['file' => UploadedFile::fake()->createWithContent('categories.xlsx', $bytes)])->assertSessionHasNoErrors();
        $this->assertEquals(2, Category::whereName('Localstore')->count());
        $decision = route('dash.storeCategories.decide', $pending->id);
        $this->post($decision, ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($this->actor('Admin'), 'web')->post($decision, ['decision' => 'approve'])->assertRedirect();
        $this->assertNull($pending->refresh()->vendor_id);
        $this->post($decision, ['decision' => 'approve'])->assertNotFound();
    }
}
