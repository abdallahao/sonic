<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class OrderNotificationStored implements ShouldDispatchAfterCommit
{
    public function __construct(public int $userId, public string $notificationId) {}
}
