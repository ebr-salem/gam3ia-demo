<?php

namespace App\Services;

use App\Enums\Gender;

final class NationalIdParser
{
    public const LENGTH = 14;

    /**
     * Governorate codes accepted in digits 8-9 of an Egyptian national ID.
     */
    private const VALID_GOVERNORATE_CODES = [
        '01', '02', '03', '04',
        '11', '12', '13', '14', '15', '16', '17', '18', '19',
        '21', '22', '23', '24', '25', '26', '27', '28', '29',
        '31', '32', '33', '34', '35',
        '88',
    ];

    /**
     * Extract the birth date and gender from a national ID.
     *
     * @return array{birth_date: string, gender: string}|null null when the ID is malformed
     */
    public static function parse(string $nationalId): ?array
    {
        $digits = ArabicDigits::normalize($nationalId);

        if (preg_match('/^\d{'.self::LENGTH.'}$/', $digits) !== 1) {
            return null;
        }

        $centuryDigit = $digits[0];

        if (! in_array($centuryDigit, ['2', '3'], true)) {
            return null;
        }

        $month = (int) substr($digits, 3, 2);
        $day = (int) substr($digits, 5, 2);
        $year = ($centuryDigit === '2' ? 1900 : 2000) + (int) substr($digits, 1, 2);

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        $governorateCode = substr($digits, 7, 2);

        if (! in_array($governorateCode, self::VALID_GOVERNORATE_CODES, true)) {
            return null;
        }

        $genderDigit = (int) $digits[12];

        return [
            'birth_date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
            'gender' => $genderDigit % 2 === 1 ? Gender::Male->value : Gender::Female->value,
        ];
    }

    public static function isValid(string $nationalId): bool
    {
        return self::parse($nationalId) !== null;
    }

    /**
     * Strip spaces and convert Arabic-Indic digits so callers can compare safely.
     */
    public static function normalize(string $nationalId): string
    {
        return ArabicDigits::normalize($nationalId);
    }
}
