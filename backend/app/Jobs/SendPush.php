<?php

namespace App\Jobs;

use App\Contracts\PushSender;
use App\Exceptions\InvalidDeviceToken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SendPush implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $userId, public string $notificationId) {}

    public function handle(PushSender $sender): void
    {
        $devices = DB::table('device_tokens as d')
            ->join('um_users as u', 'u.id', '=', 'd.user_id')
            ->join('um_users_status as s', 's.id', '=', 'u.status_id')
            ->join('personal_access_tokens as t', 't.id', '=', 'd.session_id')
            ->whereNull('u.deleted_at')->where('s.code', 'active')
            ->where('d.user_id', $this->userId)
            ->whereColumn('t.tokenable_id', 'd.user_id')
            ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now()))
            ->get(['d.id', 'd.token', 'd.session_id']);

        foreach ($devices as $device) {
            try {
                $sender->send(Crypt::decryptString($device->token), ['notification_id' => $this->notificationId]);
            } catch (InvalidDeviceToken) {
                DB::table('device_tokens')->where('id', $device->id)
                    ->where('session_id', $device->session_id)
                    ->where('user_id', $this->userId)->where('token', $device->token)->delete();
            }
        }
    }
}
