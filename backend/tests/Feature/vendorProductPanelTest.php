<?php

namespace Tests\Feature;

use App\Contracts\ImageStorage;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class vendorProductPanelTest extends TestCase
{
    use BuildsCatalog;
    use RefreshDatabase;

    private int $vendorTypeId;

    private int $vendorActiveId;

    private int $productActiveId;

    private int $productInactiveId;

    private int $categoryActiveId;

    private int $currencyId;

    private int $approvedId;

    private int $pendingId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedCatalog();

        $this->vendorTypeId = $this->catalogLookupId('vn_types_of_vendors', 'restaurant');
        $this->vendorActiveId = $this->catalogLookupId('vn_vendors_status', 'active');
        $this->productActiveId = $this->catalogLookupId('pm_products_status', 'active');
        $this->productInactiveId = $this->catalogLookupId('pm_products_status', 'inactive');
        $this->categoryActiveId = $this->catalogLookupId('pm_categories_status', 'active');
        $this->currencyId = $this->catalogLookupId('core_currencies', 'ILS');
        $this->approvedId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'approved');
        $this->pendingId = $this->catalogLookupId('um_admin_status_for_vendor_activities', 'pending');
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
            'product_code' => 'PANEL-001',
            'name' => 'Panel Product',
            'description' => 'Panel product description',
            'category_id' => $this->createCategory()->id,
            'currency_id' => $this->currencyId,
            'status_id' => $this->productActiveId,
        ], $overrides);
    }

    public function test_inventory_shows_a_product_without_variations(): void
    {
        $owner = $this->activeUser('Vendor');
        $product = $this->createProduct($this->createVendor($owner), ['name' => 'Unpriced inventory product']);
        $this->assertFalse($product->variations()->exists());

        $this->actingAs($owner, 'web')->withSession(['locale' => 'en'])
            ->get('/dashboard/inventory')
            ->assertOk()
            ->assertSeeText($product->name)
            ->assertSeeText('No variation');
    }

    public function test_vendor_creates_a_product_with_two_variants(): void
    {
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $data = $this->payload(['variants' => [
            ['price' => '12.50', 'quantity' => 7],
            ['price' => '18.75', 'quantity' => 0],
        ]]);

        $this->actingAs($owner, 'web')->post('/dashboard/products', $data)
            ->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::whereVendorId($vendor->id)->whereProductCode($data['product_code'])->sole();
        $this->assertSame($data['variants'], $product->variations()->orderBy('id')->get()
            ->map(fn ($variant) => $variant->only(['price', 'quantity']))->all());
    }

    public function test_guests_and_non_panel_roles_are_rejected(): void
    {
        $buyer = $this->activeUser('User');

        $this->get(route('dash.products.index'))->assertRedirect(route('login'));

        $this->actingAs($buyer, 'web')
            ->get(route('dash.products.index'))
            ->assertForbidden();

        $this->actingAs($buyer, 'web')
            ->post(route('dash.products.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_admin_and_vendor_are_scoped_and_cross_vendor_writes_are_rejected(): void
    {
        $admin = $this->activeUser('Admin');
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA);
        $vendorB = $this->createVendor($ownerB);
        $productA = $this->createProduct($vendorA, ['product_code' => 'OWN-A', 'name' => 'Owned Product A']);
        $productB = $this->createProduct($vendorB, ['product_code' => 'OWN-B', 'name' => 'Owned Product B']);

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.products.index'))
            ->assertOk()
            ->assertSee('Owned Product A')
            ->assertDontSee('Owned Product B');

        $this->actingAs($admin, 'web')
            ->get(route('dash.products.index'))
            ->assertOk()
            ->assertSee('Owned Product A')
            ->assertSee('Owned Product B');

        $this->actingAs($ownerA, 'web')
            ->get(route('dash.products.edit', $productB))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.products.update', $productB), $this->payload([
                'product_code' => 'OWN-B',
                'name' => 'Tampered Product B',
                'category_id' => $productB->category_id,
            ]))
            ->assertForbidden();

        $this->actingAs($ownerA, 'web')
            ->delete(route('dash.products.destroy', $productB))
            ->assertForbidden();

        $this->assertDatabaseHas('pm_products', [
            'id' => $productB->id,
            'name' => 'Owned Product B',
            'vendor_id' => $vendorB->id,
        ]);
        $this->assertNotSoftDeleted('pm_products', ['id' => $productB->id]);
        $this->assertDatabaseHas('pm_products', ['id' => $productA->id, 'vendor_id' => $vendorA->id]);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Visible Vendor']);
        $product = $this->createProduct($vendor, ['product_code' => 'BIL-001', 'name' => 'Visible Product']);

        $this->actingAs($admin, 'web')
            ->get(route('dash.products.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('المنتجات')
            ->assertSee('إضافة منتج')
            ->assertSee('Visible Product')
            ->assertSee('Visible Vendor');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.products.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Products')
            ->assertSee('Add product')
            ->assertSee('Visible Product');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.products.create'))
            ->assertOk()
            ->assertSee('إضافة منتج')
            ->assertSee('name="product_code"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="currency_id"', false)
            ->assertSee('name="vendor_id"', false)
            ->assertSee('name="status_id"', false)
            ->assertSee('name="admin_status"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.products.edit', $product))
            ->assertOk()
            ->assertSee('Edit product')
            ->assertSee('Visible Product')
            ->assertSee('name="product_code"', false);

        $this->actingAs($owner, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.products.create'))
            ->assertOk()
            ->assertSee('Add product')
            ->assertSee('Visible Vendor')
            ->assertDontSee('name="vendor_id"', false)
            ->assertDontSee('name="admin_status"', false);
    }

    public function test_admin_creates_updates_deletes_and_validates_unique_code_active_lookups(): void
    {
        $admin = $this->activeUser('Admin');
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner, ['company_name' => 'Admin Vendor']);
        $category = $this->createCategory(['name' => 'Active Category']);
        $existing = $this->createProduct($vendor, $category, ['product_code' => 'DUP-001', 'name' => 'Existing Product']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'ADM-001',
                'name' => 'Admin Created Product',
                'category_id' => $category->id,
                'vendor_id' => $vendor->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.products.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('pm_products', [
            'product_code' => 'ADM-001',
            'name' => 'Admin Created Product',
            'vendor_id' => $vendor->id,
            'admin_status' => $this->approvedId,
            'status_id' => $this->productActiveId,
            'deactivated' => null,
        ]);

        $created = Product::query()->where('product_code', 'ADM-001')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->from(route('dash.products.create'))
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'DUP-001',
                'category_id' => $category->id,
                'vendor_id' => $vendor->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.products.create'))
            ->assertSessionHasErrors('product_code');

        $inactiveCategory = $this->createCategory([
            'status_id' => $this->catalogLookupId('pm_categories_status', 'inactive'),
        ]);

        $this->actingAs($admin, 'web')
            ->from(route('dash.products.create'))
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'BAD-CAT',
                'category_id' => $inactiveCategory->id,
                'vendor_id' => $vendor->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.products.create'))
            ->assertSessionHasErrors('category_id');

        $inactiveTypeId = (int) DB::table('vn_types_of_vendors')->insertGetId([
            'code' => 'inactive-type',
            'name' => 'Inactive Type',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $inactiveTypeCategory = $this->createCategory(['vendor_type' => $inactiveTypeId]);

        $this->actingAs($admin, 'web')
            ->from(route('dash.products.create'))
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'BAD-TYPE',
                'category_id' => $inactiveTypeCategory->id,
                'vendor_id' => $vendor->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.products.create'))
            ->assertSessionHasErrors('category_id');

        $deletedCurrencyId = (int) DB::table('core_currencies')->insertGetId([
            'name' => 'Deleted Currency',
            'code' => 'DEL',
            'symbol' => 'X',
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => now(),
        ]);

        $this->actingAs($admin, 'web')
            ->from(route('dash.products.create'))
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'BAD-CUR',
                'category_id' => $category->id,
                'currency_id' => $deletedCurrencyId,
                'vendor_id' => $vendor->id,
            ]))
            ->assertRedirect(route('dash.products.create'))
            ->assertSessionHasErrors('currency_id');

        $this->assertDatabaseMissing('pm_products', ['product_code' => 'BAD-TYPE']);
        $this->assertDatabaseMissing('pm_products', ['product_code' => 'BAD-CUR']);

        $this->actingAs($admin, 'web')
            ->put(route('dash.products.update', $created), $this->payload([
                'product_code' => 'ADM-001',
                'name' => 'Admin Updated Product',
                'category_id' => $category->id,
                'vendor_id' => $vendor->id,
                'status_id' => $this->productInactiveId,
                'admin_status' => $this->pendingId,
            ]))
            ->assertRedirect(route('dash.products.index'));

        $created->refresh();
        $this->assertSame('Admin Updated Product', $created->name);
        $this->assertSame($this->productInactiveId, (int) $created->status_id);
        $this->assertSame($this->pendingId, (int) $created->admin_status);
        $this->assertNotNull($created->deactivated);
        $this->assertSame($this->approvedId, (int) $existing->admin_status);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.products.destroy', $created))
            ->assertRedirect(route('dash.products.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('pm_products', ['id' => $created->id]);
    }

    public function test_vendor_writes_force_own_vendor_pending_approval_and_reject_missing_vendor(): void
    {
        $ownerA = $this->activeUser('Vendor');
        $ownerB = $this->activeUser('Vendor');
        $vendorA = $this->createVendor($ownerA);
        $vendorB = $this->createVendor($ownerB);
        $category = $this->createCategory(['name' => 'Vendor Category']);
        $orphan = $this->activeUser('Vendor');

        $this->actingAs($ownerA, 'web')
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'VEN-001',
                'name' => 'Vendor Created Product',
                'category_id' => $category->id,
                // Spoofed ownership and approval must be ignored for vendor writes.
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.products.index'))
            ->assertSessionHas('status');

        $product = Product::query()->where('product_code', 'VEN-001')->firstOrFail();
        $this->assertSame($vendorA->id, (int) $product->vendor_id);
        $this->assertSame($this->pendingId, (int) $product->admin_status);

        // Simulate admin approval before the vendor edits again.
        $product->forceFill(['admin_status' => $this->approvedId])->save();

        $this->actingAs($ownerA, 'web')
            ->put(route('dash.products.update', $product), $this->payload([
                'product_code' => 'VEN-001',
                'name' => 'Vendor Updated Product',
                'category_id' => $category->id,
                'vendor_id' => $vendorB->id,
                'admin_status' => $this->approvedId,
            ]))
            ->assertRedirect(route('dash.products.index'));

        $product->refresh();
        $this->assertSame('Vendor Updated Product', $product->name);
        $this->assertSame($vendorA->id, (int) $product->vendor_id);
        $this->assertSame($this->pendingId, (int) $product->admin_status);

        $inactiveCategory = $this->createCategory([
            'status_id' => $this->catalogLookupId('pm_categories_status', 'inactive'),
        ]);

        $this->actingAs($ownerA, 'web')
            ->from(route('dash.products.create'))
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'VEN-BAD',
                'category_id' => $inactiveCategory->id,
            ]))
            ->assertRedirect(route('dash.products.create'))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseMissing('pm_products', ['product_code' => 'VEN-BAD']);

        $this->actingAs($orphan, 'web')
            ->get(route('dash.products.create'))
            ->assertForbidden();

        $this->actingAs($orphan, 'web')
            ->post(route('dash.products.store'), $this->payload([
                'product_code' => 'VEN-ORPHAN',
                'category_id' => $category->id,
            ]))
            ->assertForbidden();
    }

    public function test_excel_roundtrip(): void
    {
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $product = $this->createProduct($vendor, ['product_code' => '00042', 'name' => 'Milk', 'description' => 'One litre']);
        $this->actingAs($owner, 'web');
        $this->get(route('dash.products.excel'))->assertOk();
        $template = $this->get(route('dash.products.excel', 'template'))
            ->assertOk()->assertDownload('sonic-template.xlsx');
        $this->assertStringStartsWith("PK\x03\x04", $template->getContent());
        $bytes = $this->get(route('dash.products.excel', 'export'))->assertOk()->getContent();
        $product->update(['name' => 'Other']);
        $upload = fn () => UploadedFile::fake()->createWithContent('products.xlsx', $bytes);
        $preview = $this->post(route('dash.products.import', 'preview'), ['file' => $upload(), 'mode' => 'both'])
            ->assertOk()->assertViewHas('counts', fn ($v) => $v['update'] === 1);
        $this->assertSame('Other', $product->refresh()->name);
        $this->post(route('dash.products.import', 'confirm'), ['token' => $preview->viewData('token')])->assertRedirect(route('dash.products.index'));
        $this->assertSame('Milk', $product->refresh()->name);
        $this->assertEquals($this->pendingId, $product->admin_status);
        $other = $this->activeUser('Vendor');
        $this->createVendor($other);
        $this->actingAs($other, 'web')->post(route('dash.products.import', 'preview'), ['file' => $upload(), 'mode' => 'both'])
            ->assertOk()->assertViewHas('counts', fn ($v) => $v['error'] === 1);
        $product->update(['product_code' => 'NEW']);
        $preview = $this->post(route('dash.products.import', 'preview'), ['file' => $upload(), 'mode' => 'create'])->assertOk();
        $this->post(route('dash.products.import', 'confirm'), ['token' => $preview->viewData('token')])->assertRedirect(route('dash.products.index'));
        $this->assertSame('Milk', Product::where('product_code', '00042')->sole()->name);
    }

    public function test_admin_excel_preview_and_invalid_file(): void
    {
        $admin = $this->activeUser('Admin');
        $vendor = $this->createVendor($this->activeUser('Vendor'));
        $this->createProduct($vendor, ['description' => 'Item']);
        $this->actingAs($admin, 'web')->withSession(['locale' => 'en']);
        $bytes = $this->get(route('dash.products.excel', 'export'))->assertOk()->getContent();
        $this->get(route('dash.products.excel'))->assertSee('Prepare your workbook')->assertSee('Log out');
        $upload = fn ($data) => UploadedFile::fake()->createWithContent('products.xlsx', $data);
        $this->post(route('dash.products.import', 'preview'), ['file' => $upload($bytes), 'mode' => 'both'])
            ->assertOk()->assertViewHas('counts', fn ($v) => $v['same'] === 1);
        $this->post(route('dash.products.import', 'preview'), ['file' => $upload('bad'), 'mode' => 'both'])
            ->assertSessionHasErrors('file');
    }

    public function test_initial_price_and_quantity_are_saved_together(): void
    {
        $admin = $this->activeUser('Admin');
        $vendor = $this->createVendor($this->activeUser('Vendor'));
        $data = $this->payload(['vendor_id' => $vendor->id, 'initial_price' => '٢٫٠٥']);
        $this->actingAs($admin, 'web')->post(route('dash.products.store'), $data)->assertSessionHasErrors('initial_stock');
        $this->assertDatabaseMissing('pm_products', ['product_code' => $data['product_code']]);
        $this->post(route('dash.products.store'), $data + ['initial_stock' => 0])->assertSessionHasNoErrors();
        $product = Product::where('product_code', $data['product_code'])->sole();
        $this->assertSame('2.05', $product->variations()->sole()->price);
        $this->assertSame(0, $product->variations()->sole()->quantity);
    }

    public function test_workflow_product_codes_duplicate_trash_restore_and_ownership(): void
    {
        $owner = $this->activeUser('Vendor');
        $vendor = $this->createVendor($owner);
        $vendor->forceFill(['product_code_prefix' => 'MZAJ'])->save();
        $other = $this->activeUser('Vendor');
        $this->createVendor($other);
        $this->actingAs($owner, 'web')->post(route('dash.products.store'), $this->payload([
            'product_code' => '', 'initial_price' => '2.50', 'initial_stock' => 7,
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $source = Product::where('product_code', 'MZAJ-0001')->sole();
        $source->update(['admin_status' => $this->approvedId]);
        $duplicate = route('dash.products.duplicate', $source);
        $this->actingAs($other, 'web')->post($duplicate)->assertNotFound();
        $this->actingAs($owner, 'web')->post($duplicate)->assertRedirect();
        $copy = Product::where('product_code', 'MZAJ-0002')->sole();
        $this->assertSame($this->pendingId, $copy->admin_status);
        $this->assertSame('2.50', $copy->variations()->sole()->price);
        $this->assertSame(0, $copy->variations()->sole()->quantity);
        $this->assertSame(7, $source->variations()->sole()->quantity);
        $this->delete(route('dash.products.destroy', $copy))->assertRedirect();
        $this->post($duplicate)->assertRedirect();
        $this->assertDatabaseHas('pm_products', ['product_code' => 'MZAJ-0003']);
        $trash = route('dash.products.index', ['trashed' => 1]);
        $restore = route('dash.products.restore', $copy);
        $this->actingAs($other, 'web')->get($trash)->assertOk()->assertDontSee('MZAJ-0002');
        $this->post($restore)->assertNotFound();
        $this->actingAs($owner, 'web')->get($trash)->assertOk()->assertSee('MZAJ-0002');
        $this->post($restore)->assertRedirect();
        $this->assertNotSoftDeleted($copy);
        $this->post($restore)->assertNotFound();
    }

    public function test_workflow_fallback_code_is_shared_and_image_failure_is_atomic(): void
    {
        $this->createProduct($this->createVendor(), ['product_code' => 'PRD-0001'])->delete();
        $owner = $this->activeUser('Vendor');
        $this->createVendor($owner);
        $this->actingAs($owner, 'web');
        $data = $this->payload(['product_code' => null]);
        $this->post(route('dash.products.store'), $data + ['image' => UploadedFile::fake()->create('invalid.jpg', 2, 'image/jpeg')])
            ->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('pm_products', ['product_code' => 'PRD-0002']);
        $this->post(route('dash.products.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pm_products', ['product_code' => 'PRD-0002']);
    }

    public function test_workflow_product_image_uses_webp_when_storage_is_bound(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('Requires GD with WebP support.');
        }
        $owner = $this->activeUser('Vendor');
        $this->createVendor($owner);
        $disk = $this->createMock(ImageStorage::class);
        $disk->expects($this->once())->method('storeWebp')->willReturnArgument(0);
        $this->app->instance(ImageStorage::class, $disk);
        $this->actingAs($owner, 'web')->post(route('dash.products.store'), $this->payload([
            'image' => UploadedFile::fake()->image('photo.png', 32, 20),
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('image/webp', Product::where('product_code', 'PANEL-001')->sole()->media()->sole()->mime_type);
    }
}
