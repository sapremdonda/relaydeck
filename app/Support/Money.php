<?php

namespace App\Support;

/**
 * Formats minor-unit amounts without depending on the intl extension
 * (often missing on local PHP installs such as XAMPP).
 */
class Money
{
    private const SYMBOLS = ['INR' => '₹', 'USD' => '$', 'EUR' => '€', 'GBP' => '£'];

    public static function format(int $minor, string $currency = 'INR'): string
    {
        $major = $minor / 100;
        $decimals = fmod($major, 1.0) === 0.0 ? 0 : 2;
        $symbol = self::SYMBOLS[strtoupper($currency)] ?? strtoupper($currency).' ';

        $number = strtoupper($currency) === 'INR'
            ? self::indianGrouping($major, $decimals)
            : number_format($major, $decimals);

        return $symbol.$number;
    }

    /**
     * 1234567 → 12,34,567 (lakh grouping).
     */
    private static function indianGrouping(float $amount, int $decimals): string
    {
        $formatted = number_format($amount, $decimals, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $formatted), 2, null);

        if (strlen($whole) > 3) {
            $last3 = substr($whole, -3);
            $rest = substr($whole, 0, -3);
            $whole = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3;
        }

        return $fraction !== null ? "{$whole}.{$fraction}" : $whole;
    }
}
