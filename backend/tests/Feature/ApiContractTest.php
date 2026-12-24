<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCatalog;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    use BuildsCatalog,RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_errors_are_json_even_without_accept_and_locale_resets(): void
    {
        $this->get('/api/v1/me', ['Accept-Language' => 'ar-PS,en;q=0.3'])->assertUnauthorized()->assertHeader('Content-Language', 'ar')->assertJsonPath('message', 'يلزم تسجيل الدخول.')->assertJsonStructure(['code', 'errors', 'request_id']);
        $this->get('/api/v1/missing', ['Accept-Language' => 'en'])->assertNotFound()->assertJsonPath('code', 'not_found')->assertHeader('X-Request-ID');
        $this->postJson('/api/v1/login', [])->assertUnprocessable()->assertJsonPath('code', 'validation_failed')->assertJsonValidationErrors('mobile_no');
    }

    public function test_canonical_login_and_duplicate_registration(): void
    {
        $user = $this->createBuyer(['mobile_no' => '0591234567']);
        $user->assignRole('User');
        $this->postJson('/api/v1/login', ['mobile_no' => '+970591234567', 'password' => 'password'])->assertOk()->assertJsonPath('roles.0', 'User');
        $this->postJson('/api/v1/register', ['mobile_no' => '970591234567', 'full_name' => 'Duplicate', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertUnprocessable()->assertJsonValidationErrors('mobile_no');
    }

    public function test_header_key_and_conflicting_body_key(): void
    {
        $token = $this->createBuyer()->createToken('app')->plainTextToken;
        $this->withToken($token)->withHeader('Idempotency-Key', 'retry')->postJson('/api/v1/checkout', ['address_book_id' => 1])->assertJsonValidationErrors('cart')->assertJsonMissingValidationErrors('idempotency_key');
        $this->postJson('/api/v1/checkout', ['address_book_id' => 1, 'idempotency_key' => 'conflict'])->assertJsonValidationErrors('idempotency_key');
    }
}
