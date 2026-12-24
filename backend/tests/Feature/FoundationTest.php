<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_required_tables_exist(): void
    {
        $requiredTables = [
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'core_countries',
            'core_country_provinces',
            'core_currencies',
            'um_users_status',
            'um_users',
            'um_otps',
            'um_sms_logs',
            'um_permission_groups',
            'um_permissions',
            'um_roles',
            'um_model_has_permissions',
            'um_model_has_roles',
            'um_role_has_permissions',
            'vn_types_of_vendors',
            'vn_vendors_status',
            'um_admin_status_for_vendor_activities',
            'vn_vendors',
            'dr_drivers_types',
            'dr_drivers_status',
            'dr_drivers',
            'personal_access_tokens',
        ];

        foreach ($requiredTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing required table: {$table}");
        }
    }

    public function test_database_seeder_is_idempotent_and_seeds_admin_permission(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['Admin', 'Vendor', 'User', 'Driver', 'VendorStaff'],
            Role::query()->pluck('name')->all(),
        );

        $this->assertDatabaseHas('um_permissions', ['name' => 'admin.access']);

        $rolesWithAdminAccess = Role::query()
            ->whereHas('permissions', fn ($query) => $query->where('name', 'admin.access'))
            ->pluck('name')
            ->all();

        $this->assertSame(['Admin'], $rolesWithAdminAccess);
    }

    public function test_user_factory_hashes_passwords_and_protects_system_fields(): void
    {
        $user = User::factory()->create(['password' => 'plain-password']);

        $this->assertNotSame('plain-password', $user->password);
        $this->assertTrue(Hash::check('plain-password', $user->password));

        $this->assertFalse($user->isFillable('status_id'));
        $this->assertFalse($user->isFillable('mobile_verified_at'));

        $user->fill([
            'status_id' => 1,
            'mobile_verified_at' => null,
        ]);

        $this->assertNull($user->status_id);
        $this->assertNotNull($user->mobile_verified_at);
    }

    public function test_duplicate_mobile_is_rejected(): void
    {
        User::factory()->create([
            'mobile_no' => '0591234567',
            'email' => 'first@example.com',
        ]);

        $this->expectException(QueryException::class);

        User::factory()->create([
            'mobile_no' => '0591234567',
            'email' => 'second@example.com',
        ]);
    }

    public function test_me_rejects_guests_with_401(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_me_returns_id_full_name_and_roles_for_real_sanctum_token(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create([
            'full_name' => 'Bearer User',
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ]);
        $token = $user->createToken('foundation-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertExactJson([
                'id' => $user->id,
                'full_name' => 'Bearer User', 'roles' => [],
            ]);
    }
}
