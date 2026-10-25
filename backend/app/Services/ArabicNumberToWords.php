<?php

namespace App\Services;

/**
 * Converts a monetary amount into an Arabic tafqeet (amount in words).
 *
 * Contract examples:
 *  - 1     => فقط جنيه مصري واحد لا غير
 *  - 2     => فقط جنيهان مصريان لا غير
 *  - 5     => فقط خمسة جنيهات مصرية لا غير
 *  - 11    => فقط أحد عشر جنيهاً مصرياً لا غير
 *  - 100   => فقط مائة جنيه مصري لا غير
 *  - 1250  => فقط ألف ومائتان وخمسون جنيهاً مصرياً لا غير
 *  - 3000  => فقط ثلاثة آلاف جنيه مصري لا غير
 *  - 350.50 => فقط ثلاثمائة وخمسون جنيهاً مصرياً وخمسون قرشاً لا غير
 */
final class ArabicNumberToWords
{
    /**
     * @var list<string>
     */
    private const ONES = [
        'صفر', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة',
    ];

    /**
     * @var array<int, string>
     */
    private const TEENS = [
        10 => 'عشرة',
        11 => 'أحد عشر',
        12 => 'اثنا عشر',
        13 => 'ثلاثة عشر',
        14 => 'أربعة عشر',
        15 => 'خمسة عشر',
        16 => 'ستة عشر',
        17 => 'سبعة عشر',
        18 => 'ثمانية عشر',
        19 => 'تسعة عشر',
    ];

    /**
     * @var array<int, string>
     */
    private const TENS = [
        20 => 'عشرون',
        30 => 'ثلاثون',
        40 => 'أربعون',
        50 => 'خمسون',
        60 => 'ستون',
        70 => 'سبعون',
        80 => 'ثمانون',
        90 => 'تسعون',
    ];

    /**
     * @var array<int, string>
     */
    private const HUNDREDS = [
        100 => 'مائة',
        200 => 'مائتان',
        300 => 'ثلاثمائة',
        400 => 'أربعمائة',
        500 => 'خمسمائة',
        600 => 'ستمائة',
        700 => 'سبعمائة',
        800 => 'ثمانمائة',
        900 => 'تسعمائة',
    ];

    /**
     * Convert an amount of money into its full Arabic wording.
     */
    public static function convert(int|float|string $amount): string
    {
        $cents = (int) round(((float) $amount) * 100);

        $pounds = intdiv($cents, 100);
        $piasters = $cents % 100;

        $text = 'فقط';

        if ($pounds > 0 || $piasters === 0) {
            $text .= ' '.self::poundsPhrase($pounds);
        }

        if ($piasters > 0) {
            $piasterPhrase = match (true) {
                $piasters === 1 => 'قرش واحد',
                $piasters === 2 => 'قرشان',
                default => self::words($piasters).' '.self::countedForm($piasters, 'قرش', 'قرشان', 'قروش', 'قرشاً'),
            };

            $text .= ($pounds > 0 ? ' و' : ' ').$piasterPhrase;
        }

        return $text.' لا غير';
    }

    /**
     * Convert a non-negative integer into Arabic words (up to millions).
     */
    public static function words(int $number): string
    {
        if ($number < 0) {
            $number = abs($number);
        }

        if ($number === 0) {
            return self::ONES[0];
        }

        $chunks = [];

        $millions = intdiv($number, 1000000);
        $thousands = intdiv($number % 1000000, 1000);
        $remainder = $number % 1000;

        if ($millions > 0) {
            $chunks[] = self::scaleGroup($millions, 'مليون', 'ملايين');
        }

        if ($thousands > 0) {
            $chunks[] = self::scaleGroup($thousands, 'ألف', 'آلاف');
        }

        if ($remainder > 0) {
            $chunks[] = self::belowThousand($remainder);
        }

        return implode(' و', $chunks);
    }

    private static function scaleGroup(int $count, string $singular, string $plural): string
    {
        if ($count === 1) {
            return $singular;
        }

        if ($count === 2) {
            return $singular.'ان';
        }

        if ($count <= 10) {
            return self::words($count).' '.$plural;
        }

        return self::words($count).' '.$singular.'اً';
    }

    private static function belowThousand(int $number): string
    {
        $hundreds = intdiv($number, 100) * 100;
        $remainder = $number % 100;

        $parts = [];

        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }

        if ($remainder > 0) {
            if ($remainder < 10) {
                $parts[] = self::ONES[$remainder];
            } elseif ($remainder < 20) {
                $parts[] = self::TEENS[$remainder];
            } else {
                $units = $remainder % 10;
                $tens = intdiv($remainder, 10) * 10;

                $parts[] = ($units > 0 ? self::ONES[$units].' و' : '').self::TENS[$tens];
            }
        }

        return implode(' و', $parts);
    }

    /**
     * Arabic counted-noun agreement for the Egyptian pound.
     */
    private static function poundsPhrase(int $number): string
    {
        if ($number === 1) {
            return 'جنيه مصري واحد';
        }

        if ($number === 2) {
            return 'جنيهان مصريان';
        }

        return self::words($number).' '.self::countedForm($number, 'جنيه مصري', 'جنيهان مصريان', 'جنيهات مصرية', 'جنيهاً مصرياً');
    }

    /**
     * Returns the counted-noun form for the last two digits of the number.
     *
     * @param  string  $singular  جنيه مصري
     * @param  string  $dual  جنيهان مصريان
     * @param  string  $plural  جنيهات مصرية
     * @param  string  $accusative  جنيهاً مصرياً
     */
    private static function countedForm(int $number, string $singular, string $dual, string $plural, string $accusative): string
    {
        $lastTwo = $number % 100;

        if ($lastTwo === 0) {
            return $singular;
        }

        $units = $lastTwo % 10;
        $tens = intdiv($lastTwo, 10);

        if ($tens === 0) {
            return match (true) {
                $units === 1 => $singular,
                $units === 2 => $dual,
                default => $plural,
            };
        }

        if ($tens === 1) {
            return $units === 0 ? $plural : $accusative;
        }

        return match ($units) {
            0, 1 => $units === 0 ? $accusative : $singular,
            2 => $dual,
            default => $plural,
        };
    }
}
