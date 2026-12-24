<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class adminRolePanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_names_reject_markup_and_accept_arabic_and_english(): void
    {
        $this->actingAs($this->activeUser());
        $this->post('/dashboard/roles', $this->validPayload(['name' => '<"']))
            ->assertSessionHasErrors('name');
        $this->assertFalse(Role::where('name', '<"')->exists());

        foreach (['مدير متجر', 'Store_Manager'] as $name) {
            $this->post('/dashboard/roles', $this->validPayload(['name' => $name]))
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertTrue(Role::where('name', $name)->exists());
        }
    }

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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Support',
            'permissions' => ['vendor.access', 'user.access'],
        ], $overrides);
    }

    public function test_guests_and_non_admin_panel_roles_are_rejected_from_role_routes(): void
    {
        $this->get(route('dash.roles.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599000100']);
        $role = Role::findByName('User', 'web');

        $this->actingAs($vendor, 'web')->get(route('dash.roles.index'))->assertForbidden();
        $this->actingAs($vendor, 'web')->get(route('dash.roles.create'))->assertForbidden();
        $this->actingAs($vendor, 'web')->post(route('dash.roles.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($vendor, 'web')->get(route('dash.roles.edit', $role))->assertForbidden();
        $this->actingAs($vendor, 'web')->put(route('dash.roles.update', $role), $this->validPayload())->assertForbidden();
        $this->actingAs($vendor, 'web')->delete(route('dash.roles.destroy', $role))->assertForbidden();
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000110']);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.roles.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الأدوار')
            ->assertSee('Admin')
            ->assertSee('admin.access');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.roles.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Roles')
            ->assertSee('Add role');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.roles.create'))
            ->assertOk()
            ->assertSee('إضافة دور')
            ->assertSee('name="permissions[]"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.roles.edit', Role::findByName('Vendor', 'web')))
            ->assertOk()
            ->assertSee('Edit role')
            ->assertSee('protected and cannot be renamed.')
            ->assertSee('name="name"', false)
            ->assertSee('name="permissions[]"', false);
    }

    public function test_admin_creates_updates_and_deletes_custom_role_with_web_permissions(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000120']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.roles.store'), $this->validPayload([
                'name' => 'Support',
                'permissions' => ['vendor.access', 'user.access'],
            ]))
            ->assertRedirect(route('dash.roles.index'))
            ->assertSessionHas('status');

        $role = Role::findByName('Support', 'web');
        $this->assertSame('web', $role->guard_name);
        $this->assertEqualsCanonicalizing(
            ['vendor.access', 'user.access'],
            $role->permissions()->where('guard_name', 'web')->pluck('name')->all()
        );

        $this->actingAs($admin, 'web')
            ->put(route('dash.roles.update', $role), $this->validPayload([
                'name' => 'Support Lead',
                'permissions' => ['driver.access'],
            ]))
            ->assertRedirect(route('dash.roles.index'))
            ->assertSessionHas('status');

        $role->refresh();
        $this->assertSame('Support Lead', $role->name);
        $this->assertEqualsCanonicalizing(
            ['driver.access'],
            $role->permissions()->where('guard_name', 'web')->pluck('name')->all()
        );

        $this->actingAs($admin, 'web')
            ->delete(route('dash.roles.destroy', $role))
            ->assertRedirect(route('dash.roles.index'))
            ->assertSessionHas('status');

        $this->assertNull(Role::query()->where('name', 'Support Lead')->where('guard_name', 'web')->first());
    }

    public function test_builtin_roles_are_protected_from_rename_delete_and_reserved_name(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000130']);

        foreach (['Admin', 'Vendor', 'User', 'Driver', 'VendorStaff'] as $name) {
            $role = Role::findByName($name, 'web');

            $this->actingAs($admin, 'web')
                ->from(route('dash.roles.edit', $role))
                ->put(route('dash.roles.update', $role), $this->validPayload([
                    'name' => $name.'Renamed',
                    'permissions' => $name === 'Admin' ? ['admin.access'] : ['vendor.access'],
                ]))
                ->assertRedirect(route('dash.roles.edit', $role))
                ->assertSessionHasErrors('name');

            $this->assertSame($name, $role->refresh()->name);

            $this->actingAs($admin, 'web')
                ->delete(route('dash.roles.destroy', $role))
                ->assertForbidden();

            $this->assertNotNull(Role::query()->where('name', $name)->where('guard_name', 'web')->first());
        }

        $this->actingAs($admin, 'web')
            ->from(route('dash.roles.create'))
            ->post(route('dash.roles.store'), $this->validPayload(['name' => 'Admin']))
            ->assertRedirect(route('dash.roles.create'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('um_roles', 5);
    }

    public function test_admin_access_is_exclusive_to_admin_role(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000140']);
        $staff = Role::findByName('VendorStaff', 'web');
        $this->actingAs($admin, 'web')
            ->put(route('dash.roles.update', $staff), $this->validPayload([
                'name' => 'VendorStaff',
                'permissions' => ['vendor.access'],
            ]))->assertSessionHasErrors('permissions');
        $this->assertFalse($staff->refresh()->hasPermissionTo('vendor.access'));
        $vendor = Role::findByName('Vendor', 'web');

        $this->actingAs($admin, 'web')
            ->from(route('dash.roles.edit', $vendor))
            ->put(route('dash.roles.update', $vendor), $this->validPayload([
                'name' => 'Vendor',
                'permissions' => ['vendor.access', 'admin.access'],
            ]))
            ->assertRedirect(route('dash.roles.edit', $vendor))
            ->assertSessionHasErrors('permissions');

        $this->assertFalse($vendor->refresh()->hasPermissionTo('admin.access'));

        $this->actingAs($admin, 'web')
            ->from(route('dash.roles.create'))
            ->post(route('dash.roles.store'), $this->validPayload([
                'name' => 'Shadow',
                'permissions' => ['admin.access'],
            ]))
            ->assertRedirect(route('dash.roles.create'))
            ->assertSessionHasErrors('permissions');

        $this->assertNull(Role::query()->where('name', 'Shadow')->where('guard_name', 'web')->first());

        $adminRole = Role::findByName('Admin', 'web');

        $this->actingAs($admin, 'web')
            ->from(route('dash.roles.edit', $adminRole))
            ->put(route('dash.roles.update', $adminRole), $this->validPayload([
                'name' => 'Admin',
                'permissions' => ['user.access'],
            ]))
            ->assertRedirect(route('dash.roles.edit', $adminRole))
            ->assertSessionHasErrors('permissions');

        $this->assertTrue($adminRole->refresh()->hasPermissionTo('admin.access'));

        $custom = Role::create(['name' => 'Custom', 'guard_name' => 'web']);
        $custom->givePermissionTo(Permission::findByName('user.access', 'web'));

        $this->actingAs($admin, 'web')
            ->from(route('dash.roles.edit', $custom))
            ->put(route('dash.roles.update', $custom), $this->validPayload([
                'name' => 'Custom',
                'permissions' => ['admin.access'],
            ]))
            ->assertRedirect(route('dash.roles.edit', $custom))
            ->assertSessionHasErrors('permissions');

        $this->assertFalse($custom->refresh()->hasPermissionTo('admin.access'));
    }

    public function test_duplicate_and_unknown_permissions_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000150']);

        $this->actingAs($admin, 'web')
            ->from(route('dash.roles.create'))
            ->post(route('dash.roles.store'), $this->validPayload(['name' => 'Vendor']))
            ->assertRedirect(route('dash.roles.create'))
            ->assertSessionHasErrors('name');

        $this->actingAs($admin, 'web')
            ->from(route('dash.roles.create'))
            ->post(route('dash.roles.store'), $this->validPayload([
                'name' => 'Bad Permissions',
                'permissions' => ['unknown.permission'],
            ]))
            ->assertRedirect(route('dash.roles.create'))
            ->assertSessionHasErrors('permissions.0');

        $this->assertNull(Role::query()->where('name', 'Bad Permissions')->first());
    }
}
