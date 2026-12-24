<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function registerPayload(): array
    {
        return [
            'full_name' => 'Otp User',
            'mobile_no' => '0591234567',
            'email' => 'otp@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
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

    public function test_register_issues_otp_but_leaves_user_unverified_without_status(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/register', $this->registerPayload());

        $response->assertCreated();

        $user = User::query()->findOrFail($response->json('id'));
        $this->assertNull($user->mobile_verified_at);
        $this->assertNull($user->status_id);
        $this->assertDatabaseHas('um_otps', ['user_id' => $user->id, 'purpose' => 'register']);
        $this->assertDatabaseHas('um_sms_logs', ['user_id' => $user->id, 'status' => 'sent']);
        Notification::assertCount(1);
    }

    public function test_verify_activates_user_once_and_rejects_replay(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/register', $this->registerPayload())->assertCreated();
        $code = $this->latestNotificationCode();

        $this->postJson('/api/v1/otp/verify', [
            'mobile_no' => '0591234567',
            'code' => $code,
        ])->assertOk();

        $user = User::query()->where('mobile_no', '0591234567')->firstOrFail();
        $activeStatusId = (int) DB::table('um_users_status')->where('code', 'active')->value('id');

        $this->assertNotNull($user->mobile_verified_at);
        $this->assertSame($activeStatusId, (int) $user->status_id);
        $this->assertNotNull(Otp::query()->sole()->verified_at);

        $verifiedAt = $user->mobile_verified_at;

        $this->postJson('/api/v1/otp/verify', [
            'mobile_no' => '0591234567',
            'code' => $code,
        ])->assertUnprocessable();

        $user->refresh();
        $this->assertTrue($user->mobile_verified_at->equalTo($verifiedAt));
        $this->assertSame($activeStatusId, (int) $user->status_id);
    }

    public function test_verify_rejects_wrong_or_malformed_code_without_activating_user(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['mobile_no' => '0591234567']);
        app(OtpService::class)->issue($user, 'register');

        $this->postJson('/api/v1/otp/verify', [
            'mobile_no' => '0591234567',
            'code' => '000000',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/otp/verify', [
            'mobile_no' => '0591234567',
            'code' => '12',
        ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

        $this->postJson('/api/v1/otp/verify', [
            'mobile_no' => 'not-a-mobile',
            'code' => '123456',
        ])->assertUnprocessable()->assertJsonValidationErrors(['mobile_no']);

        $user->refresh();
        $this->assertNull($user->mobile_verified_at);
        $this->assertNull($user->status_id);
        $this->assertNull(Otp::query()->sole()->verified_at);
    }

    public function test_resend_is_throttled_then_issues_a_new_usable_code_after_cooldown(): void
    {
        Notification::fake();
        $start = Carbon::parse('2026-01-01 12:00:00');
        $this->travelTo($start);

        $this->postJson('/api/v1/register', $this->registerPayload())->assertCreated();

        $this->postJson('/api/v1/otp/resend', ['mobile_no' => '0591234567'])
            ->assertStatus(429);

        $this->assertDatabaseCount('um_otps', 1);
        $this->assertDatabaseCount('um_sms_logs', 1);
        Notification::assertCount(1);

        $this->travelTo($start->copy()->addSeconds(60));

        $this->postJson('/api/v1/otp/resend', ['mobile_no' => '0591234567'])
            ->assertOk();

        $this->assertDatabaseCount('um_otps', 1);
        $this->assertDatabaseCount('um_sms_logs', 2);
        Notification::assertCount(2);

        $code = $this->latestNotificationCode();

        $this->postJson('/api/v1/otp/verify', [
            'mobile_no' => '0591234567',
            'code' => $code,
        ])->assertOk();

        $this->assertNotNull(User::query()->where('mobile_no', '0591234567')->firstOrFail()->mobile_verified_at);
    }

    public function test_resend_rejects_unknown_or_already_verified_mobile(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/otp/resend', ['mobile_no' => '0599999999'])
            ->assertUnprocessable();

        $user = User::factory()->create(['mobile_no' => '0591234567']);

        $this->postJson('/api/v1/otp/resend', ['mobile_no' => $user->mobile_no])
            ->assertUnprocessable();
    }
}
