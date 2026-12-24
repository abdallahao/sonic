<?php

namespace App\Listeners;

use App\Contracts\PushSender;
use App\Events\OrderNotificationStored;
use App\Jobs\SendPush;

final class QueueOrderPush
{
    public function handle(OrderNotificationStored $event): void
    {
        if (app()->bound(PushSender::class)) {
            SendPush::dispatch($event->userId, $event->notificationId)->afterCommit();
        }
    }
}
