<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class VendorStaffTest extends TestCase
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

    public function test_staff_is_scoped_and_live_record_survives_until_both_reviews(): void
    {
        $admin = $this->actor('Admin');
        $owner = $this->actor('Vendor');
        $v = $this->createVendor($owner);
        $other = $this->actor('Vendor');
        $foreign = $this->createVendor($other);
        $p = $this->createProduct($v);
        $this->actingAs($admin, 'web')->post(route('dash.users.store'), ['role' => 'VendorStaff', 'staff_vendor_id' => $v->id, 'full_name' => 'Entry', 'mobile_no' => '0591000043', 'password' => 'test-staff-123', 'password_confirmation' => 'test-staff-123', 'status_id' => $this->catalogLookupId('um_users_status', 'active')])->assertSessionHasNoErrors();
        $staff = User::whereMobileNo('0591000043')->sole();
        $url = route('dash.drafts.index');
        $this->actingAs($staff, 'web')->get(route('dashboard'))->assertRedirect($url);
        $this->get($url)->assertOk();
        $this->get(route('dash.orders.index'))->assertForbidden();
        $this->delete(route('dash.products.destroy', $p))->assertForbidden();
        $data = ['kind' => 'product', 'name' => 'Changed', 'description' => 'Draft', 'currency_id' => $p->currency_id, 'category_id' => $p->category_id];
        $this->post($url, $data + ['price' => 10])->assertSessionHasErrors('price');
        $this->post($url, $data + ['product_id' => $this->createProduct($foreign)->id])->assertNotFound();
        $this->post($url, $data + ['product_id' => $p->id])->assertSessionHasNoErrors();
        $id = DB::table('vendor_drafts')->sole()->id;
        $decision = $url.'/'.$id;
        $this->post($decision, ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($admin, 'web')->post($decision, ['decision' => 'approve'])->assertNotFound();
        $this->actingAs($other, 'web')->post($decision, ['decision' => 'approve'])->assertNotFound();
        $this->actingAs($owner, 'web')->get($url)->assertOk()->assertSee('Changed');
        $this->post($decision, ['decision' => 'approve'])->assertRedirect();
        $this->assertNotSame('Changed', $p->refresh()->name);
        $this->actingAs($admin, 'web')->post($decision, ['decision' => 'approve'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Changed', $p->refresh()->name);
        $this->post($decision, ['decision' => 'approve'])->assertNotFound();
    }

    public function test_staff_new_product_pricing_by_owner_only(): void
    {
        $staff = $this->actor('VendorStaff');
        $owner = $this->actor('Vendor');
        $v = $this->createVendor($owner);
        $staff->forceFill(['staff_vendor_id' => $v->id])->save();
        $url = route('dash.drafts.index');
        $this->actingAs($staff, 'web')->post($url, ['kind' => 'product', 'name' => 'New draft', 'description' => 'New', 'currency_id' => $this->catalogLookupId('core_currencies', 'ILS'), 'category_id' => $this->createCategory()->id])->assertSessionHasNoErrors();
        $decision = $url.'/'.DB::table('vendor_drafts')->sole()->id;
        $this->actingAs($owner, 'web')->post($decision, ['decision' => 'approve'])->assertSessionHasErrors('initial_price');
        $this->post($decision, ['decision' => 'approve', 'initial_price' => '5.25', 'initial_stock' => 9])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pm_products', 0);
        $this->actingAs($this->actor('Admin'), 'web')->post($decision, ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('5.25', Product::whereName('New draft')->sole()->variations()->sole()->price);
    }

    public function test_staff_excel_and_private_category_need_review(): void
    {
        $staff = $this->actor('VendorStaff');
        $owner = $this->actor('Vendor');
        $v = $this->createVendor($owner);
        $staff->forceFill(['staff_vendor_id' => $v->id])->save();
        $url = route('dash.drafts.index');
        $this->actingAs($staff, 'web')->get($url.'/template')->assertOk();
        $this->post($url, ['kind' => 'category', 'name' => 'Juices', 'description' => 'Fresh'])->assertSessionHasNoErrors();
        $decision = $url.'/'.DB::table('vendor_drafts')->sole()->id;
        $this->actingAs($owner, 'web')->post($decision, ['decision' => 'approve'])->assertRedirect();
        $this->assertDatabaseMissing('pm_categories', ['name' => 'Juices']);
        $this->actingAs($this->actor('Admin'), 'web')->get($url)->assertOk()->assertSee('Juices');
        $this->post($decision, ['decision' => 'approve'])->assertRedirect();
        $this->assertDatabaseHas('pm_categories', ['name' => 'Juices', 'vendor_id' => $v->id]);
    }
}
