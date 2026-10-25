<?php

namespace Database\Factories\Concerns;

use App\Enums\Gender;

trait BuildsEgyptianNationalId
{
    /**
     * Build a formally valid but fictitious Egyptian national ID for demos and tests.
     */
    protected function fakeNationalId(?Gender $gender = null, ?string $birthDate = null): string
    {
        $gender ??= fake()->randomElement([Gender::Male, Gender::Female]);

        $timestamp = $birthDate !== null
            ? strtotime($birthDate)
            : strtotime(fake()->dateTimeBetween('-55 years', '-1 year')->format('Y-m-d'));

        $year = (int) date('Y', $timestamp);

        $century = $year >= 2000 ? '3' : '2';
        $yearPart = date('y', $timestamp);
        $monthPart = date('m', $timestamp);
        $dayPart = date('d', $timestamp);

        $governorate = fake()->randomElement([
            '01', '02', '11', '12', '13', '14', '15', '16', '17', '19', '21', '31', '33', '88',
        ]);

        $sequence = fake()->numerify('###');
        $genderDigit = $gender === Gender::Male ? '1' : '2';
        $checkDigit = (string) fake()->numberBetween(0, 9);

        return $century.$yearPart.$monthPart.$dayPart.$governorate.$sequence.$genderDigit.$checkDigit;
    }
}
