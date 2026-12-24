<?php

namespace App\Contracts;

interface PaymentGateway
{
    public function initiate(int $orderId, int $amountCents, string $currency, string $idempotencyKey): array;

    public function verifyWebhook(#[\SensitiveParameter] string $body, array $headers): array;
}
