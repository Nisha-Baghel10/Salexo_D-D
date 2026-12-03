<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Exact money helpers. Amounts are handled as integer paise and percentages
 * as integer basis points (9.00% = 900), so no floating point rounding
 * errors can creep into GST or totals.
 */
class Money
{
    /** "10000", "10000.5", "10000.50" -> 1000050 paise */
    public static function toPaise($amount): int
    {
        $value = trim((string) $amount);

        if (!preg_match('/^(-)?(\d+)(?:\.(\d{0,2})\d*)?$/', $value, $m)) {
            throw new InvalidArgumentException("Invalid amount [{$value}].");
        }

        $paise = ((int) $m[2]) * 100 + (int) str_pad($m[3] ?? '', 2, '0');

        return $m[1] === '-' ? -$paise : $paise;
    }

    /** 1000050 -> "10000.50" */
    public static function fromPaise(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $paise = abs($paise);

        return $sign . intdiv($paise, 100) . '.' . str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "9", "9.5", "9.00" -> 900 basis points (hundredths of a percent) */
    public static function toBasisPoints($percent): int
    {
        return self::toPaise($percent); // same 2-decimal fixed-point format
    }

    /** Percentage of an amount, rounded half up to the nearest paisa. */
    public static function percentOf(int $paise, int $basisPoints): int
    {
        return intdiv($paise * $basisPoints + 5000, 10000);
    }

    /** Like format(), but whole rupees are shown without ".00": "5,999" / "5,999.50" */
    public static function display($amount): string
    {
        $formatted = self::format($amount);

        return substr($formatted, -3) === '.00' ? substr($formatted, 0, -3) : $formatted;
    }

    /** 1000050 -> "10,000.50" (Indian digit grouping) */
    public static function format($amount): string
    {
        $paise = is_int($amount) ? $amount : self::toPaise($amount);
        [$whole, $fraction] = explode('.', self::fromPaise(abs($paise)));

        if (strlen($whole) > 3) {
            $last3 = substr($whole, -3);
            $rest = substr($whole, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $whole = $rest . ',' . $last3;
        }

        return ($paise < 0 ? '-' : '') . $whole . '.' . $fraction;
    }
}
