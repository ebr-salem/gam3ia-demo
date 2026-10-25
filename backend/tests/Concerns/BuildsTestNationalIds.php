<?php

namespace Tests\Concerns;

trait BuildsTestNationalIds
{
    private int $nationalIdSequence = 100;

    /**
     * Build a formally valid but fictitious national ID for a given birth date.
     *
     * @param  int  $genderDigit  odd for male, even for female
     */
    protected function nationalIdFor(string $birthDate, int $genderDigit = 2, ?string $governorate = '11'): string
    {
        [$year, $month, $day] = explode('-', $birthDate);
        $century = (int) $year >= 2000 ? '3' : '2';

        $sequence = str_pad((string) $this->nationalIdSequence++, 3, '0', STR_PAD_LEFT);

        return sprintf(
            '%s%02d%02d%02d%s%s%d%d',
            $century,
            ((int) $year) % 100,
            (int) $month,
            (int) $day,
            $governorate,
            $sequence,
            $genderDigit,
            5,
        );
    }

    /**
     * Convert Latin digits to Arabic-Indic digits.
     */
    protected function toArabicDigits(string $value): string
    {
        return strtr($value, [
            '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
            '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
        ]);
    }
}
