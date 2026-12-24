<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class vendorOfferPanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    private int $approvedId;

    private int $pendingId;

    private int $percentageTypeId;

    private int $freeShippingTypeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();

        $this->approvedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved');
        $this->pendingId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'pending');
        $this->percentageTypeId = $this->catalogLookupId('vn_coupons_types', 'percentage');
        $this->freeShippingTypeId = $this->catalogLookupId('vn_coupons_types', 'free_shipping');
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
            'code' => 'PANEL-OFR-001',
            'name' => 'Panel Offer',
            'description' => 'Panel offer description',
            'type_id' => $this->percentageTypeId,
            'amount' => 10,
            'value' => 15,
            'minimum_total' => 25,
            'starting_date' => now()->addDays(40)->toDateString(),
            'ended_date' => now()->addDays(45)->toDateString(),
            'status' => 1,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOffer(Vendor $vendor, array $overrides = []): int
    {
        $productIds = $overrides['products'] ?? [];
        unset($overrides['products']);

        $now = now();

        $offerId = (int) DB::table('vn_offers')->insertGetId(array_merge([
            'code' => 'OFR-'.(DB::table('vn_offers')->count() + 1),
            'name' => 'Existing Offer',
            'description' => 'Existing offer description',
            'vendor_id' => $vendor->id,
            'status' => true,
            'admin_status' => $this->approvedId,
            'amount' => 5,
            'value' => 10,
            'minimum_total' => 20,
            'starting_date' => $now->copy()->addDays(60)->toDateString(),
            'ended_date' => $now->copy()->addDays(62)->toDateString(),
            'type_id' => $this->percentageTypeId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));

        foreach ($productIds as $productId) {
            DB::table('vn_offers_products')->insert([
                'offer_id' => $offerId,
                'product_id' => $productId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $offerId;
    }

    private function createCoupon(Vendor $vendor, string $startingDate, string $endedDate): int
    {
        $now = now();

        return (int) DB::table('vn_coupons')->insertGetId([
            'code' => 'CPN-'.(DB::table('vn_coupons')->count() + 1),
            'name' => 'Existing Coupon',
            'description' => 'Existing coupon description',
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

        $this->get(route('dash.offers.index'))->assertRedirect(route('login'));

        $this->actingAs($buyer, 'web')
            ->get(route('dash.offers.index'))
            ->assertForbidden();

        $this->actingAs($buyer, 'web')
            ->post(route('dash.offers.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_admin_and_vendor_are_scoped_and_cross_vendor_writes_are_rejected(): void
    {
        $admin = $this->activeUser('Admin');
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Offer Vendor A']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Offer Vendor B']);
        $productA = $this->createProduct($vendorA, ['name' => 'Own Offer Product A']);
        $productB = $this->createProduct($vendorB, ['name' => 'Foreign Offer Product B']);
        $offerA = $this->createOffer($vendorA, [
            'code' => 'OWN-OFR-A',
            'name' => 'Owned Offer A',
            'starting_date' => now()->addDays(70)->toDateString(),
            'ended_date' => now()->addDays(72)->toDateString(),
            'products' => [$productA->id],
        ]);
        $offerB = $this->createOffer($vendorB, [
            'code' => 'OWN-OFR-B',
            'name' => 'Owned Offer B',
            'starting_date' => now()->addDays(74)->toDateString(),
            'ended_date' => now()->addDays(76)->toDateString(),
            'products' => [$productB->id],
        ]);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.offers.index'))
            ->assertOk()
            ->assertSee('Owned Offer A')
            ->assertDontSee('Owned Offer B');

        $this->actingAs($admin, 'web')
            ->get(route('dash.offers.index'))
            ->assertOk()
            ->assertSee('Owned Offer A')
            ->assertSee('Owned Offer B');

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.offers.edit', $offerB))
            ->assertForbidden()
            ->assertDontSee('Foreign Offer Product B');

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.offers.update', $offerB), $this->payload([
                'code' => 'OWN-OFR-B',
                'name' => 'Tampered Offer B',
                'vendor_id' => $vendorA->id,
                'product_ids' => [$productB->id],
            ]))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.offers.destroy', $offerB))
            ->assertForbidden();

        $this->assertDatabaseHas('vn_offers', [
            'id' => $offerB,
            'name' => 'Owned Offer B',
            'vendor_id' => $vendorB->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('vn_offers', ['id' => $offerA, 'vendor_id' => $vendorA->id]);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $other = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Visible Offer Vendor']);
        $otherVendor = $this->createVendor($other, ['company_name' => 'Hidden Offer Vendor']);
        $product = $this->createProduct($vendor, ['name' => 'Visible Offer Product']);
        $foreignProduct = $this->createProduct($otherVendor, ['name' => 'Hidden Offer Product']);
        $offer = $this->createOffer($vendor, [
            'code' => 'BIL-OFR-001',
            'name' => 'Visible Offer',
            'starting_date' => now()->addDays(70)->toDateString(),
            'ended_date' => now()->addDays(72)->toDateString(),
            'products' => [$product->id],
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dash.offers.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('العروض')
            ->assertSee('إضافة عرض')
            ->assertSee('Visible Offer')
            ->assertSee('Visible Offer Vendor');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.offers.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Offers')
            ->assertSee('Add offer')
            ->assertSee('Visible Offer');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.offers.create'))
            ->assertOk()
            ->assertSee('إضافة عرض')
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
            ->assertSee('name="admin_status"', false)
            ->assertSee('name="product_ids[]"', false)
            ->assertSee('Visible Offer Product')
            ->assertSee('Hidden Offer Product');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.offers.edit', $offer))
            ->assertOk()
            ->assertSee('Edit offer')
            ->assertSee('Visible Offer')
            ->assertSee('name="code"', false)
            ->assertSee('value="'.$product->id.'"', false);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.offers.create'))
            ->assertOk()
            ->assertSee('Add offer')
            ->assertSee('Visible Offer Vendor')
            ->assertSee('Visible Offer Product')
            ->assertDontSee('Hidden Offer Product')
            ->assertDontSee('name="vendor_id"', false)
            ->assertDontSee('name="admin_status"', false);
    }

    public function test_admin_creates_updates_deletes_and_validates_fields(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $otherOwner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Admin Offer Vendor']);
        $otherVendor = $this->createVendor($otherOwner, ['company_name' => 'Other Offer Vendor']);
        $product = $this->createProduct($vendor, ['name' => 'Admin Offer Product']);
        $otherProduct = $this->createProduct($otherVendor, ['name' => 'Other Offer Product']);
        $existing = $this->createOffer($vendor, [
            'code' => 'DUP-OFR-001',
            'name' => 'Existing Offer',
            'starting_date' => now()->addDays(70)->toDateString(),
            'ended_date' => now()->addDays(72)->toDateString(),
        ]);

        $this->actingAs($admin, 'web')
            ->post(route('dash.offers.store'), $this->payload([
                'code' => 'ADM-OFR-001',
                'name' => 'Admin Created Offer',
                'type_id' => $this->freeShippingTypeId,
                'value' => 0,
                'vendor_id' => $vendor->id,
                'admin_status' => $this->approvedId,
                'product_ids' => [$product->id],
            ]))
            ->assertRedirect(route('dash.offers.index'))
            ->assertSessionHas('status');

        $created = (int) DB::table('vn_offers')->where('code', 'ADM-OFR-001')->value('id');
        $this->assertDatabaseHas('vn_offers', [
            'id' => $created,
            'name' => 'Admin Created Offer',
            'vendor_id' => $vendor->id,
            'admin_status' => $this->approvedId,
            'status' => 1,
            'amount' => 10,
            'value' => 0,
            'minimum_total' => 25,
            'type_id' => $this->freeShippingTypeId,
        ]);
        $this->assertDatabaseHas('vn_offers_products', ['offer_id' => $created, 'product_id' => $product->id]);
        $this->assertDatabaseMissing('vn_offers_products', ['offer_id' => $created, 'product_id' => $otherProduct->id]);

        $invalidCases = [
            ['code' => 'DUP-OFR-001', 'errors' => 'code', 'vendor_id' => $vendor->id],
            ['starting_date' => now()->addDays(50)->toDateString(), 'ended_date' => now()->addDays(40)->toDateString(), 'errors' => 'ended_date', 'vendor_id' => $vendor->id],
            ['type_id' => 999999, 'errors' => 'type_id', 'vendor_id' => $vendor->id],
            ['amount' => -1, 'errors' => 'amount', 'vendor_id' => $vendor->id],
            ['value' => -5, 'errors' => 'value', 'vendor_id' => $vendor->id],
            ['value' => 150, 'errors' => 'value', 'vendor_id' => $vendor->id],
            ['minimum_total' => -1, 'errors' => 'minimum_total', 'vendor_id' => $vendor->id],
            ['product_ids' => [$otherProduct->id], 'errors' => 'product_ids', 'vendor_id' => $vendor->id],
        ];

        foreach ($invalidCases as $index => $case) {
            $expectedError = $case['errors'];
            unset($case['errors']);

            $this->actingAs($admin, 'web')
                ->from(route('dash.offers.create'))
                ->post(route('dash.offers.store'), $this->payload(array_merge([
                    'code' => 'BAD-OFR-'.$index,
                ], $case)))
                ->assertRedirect(route('dash.offers.create'))
                ->assertSessionHasErrors($expectedError);
        }

        $this->assertDatabaseMissing('vn_offers', ['code' => 'BAD-OFR-0']);
        $this->assertSame($this->approvedId, (int) DB::table('vn_offers')->where('id', $existing)->value('admin_status'));

        $this->actingAs($admin, 'web')
            ->put(route('dash.offers.update', $created), $this->payload([
                'code' => 'ADM-OFR-001',
                'name' => 'Admin Updated Offer',
                'vendor_id' => $vendor->id,
                'status' => 0,
                'admin_status' => $this->pendingId,
                'product_ids' => [$product->id],
            ]))
            ->assertRedirect(route('dash.offers.index'));

        $this->assertDatabaseHas('vn_offers', [
            'id' => $created,
            'name' => 'Admin Updated Offer',
            'status' => 0,
            'admin_status' => $this->pendingId,
        ]);
        $this->assertDatabaseHas('vn_offers_products', ['offer_id' => $created, 'product_id' => $product->id]);

        // Updating without product_ids clears selection, meaning the offer applies to all products.
        $this->actingAs($admin, 'web')
            ->put(route('dash.offers.update', $created), $this->payload([
                'code' => 'ADM-OFR-001',
                'name' => 'Admin Updated Offer',
                'vendor_id' => $vendor->id,
                'product_ids' => [],
            ]))
            ->assertRedirect(route('dash.offers.index'));

        $this->assertDatabaseMissing('vn_offers_products', ['offer_id' => $created]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.offers.destroy', $created))
            ->assertRedirect(route('dash.offers.index'))
            ->assertSessionHas('status');

        $this->assertNotNull(DB::table('vn_offers')->where('id', $created)->value('deleted_at'));
    }

    public function test_vendor_writes_force_own_vendor_pending_approval_products_and_reject_overlaps(): void
    {
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA, ['company_name' => 'Write Offer Vendor A']);
        $vendorB = $this->createVendor($ownerB, ['company_name' => 'Write Offer Vendor B']);
        $productA = $this->createProduct($vendorA, ['name' => 'Write Product A']);
        $productB = $this->createProduct($vendorB, ['name' => 'Write Product B']);
        $orphan = $this->activeUser('Vendor');

        $this->actingAs($ownerA, 'web')
            ->post(route('dash.offers.store'), $this->payload([
                'code' => 'VEN-OFR-001',
                'name' => 'Vendor Created Offer',
                'starting_date' => now()->toDateString(),
                'ended_date' => now()->addDays(5)->toDateString(),
                // Spoofed ownership and approval must be ignored for vendor writes.
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
                'product_ids' => [$productA->id],
            ]))
            ->assertRedirect(route('dash.offers.index'))
            ->assertSessionHas('status');

        $offer = DB::table('vn_offers')->where('code', 'VEN-OFR-001')->first();
        $this->assertNotNull($offer);
        $this->assertSame($vendorA->id, (int) $offer->vendor_id);
        $this->assertSame($this->pendingId, (int) $offer->admin_status);
        $this->assertDatabaseHas('vn_offers_products', ['offer_id' => $offer->id, 'product_id' => $productA->id]);

        // Foreign product selection is rejected on store and update.
        $this->actingAs($ownerA, 'web')
            ->from(route('dash.offers.create'))
            ->post(route('dash.offers.store'), $this->payload([
                'code' => 'VEN-OFR-FOREIGN',
                'starting_date' => now()->addDays(80)->toDateString(),
                'ended_date' => now()->addDays(82)->toDateString(),
                'product_ids' => [$productB->id],
            ]))
            ->assertRedirect(route('dash.offers.create'))
            ->assertSessionHasErrors('product_ids');
        $this->assertDatabaseMissing('vn_offers', ['code' => 'VEN-OFR-FOREIGN']);

        // Simulate admin approval before the vendor edits again.
        DB::table('vn_offers')->where('id', $offer->id)->update(['admin_status' => $this->approvedId]);

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.offers.update', $offer->id), $this->payload([
                'code' => 'VEN-OFR-001',
                'name' => 'Vendor Updated Offer',
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
                'starting_date' => now()->toDateString(),
                'ended_date' => now()->addDays(5)->toDateString(),
                'product_ids' => [$productB->id],
            ]))
            ->assertRedirect(route('dash.offers.create'))
            ->assertSessionHasErrors('product_ids');

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.offers.update', $offer->id), $this->payload([
                'code' => 'VEN-OFR-001',
                'name' => 'Vendor Updated Offer',
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
                'starting_date' => now()->toDateString(),
                'ended_date' => now()->addDays(5)->toDateString(),
                'product_ids' => [$productA->id],
            ]))
            ->assertRedirect(route('dash.offers.index'));

        $updated = DB::table('vn_offers')->where('id', $offer->id)->first();
        $this->assertSame('Vendor Updated Offer', $updated->name);
        $this->assertSame($vendorA->id, (int) $updated->vendor_id);
        $this->assertSame($this->pendingId, (int) $updated->admin_status);

        // Same-vendor overlapping coupon blocks the write; another vendor's coupon does not.
        $this->createCoupon($vendorA, now()->addDays(10)->toDateString(), now()->addDays(12)->toDateString());

        $this->actingAs($ownerA, 'web')
            ->from(route('dash.offers.create'))
            ->post(route('dash.offers.store'), $this->payload([
                'code' => 'VEN-OFR-OVERLAP',
                'starting_date' => now()->addDays(11)->toDateString(),
                'ended_date' => now()->addDays(13)->toDateString(),
            ]))
            ->assertRedirect(route('dash.offers.create'))
            ->assertSessionHasErrors('starting_date');

        $this->assertDatabaseMissing('vn_offers', ['code' => 'VEN-OFR-OVERLAP']);

        // Overlapping existing offer for the same vendor is also rejected.
        $this->createOffer($vendorA, [
            'code' => 'VEN-OFR-EXISTING',
            'starting_date' => now()->addDays(20)->toDateString(),
            'ended_date' => now()->addDays(22)->toDateString(),
        ]);

        $this->actingAs($ownerA, 'web')
            ->from(route('dash.offers.create'))
            ->post(route('dash.offers.store'), $this->payload([
                'code' => 'VEN-OFR-OVERLAP-2',
                'starting_date' => now()->addDays(21)->toDateString(),
                'ended_date' => now()->addDays(23)->toDateString(),
            ]))
            ->assertRedirect(route('dash.offers.create'))
            ->assertSessionHasErrors('starting_date');
        $this->assertDatabaseMissing('vn_offers', ['code' => 'VEN-OFR-OVERLAP-2']);

        $this->actingAs($ownerA, 'web')
            ->from(route('dash.offers.create'))
            ->post(route('dash.offers.store'), $this->payload([
                'code' => 'VEN-OFR-CLEAR',
                'starting_date' => now()->addDays(30)->toDateString(),
                'ended_date' => now()->addDays(31)->toDateString(),
            ]))
            ->assertRedirect(route('dash.offers.index'));

        $this->assertDatabaseHas('vn_offers', ['code' => 'VEN-OFR-CLEAR', 'vendor_id' => $vendorA->id]);

        $this->createCoupon($vendorB, now()->addDays(30)->toDateString(), now()->addDays(32)->toDateString());
        // Admin can still target vendor A dates not overlapping vendor A's own coupons/offers.
        $admin = $this->activeUser('Admin');
        $this->actingAs($admin, 'web')
            ->post(route('dash.offers.store'), $this->payload([
                'code' => 'ADM-OFR-OTHER-VENDOR-COUPON',
                'vendor_id' => $vendorA->id,
                'product_ids' => [$productA->id],
                'starting_date' => now()->addDays(35)->toDateString(),
                'ended_date' => now()->addDays(37)->toDateString(),
            ]))
            ->assertRedirect(route('dash.offers.index'));

        $this->assertDatabaseHas('vn_offers', ['code' => 'ADM-OFR-OTHER-VENDOR-COUPON', 'vendor_id' => $vendorA->id]);

        $this->actingAs($orphan, 'web')
            ->get(route('dash.offers.create'))
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->post(route('dash.offers.store'), $this->payload(['code' => 'VEN-OFR-ORPHAN']))
            ->assertForbidden();
    }
}
