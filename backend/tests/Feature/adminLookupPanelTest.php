<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminLookupPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function activeUser(string $role = 'Admin', array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => 'password123',
        ], $overrides));

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    private function lookupId(string $table, string $code): int
    {
        return (int) DB::table($table)->where('code', $code)->value('id');
    }

    public function test_edit_form_supports_lookups_without_an_active_flag(): void
    {
        $this->actingAs($this->activeUser(), 'web');
        foreach (['um_users_status', 'vn_vendors_status', 'pm_products_status', 'pm_categories_status',
            'pm_order_status', 'dr_drivers_types', 'dr_drivers_status'] as $table) {
            $this->get(route('dash.lookups.edit', ['table' => $table, 'lookup' => DB::table($table)->min('id')]))
                ->assertOk()
                ->assertDontSee('name="is_active"', false);
        }
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_lookup_routes(): void
    {
        $this->get(route('dash.lookups.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599000700']);
        $activeId = $this->lookupId('um_users_status', 'active');

        $this->actingAs($vendor, 'web')->get(route('dash.lookups.index'))->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.lookups.create', ['table' => 'um_users_status']))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->post(route('dash.lookups.store', ['table' => 'um_users_status']), [
                'code' => 'archived',
                'name' => 'Archived',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->get(route('dash.lookups.edit', ['table' => 'um_users_status', 'lookup' => $activeId]))
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->put(route('dash.lookups.update', ['table' => 'um_users_status', 'lookup' => $activeId]), [
                'code' => 'active',
                'name' => 'Changed',
            ])
            ->assertForbidden();
        $this->actingAs($vendor, 'web')
            ->delete(route('dash.lookups.destroy', ['table' => 'um_users_status', 'lookup' => $activeId]))
            ->assertForbidden();

        $this->assertDatabaseHas('um_users_status', ['code' => 'active', 'name' => 'Active']);
        $this->assertDatabaseMissing('um_users_status', ['code' => 'archived']);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000710']);
        $row = DB::table('pm_order_status')->where('code', 'delivered')->first();

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.lookups.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('القوائم المرجعية')
            ->assertSee('حالات المستخدمين')
            ->assertSee('الأكواد المزروعة')
            ->assertSee('pending_payment')
            ->assertSee('محمي');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.lookups.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Lookups')
            ->assertSee('Order statuses')
            ->assertSee('pending_payment');
    }

    public function test_admin_creates_updates_and_deletes_custom_lookup_items(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000720']);

        $this->actingAs($admin, 'web')
            ->get(route('dash.lookups.create', ['table' => 'vn_types_of_vendors']))
            ->assertOk()
            ->assertSee('name="code"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="is_active"', false);

        $this->actingAs($admin, 'web')
            ->post(route('dash.lookups.store', ['table' => 'vn_types_of_vendors']), [
                'code' => 'bakery',
                'name' => 'Bakery',
                'is_active' => false,
            ])
            ->assertRedirect(route('dash.lookups.index'))
            ->assertSessionHas('status');

        $row = DB::table('vn_types_of_vendors')->where('code', 'bakery')->first();
        $this->assertNotNull($row);
        $this->assertSame('Bakery', $row->name);
        $this->assertFalse((bool) $row->is_active);

        $this->actingAs($admin, 'web')
            ->put(route('dash.lookups.update', ['table' => 'vn_types_of_vendors', 'lookup' => $row->id]), [
                'code' => 'bakery_shop',
                'name' => 'Bakery Shop',
                'is_active' => true,
            ])
            ->assertRedirect(route('dash.lookups.index'))
            ->assertSessionHas('status');

        $row = DB::table('vn_types_of_vendors')->where('id', $row->id)->first();
        $this->assertSame('bakery_shop', $row->code);
        $this->assertSame('Bakery Shop', $row->name);
        $this->assertTrue((bool) $row->is_active);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.lookups.destroy', ['table' => 'vn_types_of_vendors', 'lookup' => $row->id]))
            ->assertRedirect(route('dash.lookups.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('vn_types_of_vendors', ['id' => $row->id]);
    }

    public function test_seeded_codes_are_protected_from_rename_and_delete(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000730']);
        $seeded = [
            'um_users_status' => 'active',
            'vn_types_of_vendors' => 'restaurant',
            'vn_vendors_status' => 'pending',
            'pm_products_status' => 'active',
            'pm_categories_status' => 'inactive',
            'pm_order_status' => 'delivered',
            'dr_drivers_types' => 'car',
            'dr_drivers_status' => 'suspended',
        ];

        foreach ($seeded as $table => $code) {
            $id = $this->lookupId($table, $code);

            $this->actingAs($admin, 'web')
                ->from(route('dash.lookups.edit', ['table' => $table, 'lookup' => $id]))
                ->put(route('dash.lookups.update', ['table' => $table, 'lookup' => $id]), [
                    'code' => $code.'_renamed',
                    'name' => 'Changed',
                ])
                ->assertRedirect(route('dash.lookups.edit', ['table' => $table, 'lookup' => $id]))
                ->assertSessionHasErrors('code');

            $this->assertDatabaseHas($table, ['id' => $id, 'code' => $code]);

            $this->actingAs($admin, 'web')
                ->delete(route('dash.lookups.destroy', ['table' => $table, 'lookup' => $id]))
                ->assertForbidden();

            $this->assertDatabaseHas($table, ['id' => $id, 'code' => $code]);
        }

        // Seeded names stay editable while the code remains locked.
        $activeId = $this->lookupId('um_users_status', 'active');
        $this->actingAs($admin, 'web')
            ->put(route('dash.lookups.update', ['table' => 'um_users_status', 'lookup' => $activeId]), [
                'code' => 'active',
                'name' => 'Enabled',
            ])
            ->assertRedirect(route('dash.lookups.index'));

        $this->assertDatabaseHas('um_users_status', ['id' => $activeId, 'code' => 'active', 'name' => 'Enabled']);

        // Custom items cannot claim a seeded code.
        $this->actingAs($admin, 'web')
            ->from(route('dash.lookups.create', ['table' => 'um_users_status']))
            ->post(route('dash.lookups.store', ['table' => 'um_users_status']), [
                'code' => 'suspended',
                'name' => 'Duplicate',
            ])
            ->assertRedirect(route('dash.lookups.create', ['table' => 'um_users_status']))
            ->assertSessionHasErrors('code');
    }

    public function test_unknown_tables_and_invalid_inputs_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000740']);
        $activeId = $this->lookupId('um_users_status', 'active');

        // Non-allowlisted tables are never queried, even if the name is a real table.
        $this->actingAs($admin, 'web')
            ->get(route('dash.lookups.create', ['table' => 'core_currencies']))
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->post(route('dash.lookups.store', ['table' => 'core_currencies']), [
                'code' => 'usd',
                'name' => 'US Dollar',
            ])
            ->assertNotFound();
        $this->actingAs($admin, 'web')
            ->delete(route('dash.lookups.destroy', ['table' => 'um_users_status', 'lookup' => 'abc']))
            ->assertNotFound();

        $this->actingAs($admin, 'web')
            ->from(route('dash.lookups.create', ['table' => 'pm_products_status']))
            ->post(route('dash.lookups.store', ['table' => 'pm_products_status']), [
                'code' => 'active',
                'name' => 'Duplicate',
            ])
            ->assertRedirect(route('dash.lookups.create', ['table' => 'pm_products_status']))
            ->assertSessionHasErrors('code');

        $this->actingAs($admin, 'web')
            ->from(route('dash.lookups.create', ['table' => 'pm_products_status']))
            ->post(route('dash.lookups.store', ['table' => 'pm_products_status']), [
                'code' => 'Bad Code; DROP TABLE',
                'name' => '',
            ])
            ->assertRedirect(route('dash.lookups.create', ['table' => 'pm_products_status']))
            ->assertSessionHasErrors(['code', 'name']);

        $this->assertDatabaseHas('um_users_status', ['id' => $activeId, 'code' => 'active']);
        $this->assertDatabaseCount('core_currencies', 1);
        $this->assertDatabaseCount('pm_products_status', 2);
    }
}
