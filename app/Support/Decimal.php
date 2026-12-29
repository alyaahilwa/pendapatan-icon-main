<?php

namespace App\Support;

use InvalidArgumentException;

final class Decimal
{
    public static function add(string|int|float|null ...$values): string
    {
        $result = '0';

        foreach ($values as $value) {
            $result = self::addCents($result, self::toCents($value));
        }

        return self::fromCents($result);
    }

    public static function compare(string|int|float|null $left, string|int|float|null $right): int
    {
        $leftCents = self::toCents($left);
        $rightCents = self::toCents($right);

        if ($leftCents === $rightCents) {
            return 0;
        }

        $leftNegative = str_starts_with($leftCents, '-');
        $rightNegative = str_starts_with($rightCents, '-');

        if ($leftNegative !== $rightNegative) {
            return $leftNegative ? -1 : 1;
        }

        $comparison = self::compareAbsolute(ltrim($leftCents, '-'), ltrim($rightCents, '-'));

        return $leftNegative ? -$comparison : $comparison;
    }

    public static function multiplyByInteger(string|int|float|null $value, int $multiplier): string
    {
        $cents = self::toCents($value);
        $negative = (str_starts_with($cents, '-') xor ($multiplier < 0));
        $product = self::multiplyAbsolute(ltrim($cents, '-'), (string) abs($multiplier));

        return self::fromCents($negative && $product !== '0' ? '-'.$product : $product);
    }

    public static function applyPercentage(string|int|float|null $value, string|int|float|null $percentage): string
    {
        $amountCents = self::toCents($value);
        $percentageCents = self::toCents($percentage);
        $negative = (str_starts_with($amountCents, '-') xor str_starts_with($percentageCents, '-'));
        $product = self::multiplyAbsolute(
            ltrim($amountCents, '-'),
            ltrim($percentageCents, '-'),
        );
        [$result, $remainder] = self::divideAbsoluteByInteger($product, 10000);
        if ($remainder >= 5000) {
            $result = self::addAbsolute($result, '1');
        }

        return self::fromCents($negative && $result !== '0' ? '-'.$result : $result);
    }

    private static function toCents(string|int|float|null $value): string
    {
        $value = trim((string) ($value ?? '0'));

        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $value, $matches)) {
            throw new InvalidArgumentException('Nilai desimal tidak valid.');
        }

        $whole = ltrim($matches[2], '0') ?: '0';
        $fraction = str_pad(substr($matches[3] ?? '', 0, 2), 2, '0');
        $cents = ltrim($whole.$fraction, '0') ?: '0';

        return $cents === '0' ? '0' : (($matches[1] === '-' ? '-' : '').$cents);
    }

    private static function addCents(string $left, string $right): string
    {
        $leftNegative = str_starts_with($left, '-');
        $rightNegative = str_starts_with($right, '-');
        $leftAbsolute = ltrim($left, '-');
        $rightAbsolute = ltrim($right, '-');

        if ($leftNegative === $rightNegative) {
            $sum = self::addAbsolute($leftAbsolute, $rightAbsolute);

            return $sum === '0' || ! $leftNegative ? $sum : '-'.$sum;
        }

        $comparison = self::compareAbsolute($leftAbsolute, $rightAbsolute);
        if ($comparison === 0) {
            return '0';
        }

        if ($comparison > 0) {
            $difference = self::subtractAbsolute($leftAbsolute, $rightAbsolute);

            return $leftNegative ? '-'.$difference : $difference;
        }

        $difference = self::subtractAbsolute($rightAbsolute, $leftAbsolute);

        return $rightNegative ? '-'.$difference : $difference;
    }

    private static function addAbsolute(string $left, string $right): string
    {
        $left = strrev($left);
        $right = strrev($right);
        $length = max(strlen($left), strlen($right));
        $carry = 0;
        $sum = '';

        for ($index = 0; $index < $length; $index++) {
            $digit = (isset($left[$index]) ? (int) $left[$index] : 0)
                + (isset($right[$index]) ? (int) $right[$index] : 0)
                + $carry;
            $sum .= (string) ($digit % 10);
            $carry = intdiv($digit, 10);
        }

        if ($carry > 0) {
            $sum .= (string) $carry;
        }

        return strrev($sum);
    }

    private static function subtractAbsolute(string $left, string $right): string
    {
        $left = strrev($left);
        $right = strrev($right);
        $borrow = 0;
        $difference = '';

        for ($index = 0; $index < strlen($left); $index++) {
            $digit = (int) $left[$index] - $borrow - (isset($right[$index]) ? (int) $right[$index] : 0);
            $borrow = $digit < 0 ? 1 : 0;
            $difference .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }

        return ltrim(strrev($difference), '0') ?: '0';
    }

    private static function multiplyAbsolute(string $left, string $right): string
    {
        $result = '0';
        $right = strrev($right);

        for ($index = 0; $index < strlen($right); $index++) {
            $digit = (int) $right[$index];
            $carry = 0;
            $partial = '';

            foreach (str_split(strrev($left)) as $leftDigit) {
                $product = ((int) $leftDigit * $digit) + $carry;
                $partial .= (string) ($product % 10);
                $carry = intdiv($product, 10);
            }

            if ($carry > 0) {
                $partial .= (string) $carry;
            }

            $partial = strrev($partial).str_repeat('0', $index);
            $result = self::addAbsolute($result, $partial);
        }

        return ltrim($result, '0') ?: '0';
    }

    /**
     * @return array{string, int}
     */
    private static function divideAbsoluteByInteger(string $value, int $divisor): array
    {
        $quotient = '';
        $remainder = 0;

        foreach (str_split($value) as $digit) {
            $partial = ($remainder * 10) + (int) $digit;
            $quotient .= (string) intdiv($partial, $divisor);
            $remainder = $partial % $divisor;
        }

        return [ltrim($quotient, '0') ?: '0', $remainder];
    }

    private static function compareAbsolute(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0';
        $right = ltrim($right, '0') ?: '0';

        return strlen($left) <=> strlen($right) ?: strcmp($left, $right) <=> 0;
    }

    private static function fromCents(string $cents): string
    {
        $negative = str_starts_with($cents, '-');
        $absolute = str_pad(ltrim($cents, '-'), 3, '0', STR_PAD_LEFT);
        $whole = ltrim(substr($absolute, 0, -2), '0') ?: '0';

        return ($negative ? '-' : '').$whole.'.'.substr($absolute, -2);
    }
}
