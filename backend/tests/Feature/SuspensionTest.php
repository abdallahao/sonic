<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuspensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function userWithStatus(?string $code): User
    {
        $user = User::factory()->create();

        if ($code !== null) {
            $user->forceFill([
                'status_id' => DB::table('um_users_status')->where('code', $code)->value('id'),
            ])->save();
        }

        return $user;
    }

    public function test_active_account_token_can_access_authenticated_routes(): void
    {
        $user = $this->userWithStatus('active');
        $token = $user->createToken('active-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJson(['id' => $user->id]);

        $this->withToken($token)
            ->getJson('/api/v1/profile')
            ->assertOk();
    }

    public function test_suspended_and_inactive_accounts_are_rejected_with_valid_tokens(): void
    {
        foreach (['suspended', 'inactive'] as $code) {
            $user = $this->userWithStatus($code);
            $token = $user->createToken($code.'-test')->plainTextToken;

            $this->withToken($token)
                ->getJson('/api/v1/me')
                ->assertForbidden();

            $this->withToken($token)
                ->getJson('/api/v1/profile')
                ->assertForbidden();

            // Guard caches auth across requests within a test.
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_missing_status_and_unverified_accounts_cannot_use_valid_tokens(): void
    {
        $unverified = $this->userWithStatus('active');
        $unverified->forceFill(['mobile_verified_at' => null])->save();
        foreach ([$this->userWithStatus(null), $unverified] as $user) {
            $token = $user->createToken('restricted')->plainTextToken;
            $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
            $this->withToken($token)->patchJson('/api/v1/profile', ['full_name' => 'Changed'])->assertForbidden();
            $this->assertSame($user->full_name, $user->fresh()->full_name);
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_status_change_takes_effect_even_with_a_cached_authenticated_user(): void
    {
        $user = $this->userWithStatus('active');
        $token = $user->createToken('cached')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        DB::table('um_users')->where('id', $user->id)->update(['status_id' => null]);
        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_register_endpoint_is_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/v1/register', [])->assertStatus(429);
    }

    public function test_public_otp_endpoints_are_throttled(): void
    {
        foreach (['/api/v1/otp/resend', '/api/v1/otp/verify'] as $uri) {
            $this->app['cache']->flush();

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->postJson($uri, [])->assertUnprocessable();
            }

            $this->postJson($uri, [])->assertStatus(429);
        }
    }
}
