<?php

namespace App\Support;

use GdImage;

final class BlurHash
{
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz#$%*+,-.:;=?@[]^_{|}~';

    // Three cosine components per axis, evaluated in linear RGB.
    public static function encode(GdImage $source): string
    {
        $preview = imagecreatetruecolor(32, 32);
        imagecopyresampled($preview, $source, 0, 0, 0, 0, 32, 32, imagesx($source), imagesy($source));
        $factors = array_fill(0, 9, [0.0, 0.0, 0.0]);
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $pixel = imagecolorat($preview, $x, $y);
                $rgb = [];
                foreach ([16, 8, 0] as $shift) {
                    $v = (($pixel >> $shift) & 255) / 255;
                    $rgb[] = $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
                }
                for ($i = 0; $i < 9; $i++) {
                    $weight = ($i ? 2 : 1) * cos(M_PI * ($i % 3) * $x / 32) * cos(M_PI * intdiv($i, 3) * $y / 32) / 1024;
                    foreach ($rgb as $channel => $value) {
                        $factors[$i][$channel] += $weight * $value;
                    }
                }
            }
        }
        $dc = 0;
        foreach (array_shift($factors) as $v) {
            $s = $v <= 0.0031308 ? $v * 12.92 : 1.055 * $v ** (1 / 2.4) - 0.055;
            $dc = ($dc << 8) + (int) round($s * 255);
        }
        $peak = max(array_map('abs', array_merge(...$factors)));
        $scale = max(0, min(82, (int) floor($peak * 166 - 0.5)));
        $hash = self::base83(20, 1).self::base83($scale, 1).self::base83($dc, 4);
        foreach ($factors as $factor) {
            $ac = 0;
            foreach ($factor as $value) {
                $signed = ($value <=> 0) * sqrt(abs($value) * 166 / ($scale + 1));
                $ac = $ac * 19 + max(0, min(18, (int) floor($signed * 9 + 9.5)));
            }
            $hash .= self::base83($ac, 2);
        }

        return $hash;
    }

    private static function base83(int $number, int $length): string
    {
        $value = '';
        for ($i = 0; $i < $length; $i++) {
            $value = self::ALPHABET[$number % 83].$value;
            $number = intdiv($number, 83);
        }

        return $value;
    }
}
