<?php

namespace App\Imports\Concerns;

use Carbon\Carbon;
use DateTimeInterface;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Shared\Date;

trait ParsesDashboardRows
{
    protected function isBlankOrTotal(array $row): bool
    {
        foreach ($row as $value) {
            if (is_string($value) && strtoupper(trim($value)) === 'TOTAL') {
                return true;
            }
        }

        return collect($row)->every(fn ($value) => $value === null || trim((string) $value) === '');
    }

    protected function amount(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        if (is_float($value)) {
            $amount = rtrim(rtrim(sprintf('%.14F', $value), '0'), '.');
        } else {
            $amount = trim((string) $value);
        }

        $negative = str_starts_with($amount, '(') && str_ends_with($amount, ')');
        $negative = $negative || str_starts_with($amount, '-');
        $amount = preg_replace('/[^0-9,.]/u', '', $amount) ?? '';

        if (str_contains($amount, ',') && str_contains($amount, '.')) {
            if (strrpos($amount, ',') > strrpos($amount, '.')) {
                $amount = str_replace('.', '', $amount);
                $amount = str_replace(',', '.', $amount);
            } else {
                $amount = str_replace(',', '', $amount);
            }
        } elseif (str_contains($amount, ',')) {
            $amount = preg_match('/,\d{1,2}$/', $amount)
                ? str_replace(',', '.', $amount)
                : str_replace(',', '', $amount);
        } elseif (substr_count($amount, '.') > 1 || preg_match('/\.\d{3}$/', $amount)) {
            $amount = str_replace('.', '', $amount);
        }

        if (! preg_match('/^\d+(?:\.\d+)?$/', $amount)) {
            throw new InvalidArgumentException('Nilai nominal tidak valid: '.$value);
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        $cents = (int) str_pad(substr($fraction, 0, 2), 2, '0');

        if (isset($fraction[2]) && $fraction[2] >= '5') {
            $cents++;
        }

        if ($cents === 100) {
            $whole = (string) ((int) $whole + 1);
            $cents = 0;
        }

        if (strlen($whole) > 16) {
            throw new InvalidArgumentException('Nilai nominal melebihi batas DECIMAL(18,2).');
        }

        return ($negative ? '-' : '').$whole.'.'.str_pad((string) $cents, 2, '0', STR_PAD_LEFT);
    }

    protected function date(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        return Carbon::parse((string) $value)->toDateString();
    }

    protected function segment(mixed $value): string
    {
        $segment = strtoupper(trim((string) $value));

        if (! in_array($segment, ['PUBLIK', 'PLN'], true)) {
            throw new InvalidArgumentException('Segmen harus PUBLIK atau PLN.');
        }

        return $segment;
    }
}
