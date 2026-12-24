<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\Otp;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class OtpService
{
    private const TTL_MINUTES = 5;

    private const COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    /**
     * Issue a fresh six-digit code, returning null while the cooldown is active.
     */
    public function issue(User $user, string $purpose): ?string
    {
        $this->ensureDelivery();

        $code = (string) random_int(100000, 999999);

        $otp = DB::transaction(function () use ($user, $purpose, $code): ?Otp {
            // Lock the stable parent row so concurrent first issues cannot both pass the cooldown.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $latest = Otp::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($latest && $latest->created_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
                return null;
            }

            // Only one active code per user and purpose; drop every prior row.
            Otp::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->delete();

            return Otp::query()->create([
                'user_id' => $user->id,
                'mobile_no' => $user->mobile_no,
                'code_hash' => Hash::make($code),
                'purpose' => $purpose,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);
        });

        if ($otp === null) {
            return null;
        }

        $this->deliver($user, $otp, $code);

        return $code;
    }

    /**
     * Atomically verify and consume the active code once.
     */
    public function consume(User $user, string $purpose, string $code): bool
    {
        $this->ensureDelivery();

        return DB::transaction(function () use ($user, $purpose, $code): bool {
            $otp = Otp::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('attempts');

                return false;
            }

            $otp->forceFill(['verified_at' => now()])->save();

            return true;
        });
    }

    /**
     * Fail closed until a real SMS provider is configured; simulation is local/testing only.
     */
    public function ensureDelivery(): void
    {
        abort_unless(app()->environment(['local', 'testing']) || app()->bound(SmsSender::class), 503, 'OTP delivery is not configured.');
    }

    private function deliver(User $user, Otp $otp, string $code): void
    {
        if (app()->environment('local')) {
            // Local CLI inbox only. No plaintext in logs, API responses or database rows.
            $stored = Cache::store('file')->put("local-otp:{$otp->id}", Crypt::encryptString($code), $otp->expires_at);
            abort_unless($stored, 503, 'Local verification inbox unavailable.');
        } elseif (app()->environment('testing')) {
            $recipient = $user->email ?: (string) config('mail.from.address');
            Notification::route('mail', $recipient)->notify(
                new class($otp->purpose, $code) extends BaseNotification
                {
                    public function __construct(
                        private readonly string $purpose,
                        private readonly string $code,
                    ) {}

                    /**
                     * @return array<int, string>
                     */
                    public function via(object $notifiable): array
                    {
                        return ['mail'];
                    }

                    public function toMail(object $notifiable): MailMessage
                    {
                        return (new MailMessage)
                            ->mailer('array')
                            ->subject("Your {$this->purpose} verification code")
                            ->line("Your verification code is {$this->code}.")
                            ->line('This code expires in 5 minutes.');
                    }
                }
            );
        }

        if (! app()->environment(['local', 'testing'])) {
            app(SmsSender::class)->send(Phone::normalized($user->mobile_no), "Your Sonic verification code is {$code}. Valid for 5 minutes.");
        }
        // SMS audit metadata only; the raw code must never be stored here.
        DB::table('um_sms_logs')->insert([
            'user_id' => $user->id,
            'mobile_no' => $user->mobile_no,
            'provider_reference' => null,
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
