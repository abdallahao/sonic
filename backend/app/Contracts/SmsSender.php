<?php

namespace App\Contracts;

interface SmsSender
{
    public function send(string $mobile, #[\SensitiveParameter] string $message): void;
}
