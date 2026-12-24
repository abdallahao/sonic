<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class Money
{
    public static function cents(string|int|float $amount): int
    {
        return BigDecimal::of((string) $amount)->multipliedBy(100)->toScale(0, RoundingMode::HalfUp)->toInt();
    }

    public static function format(int $cents): string
    {
        return (string) BigDecimal::ofUnscaledValue($cents, 2);
    }

    public static function discount(int $subtotal, string|int|float $percent): int
    {
        return intdiv($subtotal * max(0, min(10000, self::cents($percent))) + 5000, 10000);
    }
}
