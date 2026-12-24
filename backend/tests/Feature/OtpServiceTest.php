<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PURPOSE = 'register';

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

    public function test_issue_hashes_code_expires_in_five_minutes_notifies_and_logs_metadata(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-01-01 12:00:00'));
        $user = User::factory()->create(['email' => 'otp@example.com']);

        $code = app(OtpService::class)->issue($user, self::PURPOSE);

        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $otp = Otp::query()->sole();
        $this->assertSame($user->id, $otp->user_id);
        $this->assertSame($user->mobile_no, $otp->mobile_no);
        $this->assertSame(self::PURPOSE, $otp->purpose);
        $this->assertSame(0, $otp->attempts);
        $this->assertNull($otp->verified_at);
        $this->assertNotSame($code, $otp->code_hash);
        $this->assertTrue(Hash::check($code, $otp->code_hash));
        $this->assertTrue($otp->expires_at->equalTo(Carbon::parse('2026-01-01 12:05:00')));
        $this->assertArrayNotHasKey('code_hash', $otp->toArray());

        $smsLog = DB::table('um_sms_logs')->sole();
        $this->assertSame($user->id, (int) $smsLog->user_id);
        $this->assertSame($user->mobile_no, $smsLog->mobile_no);
        $this->assertNull($smsLog->provider_reference);
        $this->assertSame('sent', $smsLog->status);
        $this->assertNotNull($smsLog->sent_at);
        $this->assertArrayNotHasKey('code', (array) $smsLog);

        $entry = $this->capturedNotification();
        $this->assertSame(['mail'], $entry['channels']);
        $this->assertInstanceOf(AnonymousNotifiable::class, $entry['notifiable']);
        $this->assertSame('otp@example.com', $entry['notifiable']->routes['mail']);

        $mail = $entry['notification']->toMail($entry['notifiable']);
        $this->assertSame('Your register verification code', $mail->subject);
        $this->assertSame('array', $mail->mailer);
        $this->assertStringContainsString($code, implode("\n", $mail->introLines));
    }

    public function test_local_delivery_is_encrypted_and_only_available_to_the_local_console(): void
    {
        config(['cache.stores.file' => ['driver' => 'array']]);
        $user = User::factory()->create();
        $this->app['env'] = 'local';
        $code = app(OtpService::class)->issue($user, self::PURPOSE);
        $key = 'local-otp:'.Otp::query()->sole()->id;
        $this->assertNotSame($code, Cache::store('file')->get($key));
        $command = "sonic:local-otp {$user->id} register";

        $this->app['env'] = 'production';
        $this->artisan($command)->assertFailed();
        $this->app['env'] = 'local';
        $this->artisan($command.' --no-interaction')->assertFailed();
        $this->artisan($command)->expectsOutput($code)->assertSuccessful();
        $this->artisan($command)->assertFailed();

        $this->travel(61)->seconds();
        app(OtpService::class)->issue($user, self::PURPOSE);
        $this->travel(5)->minutes();
        $this->artisan($command)->assertFailed();
    }

    public function test_issue_rejects_reissue_during_cooldown_then_invalidates_previous_after_it(): void
    {
        Notification::fake();
        $start = Carbon::parse('2026-01-01 12:00:00');
        $this->travelTo($start);
        $user = User::factory()->create();
        $service = app(OtpService::class);

        $firstCode = $service->issue($user, self::PURPOSE);
        $firstOtp = Otp::query()->sole();

        $this->travelTo($start->copy()->addSeconds(59));
        $this->assertNull($service->issue($user, self::PURPOSE));

        $this->assertDatabaseCount('um_otps', 1);
        $this->assertDatabaseCount('um_sms_logs', 1);
        Notification::assertCount(1);

        $this->travelTo($start->copy()->addSeconds(60));
        $secondCode = $service->issue($user, self::PURPOSE);

        $this->assertIsString($secondCode);
        $this->assertDatabaseCount('um_otps', 1);
        $this->assertDatabaseCount('um_sms_logs', 2);
        Notification::assertCount(2);
        $this->assertDatabaseMissing('um_otps', ['id' => $firstOtp->id]);

        $secondOtp = Otp::query()->sole();
        $this->assertTrue(Hash::check($secondCode, $secondOtp->code_hash));
        $this->assertTrue($service->consume($user, self::PURPOSE, $secondCode));
    }

    public function test_consume_accepts_code_once_and_rejects_wrong_code_purpose_and_reuse(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $code = $service->issue($user, self::PURPOSE);

        $this->assertFalse($service->consume($user, 'login', $code));
        $this->assertFalse($service->consume($user, self::PURPOSE, '000000'));
        $this->assertSame(1, Otp::query()->sole()->attempts);

        $this->assertTrue($service->consume($user, self::PURPOSE, $code));
        $this->assertNotNull(Otp::query()->sole()->verified_at);
        $this->assertFalse($service->consume($user, self::PURPOSE, $code));
    }

    public function test_consume_rejects_code_after_five_failed_attempts(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $code = $service->issue($user, self::PURPOSE);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->assertFalse($service->consume($user, self::PURPOSE, '000000'));
            $this->assertSame($attempt, Otp::query()->sole()->attempts);
        }

        $this->assertFalse($service->consume($user, self::PURPOSE, $code));
        $this->assertNull(Otp::query()->sole()->verified_at);
    }

    public function test_consume_rejects_expired_code(): void
    {
        Notification::fake();
        $start = Carbon::parse('2026-01-01 12:00:00');
        $this->travelTo($start);
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $code = $service->issue($user, self::PURPOSE);

        $this->travelTo($start->copy()->addMinutes(5)->addSecond());

        $this->assertFalse($service->consume($user, self::PURPOSE, $code));
        $this->assertNull(Otp::query()->sole()->verified_at);
    }

    public function test_production_denies_issue_and_consume_as_unavailable(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $code = $service->issue($user, self::PURPOSE);

        $this->app['env'] = 'production';

        try {
            $service->issue($user, self::PURPOSE);
            $this->fail('Issue must fail closed outside local/testing.');
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }

        try {
            $service->consume($user, self::PURPOSE, $code);
            $this->fail('Consume must fail closed outside local/testing.');
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }

        $this->assertDatabaseCount('um_otps', 1);
        $this->assertNull(Otp::query()->sole()->verified_at);
        $this->assertDatabaseCount('um_sms_logs', 1);
        Notification::assertCount(1);
    }

    /**
     * @return array{notification: object, channels: array<int, string>, notifiable: AnonymousNotifiable}
     */
    private function capturedNotification(): array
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

        $this->assertCount(1, $entries);

        return $entries[0];
    }
}
