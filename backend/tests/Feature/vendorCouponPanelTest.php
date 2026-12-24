<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class vendorCouponPanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    private int $approvedId;

    private int $pendingId;

    private int $percentageTypeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();

        $this->approvedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved');
        $this->pendingId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'pending');
        $this->percentageTypeId = $this->catalogLookupId('vn_coupons_types', 'percentage');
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
            'code' => 'PANEL-CPN-001',
            'name' => 'Panel Coupon',
            'description' => 'Panel coupon description',
            'type_id' => $this->percentageTypeId,
            'amount' => 10,
            'value' => 15,
            'minimum_total' => 25,
            'starting_date' => now()->toDateString(),
            'ended_date' => now()->addDays(5)->toDateString(),
            'status' => 1,
        ], $overrides);
    }

    private function createCoupon(Vendor $vendor, array $overrides = []): int
    {
        $now = now();

        return (int) DB::table('vn_coupons')->insertGetId(array_merge([
            'code' => 'CPN-'.(DB::table('vn_coupons')->count() + 1),
            'name' => 'Existing Coupon',
            'description' => 'Existing coupon description',
            'vendor_id' => $vendor->id,
            'status' => true,
            'admin_status' => $this->approvedId,
            'amount' => 5,
            'value' => 10,
            'minimum_total' => 20,
            'starting_date' => $now->copy()->subDay()->toDateString(),
            'ended_date' => $now->copy()->addDay()->toDateString(),
            'type_id' => $this->percentageTypeId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    private function createOffer(Vendor $vendor, string $startingDate, string $endedDate): int
    {
        $now = now();

        return (int) DB::table('vn_offers')->insertGetId([
            'code' => 'OFF-'.(DB::table('vn_offers')->count() + 1),
            'name' => 'Existing Offer',
            'description' => 'Existing offer description',
            'vendor_id' => $vendor->id,
            'status' => true,
            'admin_status' => $this->approvedId,
            'amount' => 5,
            'value' => 10,
            'minimum_total' => 20,
            'starting_date' => $startingDate,
            'ended_date' => $endedDate,
            'type_id' => $this->percentageTypeId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_guests_and_non_panel_roles_are_rejected(): void
    {
        $buyer = $this->activeUser('User');

        $this->get(route('dash.coupons.index'))->assertRedirect(route('login'));

        $this->actingAs($buyer, 'web')
            ->get(route('dash.coupons.index'))
            ->assertForbidden();

        $this->actingAs($buyer, 'web')
            ->post(route('dash.coupons.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_admin_and_vendor_are_scoped_and_cross_vendor_writes_are_rejected(): void
    {
        $admin = $this->activeUser('Admin');
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA);
        $vendorB = $this->createVendor($ownerB);
        $couponA = $this->createCoupon($vendorA, ['code' => 'OWN-CPN-A', 'name' => 'Owned Coupon A']);
        $couponB = $this->createCoupon($vendorB, ['code' => 'OWN-CPN-B', 'name' => 'Owned Coupon B']);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.coupons.index'))
            ->assertOk()
            ->assertSee('Owned Coupon A')
            ->assertDontSee('Owned Coupon B');

        $this->actingAs($admin, 'web')
            ->get(route('dash.coupons.index'))
            ->assertOk()
            ->assertSee('Owned Coupon A')
            ->assertSee('Owned Coupon B');

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.coupons.edit', $couponB))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.coupons.update', $couponB), $this->payload([
                'code' => 'OWN-CPN-B',
                'name' => 'Tampered Coupon B',
            ]))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.coupons.destroy', $couponB))
            ->assertForbidden();

        $this->assertDatabaseHas('vn_coupons', [
            'id' => $couponB,
            'name' => 'Owned Coupon B',
            'vendor_id' => $vendorB->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('vn_coupons', ['id' => $couponA, 'vendor_id' => $vendorA->id]);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Visible Coupon Vendor']);
        $coupon = $this->createCoupon($vendor, ['code' => 'BIL-CPN-001', 'name' => 'Visible Coupon']);

        $this->actingAs($admin, 'web')
            ->get(route('dash.coupons.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الكوبونات')
            ->assertSee('إضافة كوبون')
            ->assertSee('Visible Coupon')
            ->assertSee('Visible Coupon Vendor');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.coupons.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Coupons')
            ->assertSee('Add coupon')
            ->assertSee('Visible Coupon');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.coupons.create'))
            ->assertOk()
            ->assertSee('إضافة كوبون')
            ->assertSee('name="code"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="type_id"', false)
            ->assertSee('name="amount"', false)
            ->assertSee('name="value"', false)
            ->assertSee('name="minimum_total"', false)
            ->assertSee('name="starting_date"', false)
            ->assertSee('name="ended_date"', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="vendor_id"', false)
            ->assertSee('name="admin_status"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.coupons.edit', $coupon))
            ->assertOk()
            ->assertSee('Edit coupon')
            ->assertSee('Visible Coupon')
            ->assertSee('name="code"', false);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.coupons.create'))
            ->assertOk()
            ->assertSee('Add coupon')
            ->assertSee('Visible Coupon Vendor')
            ->assertDontSee('name="vendor_id"', false)
            ->assertDontSee('name="admin_status"', false);
    }

    public function test_admin_creates_updates_deletes_and_validates_fields(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Admin Coupon Vendor']);
        $existing = $this->createCoupon($vendor, ['code' => 'DUP-CPN-001', 'name' => 'Existing Coupon']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.coupons.store'), $this->payload([
                'code' => 'ADM-CPN-001',
                'name' => 'Admin Created Coupon',
                'vendor_id' => $vendor->id,
                'admin_status' => $this->approvedId,
                'starting_date' => now()->addDays(10)->toDateString(),
                'ended_date' => now()->addDays(20)->toDateString(),
            ]))
            ->assertRedirect(route('dash.coupons.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('vn_coupons', [
            'code' => 'ADM-CPN-001',
            'name' => 'Admin Created Coupon',
            'vendor_id' => $vendor->id,
            'admin_status' => $this->approvedId,
            'status' => 1,
            'amount' => 10,
            'value' => 15,
            'minimum_total' => 25,
            'type_id' => $this->percentageTypeId,
        ]);

        $created = (int) DB::table('vn_coupons')->where('code', 'ADM-CPN-001')->value('id');

        $invalidCases = [
            ['code' => 'DUP-CPN-001', 'errors' => 'code', 'vendor_id' => $vendor->id],
            ['starting_date' => now()->addDays(20)->toDateString(), 'ended_date' => now()->addDays(10)->toDateString(), 'errors' => 'ended_date', 'vendor_id' => $vendor->id],
            ['type_id' => 999999, 'errors' => 'type_id', 'vendor_id' => $vendor->id],
            ['amount' => -1, 'errors' => 'amount', 'vendor_id' => $vendor->id],
            ['value' => -5, 'errors' => 'value', 'vendor_id' => $vendor->id],
            ['minimum_total' => -1, 'errors' => 'minimum_total', 'vendor_id' => $vendor->id],
        ];

        foreach ($invalidCases as $index => $case) {
            $expectedError = $case['errors'];
            unset($case['errors']);

            $this->actingAs($admin, 'web')
                ->from(route('dash.coupons.create'))
                ->post(route('dash.coupons.store'), $this->payload(array_merge([
                    'code' => 'BAD-CPN-'.$index,
                ], $case)))
                ->assertRedirect(route('dash.coupons.create'))
                ->assertSessionHasErrors($expectedError);
        }

        $this->assertDatabaseMissing('vn_coupons', ['code' => 'BAD-CPN-0']);
        $this->assertSame($this->approvedId, (int) DB::table('vn_coupons')->where('id', $existing)->value('admin_status'));

        $this->actingAs($admin, 'web')
            ->put(route('dash.coupons.update', $created), $this->payload([
                'code' => 'ADM-CPN-001',
                'name' => 'Admin Updated Coupon',
                'vendor_id' => $vendor->id,
                'status' => 0,
                'admin_status' => $this->pendingId,
                'starting_date' => now()->addDays(10)->toDateString(),
                'ended_date' => now()->addDays(20)->toDateString(),
            ]))
            ->assertRedirect(route('dash.coupons.index'));

        $this->assertDatabaseHas('vn_coupons', [
            'id' => $created,
            'name' => 'Admin Updated Coupon',
            'status' => 0,
            'admin_status' => $this->pendingId,
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.coupons.destroy', $created))
            ->assertRedirect(route('dash.coupons.index'))
            ->assertSessionHas('status');

        $this->assertNotNull(DB::table('vn_coupons')->where('id', $created)->value('deleted_at'));
    }

    public function test_vendor_writes_force_own_vendor_pending_approval_and_reject_overlap(): void
    {
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA);
        $vendorB = $this->createVendor($ownerB);
        $orphan = $this->activeUser('Vendor');

        $this->actingAs($ownerA, 'web')
            ->post(route('dash.coupons.store'), $this->payload([
                'code' => 'VEN-CPN-001',
                'name' => 'Vendor Created Coupon',
                'starting_date' => now()->toDateString(),
                'ended_date' => now()->addDays(5)->toDateString(),
                // Spoofed ownership and approval must be ignored for vendor writes.
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.coupons.index'))
            ->assertSessionHas('status');

        $coupon = DB::table('vn_coupons')->where('code', 'VEN-CPN-001')->first();
        $this->assertNotNull($coupon);
        $this->assertSame($vendorA->id, (int) $coupon->vendor_id);
        $this->assertSame($this->pendingId, (int) $coupon->admin_status);

        // Simulate admin approval before the vendor edits again.
        DB::table('vn_coupons')->where('id', $coupon->id)->update(['admin_status' => $this->approvedId]);

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.coupons.update', $coupon->id), $this->payload([
                'code' => 'VEN-CPN-001',
                'name' => 'Vendor Updated Coupon',
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
                'starting_date' => now()->toDateString(),
                'ended_date' => now()->addDays(5)->toDateString(),
            ]))
            ->assertRedirect(route('dash.coupons.index'));

        $updated = DB::table('vn_coupons')->where('id', $coupon->id)->first();
        $this->assertSame('Vendor Updated Coupon', $updated->name);
        $this->assertSame($vendorA->id, (int) $updated->vendor_id);
        $this->assertSame($this->pendingId, (int) $updated->admin_status);

        // Same-vendor overlapping offer blocks the write; another vendor's offer does not.
        $this->createOffer($vendorA, now()->addDays(10)->toDateString(), now()->addDays(12)->toDateString());

        $this->actingAs($ownerA, 'web')
            ->from(route('dash.coupons.create'))
            ->post(route('dash.coupons.store'), $this->payload([
                'code' => 'VEN-CPN-OVERLAP',
                'starting_date' => now()->addDays(11)->toDateString(),
                'ended_date' => now()->addDays(13)->toDateString(),
            ]))
            ->assertRedirect(route('dash.coupons.create'))
            ->assertSessionHasErrors('starting_date');

        $this->assertDatabaseMissing('vn_coupons', ['code' => 'VEN-CPN-OVERLAP']);

        $this->actingAs($ownerA, 'web')
            ->from(route('dash.coupons.create'))
            ->post(route('dash.coupons.store'), $this->payload([
                'code' => 'VEN-CPN-CLEAR',
                'starting_date' => now()->addDays(14)->toDateString(),
                'ended_date' => now()->addDays(15)->toDateString(),
            ]))
            ->assertRedirect(route('dash.coupons.index'));

        $this->assertDatabaseHas('vn_coupons', ['code' => 'VEN-CPN-CLEAR', 'vendor_id' => $vendorA->id]);

        $this->createOffer($vendorB, now()->addDays(30)->toDateString(), now()->addDays(32)->toDateString());
        // Admin can still target vendor A dates not overlapping vendor A's own offers.
        $admin = $this->activeUser('Admin');
        $this->actingAs($admin, 'web')
            ->post(route('dash.coupons.store'), $this->payload([
                'code' => 'ADM-CPN-OTHER-VENDOR-OFFER',
                'vendor_id' => $vendorA->id,
                'starting_date' => now()->addDays(30)->toDateString(),
                'ended_date' => now()->addDays(32)->toDateString(),
            ]))
            ->assertRedirect(route('dash.coupons.index'));

        $this->assertDatabaseHas('vn_coupons', ['code' => 'ADM-CPN-OTHER-VENDOR-OFFER', 'vendor_id' => $vendorA->id]);

        $this->actingAs($orphan, 'web')
            ->get(route('dash.coupons.create'))
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->post(route('dash.coupons.store'), $this->payload(['code' => 'VEN-CPN-ORPHAN']))
            ->assertForbidden();
    }
}
