<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Test User',
            'mobile_no' => '0591234567',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_register_creates_user_with_hashed_password_and_user_role(): void
    {
        $response = $this->postJson('/api/v1/register', $this->payload());

        $response->assertCreated()->assertJsonStructure(['id']);

        $user = User::query()->where('mobile_no', '0591234567')->firstOrFail();

        $this->assertSame($user->id, $response->json('id'));
        $this->assertSame('Test User', $user->full_name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNull($user->mobile_verified_at);
        $this->assertTrue($user->hasRole('User'));
        $this->assertSame(['User'], $user->getRoleNames()->all());
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_register_allows_null_email(): void
    {
        $payload = $this->payload([
            'mobile_no' => '0597654321',
            'email' => null,
        ]);

        $this->postJson('/api/v1/register', $payload)->assertCreated();

        $this->assertNull(User::query()->where('mobile_no', '0597654321')->firstOrFail()->email);
    }

    public function test_register_validates_required_fields_and_password_rules(): void
    {
        $this->postJson('/api/v1/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'mobile_no', 'password']);

        $this->postJson('/api/v1/register', $this->payload([
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/v1/register', $this->payload([
            'password_confirmation' => 'other-password',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password'])
            ->assertJsonMissingValidationErrors(['email']);

        $this->assertDatabaseCount('um_users', 0);
    }

    public function test_register_rejects_invalid_mobile(): void
    {
        foreach (['123456', '1234567890123456', '05-1234567', 'abc1234567', '+'] as $mobile) {
            $this->postJson('/api/v1/register', $this->payload(['mobile_no' => $mobile]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['mobile_no']);
        }

        $this->assertDatabaseCount('um_users', 0);
    }

    public function test_register_rejects_duplicate_mobile_and_email(): void
    {
        $this->postJson('/api/v1/register', $this->payload())->assertCreated();

        $this->postJson('/api/v1/register', $this->payload([
            'email' => 'other@example.com',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mobile_no']);

        $this->postJson('/api/v1/register', $this->payload([
            'mobile_no' => '0590000000',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('um_users', 1);
    }

    public function test_register_ignores_privilege_escalation_fields(): void
    {
        $response = $this->postJson('/api/v1/register', $this->payload([
            'status_id' => 1,
            'mobile_verified_at' => now()->toDateTimeString(),
            'email_verified_at' => now()->toDateTimeString(),
            'role' => 'Admin',
            'roles' => ['Admin', 'Vendor', 'Driver'],
            'is_admin' => true,
            'permissions' => ['admin.access'],
        ]));

        $response->assertCreated();

        $user = User::query()->findOrFail($response->json('id'));

        $this->assertSame(['User'], $user->getRoleNames()->all());
        $this->assertFalse($user->hasRole(['Admin', 'Vendor', 'Driver']));
        $this->assertFalse($user->hasPermissionTo('admin.access'));
        $this->assertNull($user->status_id);
        $this->assertNull($user->mobile_verified_at);
        $this->assertNull($user->email_verified_at);
    }
}
