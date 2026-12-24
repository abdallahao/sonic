<?php

namespace App\Support;

final class Phone
{
    public static function normalized(string $input): string
    {
        if (preg_match('/^05[69][0-9]{7}$/D', $input)) {
            return '+970'.substr($input, 1);
        }

        return str_starts_with($input, '0') ? $input : '+'.ltrim($input, '+');
    }
}
