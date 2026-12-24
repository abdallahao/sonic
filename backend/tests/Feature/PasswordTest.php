<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function latestNotificationCode(): string
    {
        $entries = [];

        foreach (Notification::sentNotifications() as $byKey) {
            foreach ($byKey as $byClass) {
                foreach ($byClass as $notifications) {
                    foreach ($notifications as $entry) {
                        $entries[] = $entry;
                    }
                }
            }
        }

        $entry = end($entries);
        $this->assertIsArray($entry);
        $this->assertInstanceOf(AnonymousNotifiable::class, $entry['notifiable']);

        $mail = $entry['notification']->toMail($entry['notifiable']);
        $this->assertSame(1, preg_match('/code is (\d{6})/', implode("\n", $mail->introLines), $matches));

        return $matches[1];
    }

    public function test_forgot_gives_generic_reply_and_issues_reset_otp_only_for_registered_mobile(): void
    {
        Notification::fake();
        $user = User::factory()->create(['mobile_no' => '0591234567']);

        $unknown = $this->postJson('/api/v1/password/forgot', ['mobile_no' => '0599999999'])
            ->assertOk()
            ->json('message');

        $this->assertDatabaseCount('um_otps', 0);
        Notification::assertCount(0);

        $known = $this->postJson('/api/v1/password/forgot', ['mobile_no' => $user->mobile_no])
            ->assertOk()
            ->json('message');

        $this->assertSame($unknown, $known);
        $this->assertDatabaseHas('um_otps', [
            'user_id' => $user->id,
            'purpose' => 'reset',
        ]);
        $this->assertDatabaseHas('um_sms_logs', [
            'user_id' => $user->id,
            'status' => 'sent',
        ]);
        Notification::assertCount(1);
    }

    public function test_reset_with_valid_reset_otp_changes_password_consumes_code_and_revokes_tokens(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'mobile_no' => '0591234567',
            'password' => 'old-password123',
        ]);
        $user->createToken('current');
        $user->createToken('other');

        $this->postJson('/api/v1/password/forgot', ['mobile_no' => $user->mobile_no])->assertOk();
        $code = $this->latestNotificationCode();

        $this->postJson('/api/v1/password/reset', [
            'mobile_no' => $user->mobile_no,
            'code' => $code,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('new-password123', $user->password));
        $this->assertFalse(Hash::check('old-password123', $user->password));
        $this->assertNotNull(Otp::query()->sole()->verified_at);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/v1/password/reset', [
            'mobile_no' => $user->mobile_no,
            'code' => $code,
            'password' => 'another-password123',
            'password_confirmation' => 'another-password123',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('new-password123', $user->refresh()->password));
    }

    public function test_reset_rejects_wrong_purpose_code_and_invalid_new_password(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'mobile_no' => '0591234567',
            'password' => 'old-password123',
        ]);
        $user->createToken('current');

        $registerCode = app(OtpService::class)->issue($user, 'register');
        $this->postJson('/api/v1/password/reset', [
            'mobile_no' => $user->mobile_no,
            'code' => $registerCode,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertUnprocessable();

        $resetCode = app(OtpService::class)->issue($user, 'reset');
        $this->postJson('/api/v1/password/reset', [
            'mobile_no' => $user->mobile_no,
            'code' => $resetCode,
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->postJson('/api/v1/password/reset', [
            'mobile_no' => $user->mobile_no,
            'code' => $resetCode,
            'password' => 'new-password123',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->postJson('/api/v1/password/reset', [
            'mobile_no' => '0599999999',
            'code' => $resetCode,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('old-password123', $user->refresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertNull(Otp::query()->where('purpose', 'reset')->sole()->verified_at);
    }

    public function test_change_requires_auth_checks_current_password_and_revokes_tokens(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password123',
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ]);
        $token = $user->createToken('current')->plainTextToken;
        $user->createToken('other');

        $this->postJson('/api/v1/password/change', [])->assertUnauthorized();

        $this->withToken($token)
            ->postJson('/api/v1/password/change', [
                'current_password' => 'wrong-password',
                'password' => 'new-password123',
                'password_confirmation' => 'new-password123',
            ])->assertUnprocessable()->assertJsonValidationErrors(['current_password']);

        $this->withToken($token)
            ->postJson('/api/v1/password/change', [
                'current_password' => 'old-password123',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('old-password123', $user->refresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withToken($token)
            ->postJson('/api/v1/password/change', [
                'current_password' => 'old-password123',
                'password' => 'new-password123',
                'password_confirmation' => 'new-password123',
            ])->assertOk();

        $this->assertTrue(Hash::check('new-password123', $user->refresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Clear cached guard so the revoked token is re-checked against DB.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_forgot_and_reset_endpoints_are_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/password/forgot', ['mobile_no' => '0599999999'])->assertOk();
        }
        $this->postJson('/api/v1/password/forgot', ['mobile_no' => '0599999999'])->assertStatus(429);
    }

    public function test_reset_endpoint_is_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/password/reset', [])->assertUnprocessable();
        }
        $this->postJson('/api/v1/password/reset', [])->assertStatus(429);
    }
}
