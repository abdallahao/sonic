<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthTest extends TestCase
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
    private function activeUser(string $role = 'User', array $overrides = []): User
    {
        $user = User::factory()->create($overrides);

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    public function test_active_verified_user_and_driver_can_login_with_sanctum_token(): void
    {
        foreach (['User', 'Driver'] as $index => $role) {
            $user = $this->activeUser($role, [
                'mobile_no' => '059123456'.$index,
                'password' => 'password123',
            ]);

            $response = $this->postJson('/api/v1/login', [
                'mobile_no' => $user->mobile_no,
                'password' => 'password123',
            ]);

            $response->assertOk()->assertJsonStructure(['token', 'token_type']);

            $this->assertDatabaseHas('personal_access_tokens', [
                'tokenable_id' => $user->id,
                'tokenable_type' => User::class,
            ]);

            // Reset the cached guard between token checks within the same app instance.
            $this->app['auth']->forgetGuards();

            $this->withToken($response->json('token'))
                ->getJson('/api/v1/me')
                ->assertOk()
                ->assertJson(['id' => $user->id]);
        }
    }

    public function test_login_rejects_bad_credentials_unverified_and_inactive_users(): void
    {
        $active = $this->activeUser('User', ['mobile_no' => '0591111111', 'password' => 'password123']);
        $unverified = $this->activeUser('User', [
            'mobile_no' => '0592222222',
            'password' => 'password123',
            'mobile_verified_at' => null,
        ]);
        $inactive = $this->activeUser('User', ['mobile_no' => '0593333333', 'password' => 'password123']);
        $inactive->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'inactive')->value('id'),
        ])->save();

        $this->postJson('/api/v1/login', [
            'mobile_no' => $active->mobile_no,
            'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonValidationErrors(['mobile_no']);

        $this->postJson('/api/v1/login', [
            'mobile_no' => '0599999999',
            'password' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['mobile_no']);

        foreach ([$unverified, $inactive] as $user) {
            $this->postJson('/api/v1/login', [
                'mobile_no' => $user->mobile_no,
                'password' => 'password123',
            ])->assertUnprocessable()->assertJsonValidationErrors(['mobile_no']);
        }

        $this->postJson('/api/v1/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mobile_no', 'password']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_rejects_roles_outside_user_and_driver(): void
    {
        foreach (['Admin', 'Vendor'] as $index => $role) {
            $user = $this->activeUser($role, [
                'mobile_no' => '059444444'.$index,
                'password' => 'password123',
            ]);

            $this->postJson('/api/v1/login', [
                'mobile_no' => $user->mobile_no,
                'password' => 'password123',
            ])->assertUnprocessable()->assertJsonValidationErrors(['mobile_no']);
        }

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/login', [
                'mobile_no' => '0591234567',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', [
            'mobile_no' => '0591234567',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_logout_revokes_only_the_current_token_and_requires_auth(): void
    {
        $user = $this->activeUser('User', ['password' => 'password123']);
        $current = $user->createToken('current')->plainTextToken;
        $other = $user->createToken('other')->plainTextToken;

        $this->postJson('/api/v1/logout')
            ->assertUnauthorized();

        $this->withToken($current)
            ->postJson('/api/v1/logout')
            ->assertOk();

        // Clear cached guard so revoked and remaining tokens are re-checked against DB.
        $this->app['auth']->forgetGuards();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'current']);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'other']);

        $this->withToken($current)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/v1/me')->assertOk();
    }
}
