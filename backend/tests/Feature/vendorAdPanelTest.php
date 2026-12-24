<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class vendorAdPanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    private int $approvedId;

    private int $pendingId;

    private int $rejectedId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();

        $this->approvedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved');
        $this->pendingId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'pending');
        $this->rejectedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'rejected');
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
            'name' => 'Panel Ad',
            'description' => 'Panel ad description',
            'starting_date' => now()->addDays(10)->toDateString(),
            'ended_date' => now()->addDays(20)->toDateString(),
            'status' => 1,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createAd(Vendor $vendor, array $overrides = []): int
    {
        $now = now();

        return (int) DB::table('core_ads')->insertGetId(array_merge([
            'vendor_id' => $vendor->id,
            'name' => 'Existing Ad',
            'description' => 'Existing ad description',
            'starting_date' => $now->copy()->addDays(30)->toDateString(),
            'ended_date' => $now->copy()->addDays(40)->toDateString(),
            'status' => true,
            'admin_status' => $this->approvedId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    public function test_guests_and_non_panel_roles_are_rejected(): void
    {
        $buyer = $this->activeUser('User');

        $this->get(route('dash.ads.index'))->assertRedirect(route('login'));

        $this->actingAs($buyer, 'web')
            ->get(route('dash.ads.index'))
            ->assertForbidden();

        $this->actingAs($buyer, 'web')
            ->post(route('dash.ads.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_admin_and_vendor_are_scoped_and_cross_vendor_writes_are_rejected(): void
    {
        $admin = $this->activeUser('Admin');
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Ad Vendor A']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Ad Vendor B']);
        $adA = $this->createAd($vendorA, ['name' => 'Owned Ad A']);
        $adB = $this->createAd($vendorB, ['name' => 'Owned Ad B']);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.ads.index'))
            ->assertOk()
            ->assertSee('Owned Ad A')
            ->assertDontSee('Owned Ad B');

        $this->actingAs($admin, 'web')
            ->get(route('dash.ads.index'))
            ->assertOk()
            ->assertSee('Owned Ad A')
            ->assertSee('Owned Ad B');

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.ads.edit', $adB))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.ads.update', $adB), $this->payload([
                'name' => 'Tampered Ad B',
                'vendor_id' => $vendorA->id,
            ]))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.ads.destroy', $adB))
            ->assertForbidden();

        $this->assertDatabaseHas('core_ads', [
            'id' => $adB,
            'name' => 'Owned Ad B',
            'vendor_id' => $vendorB->id,
        ]);
        $this->assertDatabaseHas('core_ads', ['id' => $adA, 'vendor_id' => $vendorA->id]);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Visible Ad Vendor']);
        $ad = $this->createAd($vendor, [
            'name' => 'Visible Ad',
            'starting_date' => now()->addDays(30)->toDateString(),
            'ended_date' => now()->addDays(40)->toDateString(),
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dash.ads.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الإعلانات')
            ->assertSee('إضافة إعلان')
            ->assertSee('Visible Ad')
            ->assertSee('Visible Ad Vendor');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.ads.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Ads')
            ->assertSee('Add ad')
            ->assertSee('Visible Ad');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.ads.create'))
            ->assertOk()
            ->assertSee('إضافة إعلان')
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="starting_date"', false)
            ->assertSee('name="ended_date"', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="vendor_id"', false)
            ->assertSee('name="admin_status"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.ads.edit', $ad))
            ->assertOk()
            ->assertSee('Edit ad')
            ->assertSee('Visible Ad')
            ->assertSee('name="name"', false);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.ads.create'))
            ->assertOk()
            ->assertSee('Add ad')
            ->assertSee('Visible Ad Vendor')
            ->assertDontSee('name="vendor_id"', false)
            ->assertDontSee('name="admin_status"', false);
    }

    public function test_admin_creates_updates_rejects_deletes_and_validates_fields(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Admin Ad Vendor']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.ads.store'), $this->payload([
                'name' => 'Admin Created Ad',
                'vendor_id' => $vendor->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.ads.index'))
            ->assertSessionHas('status');

        $created = (int) DB::table('core_ads')->where('name', 'Admin Created Ad')->value('id');
        $this->assertDatabaseHas('core_ads', [
            'id' => $created,
            'vendor_id' => $vendor->id,
            'status' => 1,
            'admin_status' => $this->approvedId,
        ]);

        $invalidCases = [
            ['name' => '', 'errors' => 'name'],
            ['starting_date' => now()->addDays(50)->toDateString(), 'ended_date' => now()->addDays(40)->toDateString(), 'errors' => 'ended_date'],
            ['vendor_id' => 999999, 'errors' => 'vendor_id'],
        ];

        foreach ($invalidCases as $index => $case) {
            $expectedError = $case['errors'];
            unset($case['errors']);

            $this->actingAs($admin, 'web')
                ->from(route('dash.ads.create'))
                ->post(route('dash.ads.store'), $this->payload(array_merge([
                    'name' => 'Bad Ad '.$index,
                    'vendor_id' => $vendor->id,
                ], $case)))
                ->assertRedirect(route('dash.ads.create'))
                ->assertSessionHasErrors($expectedError);
        }

        $this->assertDatabaseMissing('core_ads', ['name' => 'Bad Ad 0']);

        $this->actingAs($admin, 'web')
            ->put(route('dash.ads.update', $created), $this->payload([
                'name' => 'Admin Updated Ad',
                'vendor_id' => $vendor->id,
                'status' => 0,
                'admin_status' => $this->rejectedId,
            ]))
            ->assertRedirect(route('dash.ads.index'));

        $this->assertDatabaseHas('core_ads', [
            'id' => $created,
            'name' => 'Admin Updated Ad',
            'status' => 0,
            'admin_status' => $this->rejectedId,
        ]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.ads.index'))
            ->assertOk()
            ->assertSee('Admin Updated Ad')
            ->assertSee('Rejected');

        $this->actingAs($admin, 'web')
            ->delete(route('dash.ads.destroy', $created))
            ->assertRedirect(route('dash.ads.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('core_ads', ['id' => $created]);
    }

    public function test_vendor_writes_force_own_vendor_and_pending_approval(): void
    {
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Write Ad Vendor A']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Write Ad Vendor B']);
        $orphan = $this->activeUser('Vendor');

        $this->actingAs($ownerA, 'web')
            ->post(route('dash.ads.store'), $this->payload([
                'name' => 'Vendor Created Ad',
                // Spoofed ownership and approval must be ignored for vendor writes.
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.ads.index'))
            ->assertSessionHas('status');

        $ad = DB::table('core_ads')->where('name', 'Vendor Created Ad')->first();
        $this->assertNotNull($ad);
        $this->assertSame($vendorA->id, (int) $ad->vendor_id);
        $this->assertSame($this->pendingId, (int) $ad->admin_status);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.ads.edit', $ad->id))
            ->assertOk()
            ->assertDontSee('name="admin_status"', false);

        // Simulate admin approval; vendor's next edit must reset the ad to pending.
        DB::table('core_ads')->where('id', $ad->id)->update(['admin_status' => $this->approvedId]);

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.ads.update', $ad->id), $this->payload([
                'name' => 'Vendor Updated Ad',
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.ads.index'));

        $updated = DB::table('core_ads')->where('id', $ad->id)->first();
        $this->assertSame('Vendor Updated Ad', $updated->name);
        $this->assertSame($vendorA->id, (int) $updated->vendor_id);
        $this->assertSame($this->pendingId, (int) $updated->admin_status);

        $this->actingAs($ownerA, 'web')
            ->from(route('dash.ads.create'))
            ->post(route('dash.ads.store'), $this->payload([
                'name' => 'Vendor Bad Dates Ad',
                'starting_date' => now()->addDays(20)->toDateString(),
                'ended_date' => now()->addDays(10)->toDateString(),
            ]))
            ->assertRedirect(route('dash.ads.create'))
            ->assertSessionHasErrors('ended_date');
        $this->assertDatabaseMissing('core_ads', ['name' => 'Vendor Bad Dates Ad']);

        $this->actingAs($orphan, 'web')
            ->get(route('dash.ads.create'))
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->post(route('dash.ads.store'), $this->payload(['name' => 'Orphan Ad']))
            ->assertForbidden();
        $this->assertDatabaseMissing('core_ads', ['name' => 'Orphan Ad']);
    }
}
