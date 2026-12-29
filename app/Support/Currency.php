<?php

namespace App\Support;

use InvalidArgumentException;

final class Currency
{
    public static function format(mixed $amount): string
    {
        $value = trim((string) $amount);

        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $value, $matches)) {
            throw new InvalidArgumentException('Nilai mata uang tidak valid.');
        }

        $whole = ltrim($matches[2], '0') ?: '0';
        $fraction = str_pad(substr($matches[3] ?? '', 0, 2), 2, '0');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole);

        return 'Rp '.($matches[1] === '-' ? '-' : '').$whole.','.$fraction;
    }

    public static function formatShort(mixed $amount): string
    {
        $value = trim((string) $amount);
        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $value, $matches)) {
            throw new InvalidArgumentException('Nilai mata uang tidak valid.');
        }

        $number = (float) $value;
        $absolute = abs($number);
        [$divisor, $suffix] = match (true) {
            $absolute >= 1_000_000_000_000 => [1_000_000_000_000, 'T'],
            $absolute >= 1_000_000_000 => [1_000_000_000, 'M'],
            $absolute >= 1_000_000 => [1_000_000, 'Jt'],
            default => [1, ''],
        };

        if ($suffix === '') {
            return self::format($value);
        }

        return 'Rp '.number_format($number / $divisor, 2, ',', '.').' '.$suffix;
    }
}
