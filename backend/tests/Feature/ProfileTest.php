<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProfileTest extends TestCase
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
    private function activeUser(array $overrides = []): User
    {
        $user = User::factory()->create($overrides);

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
            'email_verified_at' => now(),
        ])->save();

        $user->assignRole('User');

        return $user;
    }

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/v1/profile')->assertUnauthorized();
        $this->patchJson('/api/v1/profile', ['full_name' => 'New Name'])->assertUnauthorized();
    }

    public function test_get_profile_returns_whitelisted_fields(): void
    {
        $user = $this->activeUser([
            'full_name' => 'Old Name',
            'first_name' => 'Old',
            'last_name' => 'Name',
            'address' => 'Old Address',
            'email' => 'old@example.com',
        ]);

        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJson([
                'id' => $user->id,
                'full_name' => 'Old Name',
                'first_name' => 'Old',
                'last_name' => 'Name',
                'address' => 'Old Address',
                'mobile_no' => $user->mobile_no,
                'email' => 'old@example.com',
            ])
            ->assertJsonMissingPath('password');
    }

    public function test_patch_profile_updates_whitelisted_fields_and_clears_email_verification_on_change(): void
    {
        $user = $this->activeUser(['email' => 'old@example.com']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->patchJson('/api/v1/profile', [
                'full_name' => 'New Name',
                'first_name' => 'New',
                'last_name' => 'Person',
                'address' => 'New Address',
                'email' => 'new@example.com',
            ])
            ->assertOk()
            ->assertJson([
                'full_name' => 'New Name',
                'first_name' => 'New',
                'last_name' => 'Person',
                'address' => 'New Address',
                'email' => 'new@example.com',
                'email_verified_at' => null,
            ]);

        $user->refresh();

        $this->assertSame('New Name', $user->full_name);
        $this->assertSame('New Address', $user->address);
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_patch_profile_keeps_email_verification_when_email_is_unchanged(): void
    {
        $user = $this->activeUser(['email' => 'same@example.com']);
        $verifiedAt = $user->email_verified_at;
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->patchJson('/api/v1/profile', [
                'full_name' => 'Updated Name',
                'email' => 'same@example.com',
            ])
            ->assertOk();

        $user->refresh();

        $this->assertSame('Updated Name', $user->full_name);
        $this->assertSame($verifiedAt->toDateTimeString(), $user->email_verified_at);
    }

    public function test_patch_profile_rejects_duplicate_email(): void
    {
        $this->activeUser(['email' => 'taken@example.com']);
        $user = $this->activeUser(['email' => 'mine@example.com']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->patchJson('/api/v1/profile', ['email' => 'taken@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertSame('mine@example.com', $user->refresh()->email);
    }

    public function test_patch_profile_rejects_status_role_and_mobile_updates(): void
    {
        $user = $this->activeUser([
            'mobile_no' => '0591234567',
            'email' => 'user@example.com',
        ]);
        $token = $user->createToken('test')->plainTextToken;
        $activeId = DB::table('um_users_status')->where('code', 'active')->value('id');
        $inactiveId = DB::table('um_users_status')->where('code', 'inactive')->value('id');

        $attempts = [
            ['status' => 'inactive'],
            ['status_id' => $inactiveId],
            ['role' => 'Admin'],
            ['roles' => ['Admin']],
            ['mobile' => '0599999999'],
            ['mobile_no' => '0599999999'],
            ['mobile_verified_at' => null],
        ];

        foreach ($attempts as $payload) {
            $this->withToken($token)
                ->patchJson('/api/v1/profile', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(array_keys($payload));
        }

        $user->refresh();

        $this->assertSame($activeId, $user->status_id);
        $this->assertSame('0591234567', $user->mobile_no);
        $this->assertSame(['User'], $user->getRoleNames()->all());
        $this->assertFalse($user->hasRole('Admin'));
    }

    public function test_patch_profile_ignores_unknown_fields(): void
    {
        $user = $this->activeUser(['full_name' => 'Original']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->patchJson('/api/v1/profile', [
                'full_name' => 'Changed',
                'is_admin' => true,
                'permissions' => ['admin.access'],
            ])
            ->assertOk();

        $user->refresh();

        $this->assertSame('Changed', $user->full_name);
        $this->assertFalse($user->hasPermissionTo('admin.access'));
        $this->assertFalse($user->getPermissionsViaRoles()->contains('name', 'admin.access'));
    }
}
