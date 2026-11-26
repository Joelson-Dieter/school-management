<?php

namespace App\Support;

class Money
{
    public const CURRENCY = 'KES';

    private const ONES = [
        '', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten',
        'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen',
        'eighteen', 'nineteen',
    ];

    private const TENS = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

    public static function format($amount, bool $symbol = true): string
    {
        return ($symbol ? self::CURRENCY . ' ' : '') . number_format((float) $amount, 2);
    }

    public static function cents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * 12500.50 => "Twelve thousand five hundred shillings and fifty cents only"
     */
    public static function words($amount): string
    {
        $cents     = abs(self::cents($amount));
        $shillings = intdiv($cents, 100);
        $remainder = $cents % 100;

        $text = ucfirst(self::numberToWords($shillings)) . ' shilling' . ($shillings === 1 ? '' : 's');

        if ($remainder > 0) {
            $text .= ' and ' . self::numberToWords($remainder) . ' cent' . ($remainder === 1 ? '' : 's');
        }

        return $text . ' only';
    }

    private static function numberToWords(int $n): string
    {
        if ($n === 0) {
            return 'zero';
        }

        $parts = [];

        foreach ([1_000_000_000 => 'billion', 1_000_000 => 'million', 1_000 => 'thousand'] as $value => $name) {
            if ($n >= $value) {
                $parts[] = self::belowThousand(intdiv($n, $value)) . ' ' . $name;
                $n %= $value;
            }
        }

        if ($n > 0) {
            $parts[] = self::belowThousand($n);
        }

        return implode(' ', $parts);
    }

    private static function belowThousand(int $n): string
    {
        $words = [];

        if ($n >= 100) {
            $words[] = self::ONES[intdiv($n, 100)] . ' hundred';
            $n %= 100;

            if ($n > 0) {
                $words[] = 'and';
            }
        }

        if ($n >= 20) {
            $tens = self::TENS[intdiv($n, 10)];
            $ones = $n % 10;
            $words[] = $ones ? $tens . '-' . self::ONES[$ones] : $tens;
        } elseif ($n > 0) {
            $words[] = self::ONES[$n];
        }

        return implode(' ', $words);
    }
}