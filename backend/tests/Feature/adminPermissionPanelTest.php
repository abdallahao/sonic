<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class adminPermissionPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_creates_all_permissions_and_skips_existing_ones_on_repeat(): void
    {
        $this->actingAs($this->activeUser());
        $payload = ['module' => 'ads', 'actions' => ['view', 'create', 'delete']];
        $names = ['ads.create', 'ads.delete', 'ads.view'];
        $permissions = Permission::whereIn('name', $names)->orderBy('name');
        $this->assertSame(0, $permissions->count());

        $this->post('/dashboard/permissions', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $created = $permissions->pluck('name', 'id')->all();
        $this->assertSame($names, array_values($created));

        $this->post('/dashboard/permissions', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($created, $permissions->pluck('name', 'id')->all());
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

    private function createGroup(string $nameAr, string $nameEn, ?int $parentId = null, int $order = 0): int
    {
        return (int) DB::table('um_permission_groups')->insertGetId([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'parent_id' => $parentId,
            'order_no' => $order,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guests_and_non_admin_panel_roles_are_rejected_from_permission_routes(): void
    {
        $this->get(route('dash.permissions.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599000600']);
        $permission = Permission::findByName('user.access', 'web');
        $groupId = $this->createGroup('عام', 'General');

        $this->actingAs($vendor, 'web')->get(route('dash.permissions.index'))->assertForbidden();
        $this->actingAs($vendor, 'web')->get(route('dash.permissions.create'))->assertForbidden();
        $this->actingAs($vendor, 'web')->post(route('dash.permissions.store'), [
            'name' => 'reports.view',
            'label' => 'Reports',
        ])->assertForbidden();
        $this->actingAs($vendor, 'web')->get(route('dash.permissions.edit', $permission))->assertForbidden();
        $this->actingAs($vendor, 'web')->put(route('dash.permissions.update', $permission), [
            'name' => 'user.access',
            'label' => 'Changed',
        ])->assertForbidden();
        $this->actingAs($vendor, 'web')->delete(route('dash.permissions.destroy', $permission))->assertForbidden();

        $this->actingAs($vendor, 'web')->get(route('dash.permissions.groups.create'))->assertForbidden();
        $this->actingAs($vendor, 'web')->post(route('dash.permissions.groups.store'), [
            'name_ar' => 'جديدة',
            'name_en' => 'New',
        ])->assertForbidden();
        $this->actingAs($vendor, 'web')->get(route('dash.permissions.groups.edit', $groupId))->assertForbidden();
        $this->actingAs($vendor, 'web')->put(route('dash.permissions.groups.update', $groupId), [
            'name_ar' => 'معدلة',
            'name_en' => 'Updated',
        ])->assertForbidden();
        $this->actingAs($vendor, 'web')->delete(route('dash.permissions.groups.destroy', $groupId))->assertForbidden();
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000610']);
        $groupId = $this->createGroup('التقارير', 'Reports', null, 1);
        $permission = Permission::create([
            'name' => 'reports.view',
            'label' => 'View reports',
            'group_id' => $groupId,
            'guard_name' => 'web',
        ]);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.permissions.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الصلاحيات')
            ->assertSee('إضافة صلاحية')
            ->assertSee('التقارير')
            ->assertSee('admin.access')
            ->assertSee('reports.view');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.permissions.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Permissions')
            ->assertSee('Add permission')
            ->assertSee('Reports');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.permissions.create'))
            ->assertOk()
            ->assertSee('إضافة صلاحية')
            ->assertSee('name="group_id"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.permissions.edit', $permission))
            ->assertOk()
            ->assertSee('Edit permission')
            ->assertSee('name="name"', false)
            ->assertSee('name="group_id"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.permissions.groups.create'))
            ->assertOk()
            ->assertSee('Add permission group')
            ->assertSee('name="name_ar"', false)
            ->assertSee('name="parent_id"', false);
    }

    public function test_admin_creates_updates_and_deletes_custom_permission_with_group(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000620']);
        $groupId = $this->createGroup('التقارير', 'Reports');

        $this->actingAs($admin, 'web')
            ->post(route('dash.permissions.store'), [
                'name' => 'reports.view',
                'label' => 'View reports',
                'group_id' => $groupId,
            ])
            ->assertRedirect(route('dash.permissions.index'))
            ->assertSessionHas('status');

        $permission = Permission::findByName('reports.view', 'web');
        $this->assertSame('web', $permission->guard_name);
        $this->assertSame('View reports', $permission->label);
        $this->assertSame($groupId, (int) $permission->group_id);

        $this->actingAs($admin, 'web')
            ->put(route('dash.permissions.update', $permission), [
                'name' => 'reports.export',
                'label' => 'Export reports',
                'group_id' => null,
            ])
            ->assertRedirect(route('dash.permissions.index'))
            ->assertSessionHas('status');

        $permission->refresh();
        $this->assertSame('reports.export', $permission->name);
        $this->assertSame('Export reports', $permission->label);
        $this->assertNull($permission->group_id);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.permissions.destroy', $permission))
            ->assertRedirect(route('dash.permissions.index'))
            ->assertSessionHas('status');

        $this->assertNull(Permission::query()->where('name', 'reports.export')->where('guard_name', 'web')->first());
    }

    public function test_admin_manages_group_parent_hierarchy_and_rejects_cycles(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000630']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.permissions.groups.store'), [
                'name_ar' => 'التقارير',
                'name_en' => 'Reports',
                'order_no' => 1,
            ])
            ->assertRedirect(route('dash.permissions.index'))
            ->assertSessionHas('status');

        $parent = DB::table('um_permission_groups')->where('name_en', 'Reports')->first();
        $this->assertNotNull($parent);
        $this->assertNull($parent->parent_id);

        $this->actingAs($admin, 'web')
            ->post(route('dash.permissions.groups.store'), [
                'name_ar' => 'المبيعات',
                'name_en' => 'Sales',
                'parent_id' => $parent->id,
                'order_no' => 2,
            ])
            ->assertRedirect(route('dash.permissions.index'));

        $child = DB::table('um_permission_groups')->where('name_en', 'Sales')->first();
        $this->assertSame((int) $parent->id, (int) $child->parent_id);

        $this->actingAs($admin, 'web')
            ->put(route('dash.permissions.groups.update', $child->id), [
                'name_ar' => 'المبيعات',
                'name_en' => 'Sales Updated',
                'parent_id' => $parent->id,
                'order_no' => 3,
            ])
            ->assertRedirect(route('dash.permissions.index'));

        $this->assertSame('Sales Updated', DB::table('um_permission_groups')->where('id', $child->id)->value('name_en'));

        // Self-parenting and assigning a descendant as parent are rejected.
        $this->actingAs($admin, 'web')
            ->from(route('dash.permissions.groups.edit', $child->id))
            ->put(route('dash.permissions.groups.update', $child->id), [
                'name_ar' => 'المبيعات',
                'name_en' => 'Sales Updated',
                'parent_id' => $child->id,
            ])
            ->assertRedirect(route('dash.permissions.groups.edit', $child->id))
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($admin, 'web')
            ->from(route('dash.permissions.groups.edit', $parent->id))
            ->put(route('dash.permissions.groups.update', $parent->id), [
                'name_ar' => 'التقارير',
                'name_en' => 'Reports',
                'parent_id' => $child->id,
            ])
            ->assertRedirect(route('dash.permissions.groups.edit', $parent->id))
            ->assertSessionHasErrors('parent_id');

        $this->assertNull(DB::table('um_permission_groups')->where('id', $parent->id)->value('parent_id'));

        $permission = Permission::create([
            'name' => 'reports.view',
            'group_id' => $parent->id,
            'guard_name' => 'web',
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.permissions.groups.destroy', $parent->id))
            ->assertRedirect(route('dash.permissions.index'))
            ->assertSessionHas('status');

        $this->assertNull(DB::table('um_permission_groups')->where('id', $parent->id)->first());
        $this->assertNull(DB::table('um_permission_groups')->where('id', $child->id)->value('parent_id'));
        $this->assertNull($permission->refresh()->group_id);
    }

    public function test_builtin_permissions_are_protected_from_rename_delete_and_reserved_name(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000640']);

        foreach (['admin.access', 'vendor.access', 'user.access', 'driver.access'] as $name) {
            $permission = Permission::findByName($name, 'web');

            $this->actingAs($admin, 'web')
                ->from(route('dash.permissions.edit', $permission))
                ->put(route('dash.permissions.update', $permission), [
                    'name' => $name.'Renamed',
                    'label' => 'Changed',
                ])
                ->assertRedirect(route('dash.permissions.edit', $permission))
                ->assertSessionHasErrors('name');

            $this->assertSame($name, $permission->refresh()->name);

            $this->actingAs($admin, 'web')
                ->delete(route('dash.permissions.destroy', $permission))
                ->assertForbidden();

            $this->assertNotNull(Permission::query()->where('name', $name)->where('guard_name', 'web')->first());
        }

        // Built-in metadata (label/group) can still be edited while the name stays locked.
        $adminAccess = Permission::findByName('admin.access', 'web');
        $this->actingAs($admin, 'web')
            ->put(route('dash.permissions.update', $adminAccess), [
                'name' => 'admin.access',
                'label' => 'Admin panel access',
            ])
            ->assertRedirect(route('dash.permissions.index'));

        $this->assertSame('Admin panel access', $adminAccess->refresh()->label);

        $this->actingAs($admin, 'web')
            ->from(route('dash.permissions.create'))
            ->post(route('dash.permissions.store'), [
                'name' => 'admin.access',
                'label' => 'Duplicate',
            ])
            ->assertRedirect(route('dash.permissions.create'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('um_permissions', 4);
    }

    public function test_duplicate_and_unknown_group_are_rejected(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000650']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.permissions.store'), [
                'name' => 'reports.view',
                'label' => 'Reports',
            ])
            ->assertRedirect(route('dash.permissions.index'));

        $this->actingAs($admin, 'web')
            ->from(route('dash.permissions.create'))
            ->post(route('dash.permissions.store'), [
                'name' => 'reports.view',
                'label' => 'Duplicate',
            ])
            ->assertRedirect(route('dash.permissions.create'))
            ->assertSessionHasErrors('name');

        $this->actingAs($admin, 'web')
            ->from(route('dash.permissions.create'))
            ->post(route('dash.permissions.store'), [
                'name' => 'reports.export',
                'group_id' => 999999,
            ])
            ->assertRedirect(route('dash.permissions.create'))
            ->assertSessionHasErrors('group_id');

        $this->actingAs($admin, 'web')
            ->from(route('dash.permissions.groups.create'))
            ->post(route('dash.permissions.groups.store'), [
                'name_ar' => 'بدون إنجليزي',
                'name_en' => '',
            ])
            ->assertRedirect(route('dash.permissions.groups.create'))
            ->assertSessionHasErrors('name_en');

        $this->assertNull(Permission::query()->where('name', 'reports.export')->first());
    }
}
