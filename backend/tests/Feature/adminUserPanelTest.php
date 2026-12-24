<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Services\DriverAssignmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class adminUserPanelTest extends TestCase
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

    private function statusId(string $code): int
    {
        return (int) DB::table('um_users_status')->where('code', $code)->value('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Panel Created',
            'mobile_no' => '0599000001',
            'email' => 'created@example.test',
            'role' => 'Vendor',
            'status_id' => $this->statusId('active'),
            'password' => 'secret-pass123',
            'password_confirmation' => 'secret-pass123',
        ], $overrides);
    }

    public function test_guests_and_non_admin_panel_roles_are_rejected_from_user_routes(): void
    {
        $this->get(route('dash.users.index'))->assertRedirect(route('login'));

        $vendor = $this->activeUser('Vendor', ['mobile_no' => '0599000010']);

        $this->actingAs($vendor, 'web')
            ->get(route('dash.users.index'))
            ->assertForbidden();

        $this->actingAs($vendor, 'web')
            ->get(route('dash.users.create'))
            ->assertForbidden();

        $this->actingAs($vendor, 'web')
            ->post(route('dash.users.store'), $this->validPayload())
            ->assertForbidden();

        $target = $this->activeUser('User', ['mobile_no' => '0599000011']);

        $this->actingAs($vendor, 'web')
            ->get(route('dash.users.edit', $target))
            ->assertForbidden();

        $this->actingAs($vendor, 'web')
            ->put(route('dash.users.update', $target), $this->validPayload(['mobile_no' => $target->mobile_no]))
            ->assertForbidden();

        $this->actingAs($vendor, 'web')
            ->delete(route('dash.users.destroy', $target))
            ->assertForbidden();
    }

    public function test_index_and_forms_are_bilingual_and_never_render_secrets(): void
    {
        $admin = $this->activeUser('Admin', [
            'full_name' => 'Admin Owner',
            'mobile_no' => '0599000020',
        ]);
        $target = $this->activeUser('User', [
            'full_name' => 'Visible Target',
            'mobile_no' => '0599000021',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('dash.users.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('المستخدمون')
            ->assertSee('Visible Target')
            ->assertDontSee($admin->password, false)
            ->assertDontSee($target->password, false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.users.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Users')
            ->assertSee('Add user')
            ->assertDontSee($target->password, false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.users.create'))
            ->assertOk()
            ->assertSee('إضافة مستخدم')
            ->assertSee('name="role"', false)
            ->assertSee('name="status_id"', false)
            ->assertSee('name="password"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.users.edit', $target))
            ->assertOk()
            ->assertSee('Edit user')
            ->assertSee('Visible Target')
            ->assertSee('name="role"', false)
            ->assertSee('name="status_id"', false)
            ->assertDontSee($target->password, false);
    }

    public function test_admin_creates_verified_user_with_hashed_password_role_and_status(): void
    {
        $admin = $this->activeUser('Admin');

        $response = $this->actingAs($admin, 'web')
            ->post(route('dash.users.store'), $this->validPayload([
                'mobile_no' => '0599000030',
                'role' => 'Vendor',
                'status_id' => $this->statusId('inactive'),
            ]));

        $response->assertRedirect(route('dash.users.index'))
            ->assertSessionHas('status');

        $user = User::query()->where('mobile_no', '0599000030')->firstOrFail();

        $this->assertSame('Panel Created', $user->full_name);
        $this->assertSame('created@example.test', $user->email);
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertSame($this->statusId('inactive'), (int) $user->status_id);
        $this->assertSame('Vendor', $user->roles()->where('guard_name', 'web')->value('name'));
        $this->assertNotSame('secret-pass123', $user->password);
        $this->assertTrue(Hash::check('secret-pass123', $user->password));
    }

    public function test_admin_updates_role_status_and_password_then_deletes_user(): void
    {
        $admin = $this->activeUser('Admin');
        $target = $this->activeUser('User', ['mobile_no' => '0599000040']);

        $this->actingAs($admin, 'web')
            ->put(route('dash.users.update', $target), $this->validPayload([
                'full_name' => 'Updated Target',
                'mobile_no' => '0599000040',
                'email' => 'updated@example.test',
                'role' => 'Driver',
                'status_id' => $this->statusId('suspended'),
                'password' => 'new-secret123',
                'password_confirmation' => 'new-secret123',
            ]))
            ->assertRedirect(route('dash.users.index'))
            ->assertSessionHas('status');

        $target->refresh();
        $this->assertSame('Updated Target', $target->full_name);
        $this->assertSame('updated@example.test', $target->email);
        $this->assertSame($this->statusId('suspended'), (int) $target->status_id);
        $this->assertSame('Driver', $target->roles()->where('guard_name', 'web')->value('name'));
        $this->assertFalse(Hash::check('password123', $target->password));
        $this->assertTrue(Hash::check('new-secret123', $target->password));

        $this->actingAs($admin, 'web')
            ->delete(route('dash.users.destroy', $target))
            ->assertRedirect(route('dash.users.index'));

        $this->assertSoftDeleted('um_users', ['id' => $target->id]);
    }

    public function test_disabling_or_deleting_an_account_revokes_only_its_tokens(): void
    {
        $admin = $this->activeUser('Admin');
        $other = $this->activeUser('User');
        $other->createToken('unrelated');
        foreach (['inactive', 'suspended', 'deleted'] as $status) {
            $target = $this->activeUser('User');
            $target->createToken('phone');
            $target->createToken('tablet');
            $this->actingAs($admin, 'web');

            if ($status === 'deleted') {
                $this->delete(route('dash.users.destroy', $target))->assertRedirect(route('dash.users.index'));
            } else {
                $this->put(route('dash.users.update', $target), $this->validPayload([
                    'mobile_no' => $target->mobile_no,
                    'email' => $target->email,
                    'role' => 'User',
                    'status_id' => $this->statusId($status),
                    'password' => null,
                    'password_confirmation' => null,
                ]))->assertRedirect(route('dash.users.index'));
            }

            $this->assertSame(0, $target->tokens()->count());
            $this->assertSame(1, $other->tokens()->count());
        }
    }

    public function test_duplicate_mobile_is_rejected_on_create_and_update(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000050']);
        $target = $this->activeUser('User', ['mobile_no' => '0599000051']);

        $this->actingAs($admin, 'web')
            ->from(route('dash.users.create'))
            ->post(route('dash.users.store'), $this->validPayload([
                'mobile_no' => $admin->mobile_no,
            ]))
            ->assertRedirect(route('dash.users.create'))
            ->assertSessionHasErrors('mobile_no');

        $this->actingAs($admin, 'web')
            ->from(route('dash.users.edit', $target))
            ->put(route('dash.users.update', $target), $this->validPayload([
                'mobile_no' => $admin->mobile_no,
            ]))
            ->assertRedirect(route('dash.users.edit', $target))
            ->assertSessionHasErrors('mobile_no');

        $this->assertDatabaseCount('um_users', 2);
        $this->assertSame('0599000051', $target->refresh()->mobile_no);
    }

    public function test_admin_cannot_delete_or_demote_own_account(): void
    {
        $admin = $this->activeUser('Admin', [
            'full_name' => 'Self Admin',
            'mobile_no' => '0599000060',
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.users.destroy', $admin))
            ->assertForbidden();

        $this->assertNotSoftDeleted('um_users', ['id' => $admin->id]);

        $this->actingAs($admin, 'web')
            ->from(route('dash.users.edit', $admin))
            ->put(route('dash.users.update', $admin), $this->validPayload([
                'full_name' => 'Self Admin',
                'mobile_no' => $admin->mobile_no,
                'email' => $admin->email,
                'role' => 'User',
                'status_id' => $this->statusId('active'),
                'password' => null,
                'password_confirmation' => null,
            ]))
            ->assertRedirect(route('dash.users.edit', $admin))
            ->assertSessionHasErrors('role');

        $admin->refresh();
        $this->assertTrue($admin->hasRole('Admin', 'web'));
        $this->assertFalse($admin->hasRole('User', 'web'));
        $this->assertSame('Self Admin', $admin->full_name);
    }

    public function test_workflow_driver_sync_preserves_details_and_disables_removed_roles(): void
    {
        $this->actingAs($this->activeUser(), 'web');
        $data = $this->validPayload(['role' => 'Driver']);
        $this->post(route('dash.users.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $user = User::where('mobile_no', $data['mobile_no'])->firstOrFail();
        $driver = Driver::where('user_id', $user->id)->sole();
        $active = DB::table('dr_drivers_status')->where('code', 'active')->value('id');
        $this->assertEquals($active, $driver->status_id);
        $this->assertFalse($driver->is_online);
        $this->assertLessThan(today()->toDateString(), $driver->driving_license_ended);
        $driver->update(['is_online' => true, 'location_updated_at' => now(), 'driving_license_ended' => now()->addYear()->toDateString()]);
        $dispatch = app(DriverAssignmentService::class);
        $this->assertFalse($dispatch->eligibleDriversQuery(new Order)->where('d.id', $driver->id)->exists());
        $driver->update(['driving_license_no' => 'LICENSE-TEST', 'driving_license_ended' => now()->addYear()->toDateString(), 'is_online' => true]);
        $url = route('dash.users.update', $user);
        $this->put($url, array_replace($data, ['role' => 'Vendor']))->assertSessionHasNoErrors();
        $this->assertNotNull($driver->refresh()->deactivated);
        $this->assertFalse($driver->is_online);
        $driver->delete();
        $this->put($url, $data)->assertSessionHasNoErrors();
        $driver->refresh();
        $this->assertFalse($driver->trashed());
        $this->assertNull($driver->deactivated);
        $this->assertSame('LICENSE-TEST', $driver->driving_license_no);
        $this->assertEquals($active, $driver->status_id);
        $this->put($url, array_replace($data, ['status_id' => $this->statusId('inactive')]))->assertSessionHasNoErrors();
        $this->assertNotNull($driver->refresh()->deactivated);
        $this->assertNotEquals($active, $driver->status_id);
    }
}
