<?php

namespace App\Services;

final class ArabicDate
{
    /**
     * Gregorian month names in Arabic.
     *
     * @var list<string>
     */
    private const MONTHS = [
        1 => 'يناير',
        'فبراير',
        'مارس',
        'أبريل',
        'مايو',
        'يونيو',
        'يوليو',
        'أغسطس',
        'سبتمبر',
        'أكتوبر',
        'نوفمبر',
        'ديسمبر',
    ];

    public static function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? (string) $month;
    }
}
