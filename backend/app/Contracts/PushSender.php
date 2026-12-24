<?php

namespace App\Contracts;

use App\Exceptions\InvalidDeviceToken;

interface PushSender
{
    /** @throws InvalidDeviceToken for permanently invalid registrations */
    public function send(#[\SensitiveParameter] string $deviceToken, array $payload): void;
}
