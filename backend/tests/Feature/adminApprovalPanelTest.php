<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class adminApprovalPanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    private int $pendingId;

    private int $approvedId;

    private int $rejectedId;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();

        $this->pendingId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'pending');
        $this->approvedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved');
        $this->rejectedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'rejected');
    }

    private function activeUser(string $role): User
    {
        $user = $this->createBuyer();
        $user->assignRole($role);

        return $user;
    }

    private function tableForType(string $type): string
    {
        return match ($type) {
            'products' => 'pm_products',
            'coupons' => 'vn_coupons',
            'offers' => 'vn_offers',
            'ads' => 'core_ads',
        };
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createItem(string $type, Vendor $vendor, array $overrides = []): int
    {
        $now = now();
        $seq = ++$this->sequence;

        if ($type === 'products') {
            return $this->createProduct($vendor, array_merge([
                'product_code' => 'PRD-'.$seq,
                'name' => 'Product '.$seq,
                'description' => 'Product description',
                'admin_status' => $this->pendingId,
            ], $overrides))->id;
        }

        if ($type === 'ads') {
            return (int) DB::table('core_ads')->insertGetId(array_merge([
                'vendor_id' => $vendor->id,
                'name' => 'Ad '.$seq,
                'description' => 'Ad description',
                'starting_date' => $now->copy()->addDays(1)->toDateString(),
                'ended_date' => $now->copy()->addDays(10)->toDateString(),
                'status' => true,
                'admin_status' => $this->pendingId,
                'created_at' => $now,
                'updated_at' => $now,
            ], $overrides));
        }

        $table = $this->tableForType($type);

        return (int) DB::table($table)->insertGetId(array_merge([
            'code' => strtoupper(substr($type, 0, 3)).'-'.$seq,
            'name' => ucfirst(rtrim($type, 's')).' '.$seq,
            'description' => ucfirst(rtrim($type, 's')).' description',
            'vendor_id' => $vendor->id,
            'status' => true,
            'admin_status' => $this->pendingId,
            'amount' => 10,
            'value' => 10.00,
            'minimum_total' => 5.00,
            'starting_date' => $now->copy()->addDays(1)->toDateString(),
            'ended_date' => $now->copy()->addDays(10)->toDateString(),
            'type_id' => $this->catalogLookupId('vn_coupons_types', 'percentage'),
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_approval_routes(): void
    {
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Guarded Vendor']);
        $productId = $this->createItem('products', $vendor, ['name' => 'Guarded Product']);

        $indexUrl = route('dash.approvals.index');
        $editUrl = route('dash.approvals.edit', ['type' => 'products', 'approval' => $productId]);
        $updateUrl = route('dash.approvals.update', ['type' => 'products', 'approval' => $productId]);

        $this->get($indexUrl)->assertRedirect(route('login'));
        $this->get($editUrl)->assertRedirect(route('login'));
        $this->put($updateUrl, ['decision' => 'approve'])->assertRedirect(route('login'));

        $buyer = $this->activeUser('User');

        foreach ([$owner, $buyer] as $user) {
            $this->actingAs($user, 'web')->get($indexUrl)->assertForbidden();
            $this->actingAs($user, 'web')->get($editUrl)->assertForbidden();
            $this->actingAs($user, 'web')->put($updateUrl, ['decision' => 'approve'])->assertForbidden();
            $this->actingAs($user, 'web')->post($updateUrl, ['decision' => 'reject'])->assertForbidden();
        }

        $this->assertDatabaseHas('pm_products', [
            'id' => $productId,
            'admin_status' => $this->pendingId,
            'deleted_at' => null,
        ]);
    }

    public function test_index_is_bilingual_and_lists_only_pending_non_deleted_items(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Pending Vendor Co']);

        $pendingNames = [];
        $hiddenNames = [];

        foreach (['products', 'coupons', 'offers', 'ads'] as $type) {
            $label = ucfirst($type);

            $pendingNames[] = "Pending {$label} Item";
            $this->createItem($type, $vendor, [
                'name' => "Pending {$label} Item",
                'admin_status' => $this->pendingId,
            ]);

            foreach (['Approved' => $this->approvedId, 'Rejected' => $this->rejectedId] as $prefix => $statusId) {
                $hiddenNames[] = "{$prefix} {$label} Item";
                $this->createItem($type, $vendor, [
                    'name' => "{$prefix} {$label} Item",
                    'admin_status' => $statusId,
                ]);
            }

            if ($type !== 'ads') {
                $hiddenNames[] = "Deleted {$label} Item";
                $deletedId = $this->createItem($type, $vendor, [
                    'name' => "Deleted {$label} Item",
                    'admin_status' => $this->pendingId,
                ]);
                DB::table($this->tableForType($type))->where('id', $deletedId)->update(['deleted_at' => now()]);
            }
        }

        $arResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.approvals.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الموافقات')
            ->assertSee('Pending Vendor Co');

        foreach ($pendingNames as $name) {
            $arResponse->assertSee($name);
        }

        foreach ($hiddenNames as $name) {
            $arResponse->assertDontSee($name);
        }

        $enResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.approvals.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Approvals')
            ->assertSee('Pending Vendor Co');

        foreach ($pendingNames as $name) {
            $enResponse->assertSee($name);
        }

        foreach ($hiddenNames as $name) {
            $enResponse->assertDontSee($name);
        }
    }

    public function test_edit_form_is_bilingual_and_shows_details_and_decision_field(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Review Vendor Co']);
        $productId = $this->createItem('products', $vendor, [
            'name' => 'Reviewable Product',
            'product_code' => 'RVW-100',
        ]);

        $editUrl = route('dash.approvals.edit', ['type' => 'products', 'approval' => $productId]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get($editUrl)
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('مراجعة الموافقة')
            ->assertSee('Reviewable Product')
            ->assertSee('RVW-100')
            ->assertSee('Review Vendor Co')
            ->assertSee('name="decision"', false)
            ->assertSee('قيد المراجعة');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get($editUrl)
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Review approval')
            ->assertSee('Reviewable Product')
            ->assertSee('RVW-100')
            ->assertSee('Review Vendor Co')
            ->assertSee('name="decision"', false)
            ->assertSee('Pending');
    }

    public function test_admin_approves_and_rejects_each_approval_type(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Decision Vendor']);
        $resolvedNames = [];

        foreach (['products', 'coupons', 'offers', 'ads'] as $type) {
            $label = ucfirst($type);
            $table = $this->tableForType($type);

            $approveId = $this->createItem($type, $vendor, [
                'name' => "Approve {$label} Item",
                'admin_status' => $this->pendingId,
            ]);
            $resolvedNames[] = "Approve {$label} Item";

            $this->actingAs($admin, 'web')
                ->put(route('dash.approvals.update', ['type' => $type, 'approval' => $approveId]), [
                    'decision' => 'approve',
                ])
                ->assertRedirect(route('dash.approvals.index'))
                ->assertSessionHas('status');
            $this->assertDatabaseHas($table, [
                'id' => $approveId,
                'admin_status' => $this->approvedId,
            ]);

            $rejectId = $this->createItem($type, $vendor, [
                'name' => "Reject {$label} Item",
                'admin_status' => $this->pendingId,
            ]);
            $resolvedNames[] = "Reject {$label} Item";

            $this->actingAs($admin, 'web')
                ->put(route('dash.approvals.update', ['type' => $type, 'approval' => $rejectId]), [
                    'decision' => 'reject',
                ])
                ->assertRedirect(route('dash.approvals.index'))
                ->assertSessionHas('status');
            $this->assertDatabaseHas($table, [
                'id' => $rejectId,
                'admin_status' => $this->rejectedId,
            ]);
        }

        $indexResponse = $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.approvals.index'))
            ->assertOk();

        foreach ($resolvedNames as $name) {
            $indexResponse->assertDontSee($name);
        }
    }

    public function test_type_aliases_and_decision_aliases_resolve(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Alias Vendor']);

        $cases = [
            ['product', 'products', 'pm_products', 'approved', $this->approvedId],
            ['pm_products', 'products', 'pm_products', 'rejected', $this->rejectedId],
            ['coupon', 'coupons', 'vn_coupons', 'approved', $this->approvedId],
            ['vn_coupons', 'coupons', 'vn_coupons', 'rejected', $this->rejectedId],
            ['offer', 'offers', 'vn_offers', 'approved', $this->approvedId],
            ['vn_offers', 'offers', 'vn_offers', 'rejected', $this->rejectedId],
            ['ad', 'ads', 'core_ads', 'approved', $this->approvedId],
            ['core_ads', 'ads', 'core_ads', 'rejected', $this->rejectedId],
        ];

        foreach ($cases as $index => [$alias, $baseType, $table, $decision, $expectedStatus]) {
            $id = $this->createItem($baseType, $vendor, [
                'name' => "Alias Item {$index}",
                'admin_status' => $this->pendingId,
            ]);

            $this->actingAs($admin, 'web')
                ->put(route('dash.approvals.update', ['type' => $alias, 'approval' => $id]), [
                    'decision' => $decision,
                ])
                ->assertRedirect(route('dash.approvals.index'))
                ->assertSessionHas('status');

            $this->assertDatabaseHas($table, [
                'id' => $id,
                'admin_status' => $expectedStatus,
            ]);
        }
    }

    public function test_invalid_decisions_and_invalid_route_parameters_are_rejected(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Validation Vendor']);
        $productId = $this->createItem('products', $vendor, ['name' => 'Validation Product']);
        $couponId = $this->createItem('coupons', $vendor, ['name' => 'Deleted Validation Coupon']);
        DB::table('vn_coupons')->where('id', $couponId)->update(['deleted_at' => now()]);

        $editUrl = route('dash.approvals.edit', ['type' => 'products', 'approval' => $productId]);
        $updateUrl = route('dash.approvals.update', ['type' => 'products', 'approval' => $productId]);

        foreach (['maybe', 'pending', ''] as $decision) {
            $this->actingAs($admin, 'web')
                ->from($editUrl)
                ->put($updateUrl, ['decision' => $decision])
                ->assertRedirect($editUrl)
                ->assertSessionHasErrors('decision');
        }

        $this->assertDatabaseHas('pm_products', [
            'id' => $productId,
            'admin_status' => $this->pendingId,
        ]);

        $invalidEdits = [
            route('dash.approvals.edit', ['type' => 'users', 'approval' => $productId]),
            route('dash.approvals.edit', ['type' => 'products', 'approval' => 'abc']),
            route('dash.approvals.edit', ['type' => 'products', 'approval' => 999999]),
            route('dash.approvals.edit', ['type' => 'coupons', 'approval' => $couponId]),
        ];

        foreach ($invalidEdits as $url) {
            $this->actingAs($admin, 'web')->get($url)->assertNotFound();
        }

        $invalidUpdates = [
            route('dash.approvals.update', ['type' => 'users', 'approval' => $productId]),
            route('dash.approvals.update', ['type' => 'products', 'approval' => 'abc']),
            route('dash.approvals.update', ['type' => 'products', 'approval' => 999999]),
            route('dash.approvals.update', ['type' => 'coupons', 'approval' => $couponId]),
        ];

        foreach ($invalidUpdates as $url) {
            $this->actingAs($admin, 'web')
                ->put($url, ['decision' => 'approve'])
                ->assertNotFound();
        }

        $this->assertDatabaseHas('pm_products', [
            'id' => $productId,
            'admin_status' => $this->pendingId,
        ]);
    }

    public function test_workflow_bulk_decisions_validate_every_item_and_roll_back_stale_selections(): void
    {
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $id = $this->createItem('products', $vendor);
        $ad = $this->createItem('ads', $vendor);
        $url = route('dash.approvals.bulk');
        $data = ['decision' => 'approve', 'items' => ["ads:$ad", "products:$id"]];
        $this->actingAs($owner, 'web')->post($url, $data)->assertForbidden();
        $this->actingAs($this->activeUser('Admin'), 'web');
        $this->get(route('dash.approvals.index'))->assertOk()->assertSee('form="bulk-approvals"', false);
        foreach (['users:1', 'products:0', 'products:1:2', 'products:-2', 'ads:abc', 'ads:99999999999999999999', "ads:$ad"] as $bad) {
            $this->post($url, ['decision' => 'approve', 'items' => ["ads:$ad", $bad]])->assertSessionHasErrors('items.1');
        }
        $this->post($url, ['decision' => 'reject', 'items' => ["ads:$ad", 'products:99999999']])->assertSessionHasErrors('items');
        $this->assertDatabaseHas('core_ads', ['id' => $ad, 'admin_status' => $this->pendingId]);
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('dash.approvals.index'));
        $this->post($url, array_replace($data, ['decision' => 'rejected']))->assertSessionHasErrors('items');
        $this->assertDatabaseHas('pm_products', ['id' => $id, 'admin_status' => $this->approvedId]);
        $this->assertDatabaseHas('core_ads', ['id' => $ad, 'admin_status' => $this->approvedId]);
    }
}
