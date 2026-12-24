<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminDriverPanelTest extends TestCase
{
    use RefreshDatabase;

    private int $carTypeId;

    private int $motorcycleTypeId;

    private int $activeStatusId;

    private int $inactiveStatusId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->carTypeId = $this->typeId('car');
        $this->motorcycleTypeId = $this->typeId('motorcycle');
        $this->activeStatusId = $this->statusId('active');
        $this->inactiveStatusId = $this->statusId('inactive');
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

    private function typeId(string $code): int
    {
        return (int) DB::table('dr_drivers_types')->where('code', $code)->value('id');
    }

    private function statusId(string $code): int
    {
        return (int) DB::table('dr_drivers_status')->where('code', $code)->value('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(User $account, array $overrides = []): array
    {
        return array_merge([
            'user_id' => $account->id,
            'driving_license_no' => 'LIC-PANEL-001',
            'driving_license_ended' => '2030-01-01',
            'type_id' => $this->carTypeId,
            'status_id' => $this->activeStatusId,
            'location' => ['lat' => 31.95, 'lng' => 35.91],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createDriver(User $account, array $overrides = []): Driver
    {
        return Driver::create(array_merge([
            'user_id' => $account->id,
            'driving_license_no' => 'LIC-EXIST-'.$account->id,
            'driving_license_ended' => '2030-01-01',
            'type_id' => $this->carTypeId,
            'status_id' => $this->activeStatusId,
            'location' => ['lat' => 31.95, 'lng' => 35.91],
            'deactivated' => null,
        ], $overrides));
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_driver_routes(): void
    {
        $driverAccount = $this->activeUser('Driver', ['mobile_no' => '0599000300']);
        $driver = $this->createDriver($driverAccount);

        $this->get(route('dash.drivers.index'))->assertRedirect(route('login'));

        foreach (['Driver', 'Vendor'] as $index => $role) {
            $user = $this->activeUser($role, ['mobile_no' => '059900031'.$index]);

            $this->actingAs($user, 'web')
                ->get(route('dash.drivers.index'))
                ->assertForbidden();

            $this->actingAs($user, 'web')
                ->get(route('dash.drivers.create'))
                ->assertForbidden();

            $this->actingAs($user, 'web')
                ->post(route('dash.drivers.store'), $this->validPayload($driverAccount, [
                    'driving_license_no' => 'LIC-FORBIDDEN-'.$index,
                ]))
                ->assertForbidden();

            $this->actingAs($user, 'web')
                ->get(route('dash.drivers.edit', $driver))
                ->assertForbidden();

            $this->actingAs($user, 'web')
                ->put(route('dash.drivers.update', $driver), $this->validPayload($driverAccount))
                ->assertForbidden();

            $this->actingAs($user, 'web')
                ->delete(route('dash.drivers.destroy', $driver))
                ->assertForbidden();
        }

        $this->assertDatabaseCount('dr_drivers', 1);
    }

    public function test_index_and_forms_are_bilingual_ar_en(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000320']);
        $driverAccount = $this->activeUser('Driver', [
            'full_name' => 'Driver Account Owner',
            'mobile_no' => '0599000321',
        ]);
        $driver = $this->createDriver($driverAccount, ['driving_license_no' => 'LIC-VISIBLE']);

        $this->actingAs($admin, 'web')
            ->get(route('dash.drivers.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('السائقون')
            ->assertSee('إضافة سائق')
            ->assertSee('Driver Account Owner')
            ->assertSee('LIC-VISIBLE');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.drivers.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Drivers')
            ->assertSee('Add driver')
            ->assertSee('Driver Account Owner')
            ->assertSee('LIC-VISIBLE');

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.drivers.create'))
            ->assertOk()
            ->assertSee('إضافة سائق')
            ->assertSee('name="user_id"', false)
            ->assertSee('name="driving_license_no"', false)
            ->assertSee('name="driving_license_ended"', false)
            ->assertSee('name="type_id"', false)
            ->assertSee('name="status_id"', false)
            ->assertSee('name="location[lat]"', false)
            ->assertSee('name="location[lng]"', false)
            ->assertDontSee($driverAccount->password, false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.drivers.edit', $driver))
            ->assertOk()
            ->assertSee('Edit driver')
            ->assertSee('Driver Account Owner')
            ->assertSee('LIC-VISIBLE')
            ->assertSee('name="driving_license_ended"', false)
            ->assertDontSee($driverAccount->password, false);
    }

    public function test_admin_creates_driver_linked_to_driver_role_account(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000330']);
        $driverAccount = $this->activeUser('Driver', ['mobile_no' => '0599000331']);

        $this->actingAs($admin, 'web')
            ->post(route('dash.drivers.store'), $this->validPayload($driverAccount, [
                'driving_license_no' => 'LIC-CREATED',
                'driving_license_ended' => '2031-06-15',
                'type_id' => $this->motorcycleTypeId,
                'location' => ['lat' => 32.5, 'lng' => 36.2],
            ]))
            ->assertRedirect(route('dash.drivers.index'))
            ->assertSessionHas('status');

        $driver = Driver::query()->where('driving_license_no', 'LIC-CREATED')->firstOrFail();

        $this->assertSame($driverAccount->id, (int) $driver->user_id);
        $this->assertSame($this->motorcycleTypeId, (int) $driver->type_id);
        $this->assertSame($this->activeStatusId, (int) $driver->status_id);
        $this->assertSame('2031-06-15', substr((string) $driver->driving_license_ended, 0, 10));
        $this->assertSame(['lat' => 32.5, 'lng' => 36.2], $driver->location);
        $this->assertNull($driver->deactivated);
    }

    public function test_creation_rejects_non_driver_account_duplicate_account_duplicate_license_expired_license_and_bad_coordinates(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000340']);
        $linkedAccount = $this->activeUser('Driver', ['mobile_no' => '0599000341']);
        $newAccount = $this->activeUser('Driver', ['mobile_no' => '0599000342']);
        $regularUser = $this->activeUser('User', ['mobile_no' => '0599000343']);
        $this->createDriver($linkedAccount, ['driving_license_no' => 'LIC-TAKEN']);

        $rejections = [
            'non-driver account' => [
                $this->validPayload($regularUser, ['driving_license_no' => 'LIC-REJECT-1']),
                'user_id',
            ],
            'duplicate account' => [
                $this->validPayload($linkedAccount, ['driving_license_no' => 'LIC-REJECT-2']),
                'user_id',
            ],
            'duplicate license' => [
                $this->validPayload($newAccount, ['driving_license_no' => 'LIC-TAKEN']),
                'driving_license_no',
            ],
            'expired license' => [
                $this->validPayload($newAccount, [
                    'driving_license_no' => 'LIC-REJECT-3',
                    'driving_license_ended' => '2020-01-01',
                ]),
                'driving_license_ended',
            ],
            'bad coordinates' => [
                $this->validPayload($newAccount, [
                    'driving_license_no' => 'LIC-REJECT-4',
                    'lat' => 91,
                    'lng' => 181,
                ]),
                ['lat', 'lng'],
            ],
        ];

        foreach ($rejections as $case => $values) {
            [$payload, $errors] = $values;

            $this->actingAs($admin, 'web')
                ->from(route('dash.drivers.create'))
                ->post(route('dash.drivers.store'), $payload)
                ->assertRedirect(route('dash.drivers.create'))
                ->assertSessionHasErrors($errors);
        }

        $this->assertDatabaseCount('dr_drivers', 1);
        $this->assertDatabaseMissing('dr_drivers', ['driving_license_no' => 'LIC-TAKEN'] + ['user_id' => $newAccount->id]);
    }

    public function test_admin_updates_driver_and_rejects_taking_another_drivers_account_or_license(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000350']);
        $firstAccount = $this->activeUser('Driver', ['mobile_no' => '0599000351']);
        $secondAccount = $this->activeUser('Driver', ['mobile_no' => '0599000352']);
        $driver = $this->createDriver($firstAccount, ['driving_license_no' => 'LIC-FIRST']);
        $other = $this->createDriver($secondAccount, ['driving_license_no' => 'LIC-SECOND']);

        $this->actingAs($admin, 'web')
            ->from(route('dash.drivers.edit', $driver))
            ->put(route('dash.drivers.update', $driver), $this->validPayload($secondAccount, [
                'driving_license_no' => 'LIC-FIRST',
            ]))
            ->assertRedirect(route('dash.drivers.edit', $driver))
            ->assertSessionHasErrors('user_id');

        $this->actingAs($admin, 'web')
            ->from(route('dash.drivers.edit', $driver))
            ->put(route('dash.drivers.update', $driver), $this->validPayload($firstAccount, [
                'driving_license_no' => 'LIC-SECOND',
            ]))
            ->assertRedirect(route('dash.drivers.edit', $driver))
            ->assertSessionHasErrors('driving_license_no');

        $this->assertSame($firstAccount->id, (int) $driver->refresh()->user_id);
        $this->assertSame('LIC-FIRST', $driver->driving_license_no);
        $this->assertSame($secondAccount->id, (int) $other->refresh()->user_id);

        // Self-ignoring unique rules allow updating the same record without conflicts.
        $this->actingAs($admin, 'web')
            ->put(route('dash.drivers.update', $driver), $this->validPayload($firstAccount, [
                'driving_license_no' => 'LIC-FIRST',
                'type_id' => $this->motorcycleTypeId,
                'status_id' => $this->inactiveStatusId,
                'lat' => 32.75,
                'lng' => 36.4,
            ]))
            ->assertRedirect(route('dash.drivers.index'))
            ->assertSessionHas('status');

        $driver->refresh();
        $this->assertSame($this->motorcycleTypeId, (int) $driver->type_id);
        $this->assertSame($this->inactiveStatusId, (int) $driver->status_id);
        $this->assertSame(['lat' => 32.75, 'lng' => 36.4], $driver->location);
        $this->assertNotNull($driver->deactivated);

        $this->actingAs($admin, 'web')
            ->put(route('dash.drivers.update', $driver), $this->validPayload($firstAccount, [
                'driving_license_no' => 'LIC-FIRST',
                'status_id' => $this->activeStatusId,
            ]))
            ->assertRedirect(route('dash.drivers.index'));

        $this->assertNull($driver->refresh()->deactivated);
    }

    public function test_admin_soft_deletes_driver_and_hides_it_from_index(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000360']);
        $driverAccount = $this->activeUser('Driver', [
            'full_name' => 'Deleted Driver',
            'mobile_no' => '0599000361',
        ]);
        $driver = $this->createDriver($driverAccount, ['driving_license_no' => 'LIC-DELETED']);

        $this->actingAs($admin, 'web')
            ->delete(route('dash.drivers.destroy', $driver))
            ->assertRedirect(route('dash.drivers.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('dr_drivers', ['id' => $driver->id]);

        $this->actingAs($admin, 'web')
            ->get(route('dash.drivers.index'))
            ->assertOk()
            ->assertDontSee('Deleted Driver')
            ->assertDontSee('LIC-DELETED');
    }
}
