<?php

namespace Tests\Unit;

use App\Rules\EgyptianNationalId;
use PHPUnit\Framework\TestCase;

class EgyptianNationalIdTest extends TestCase
{
    private function runRule(mixed $value): ?string
    {
        $failure = null;

        (new EgyptianNationalId)->validate('national_id', $value, function (string $message) use (&$failure): void {
            $failure = $message;
        });

        return $failure;
    }

    public function test_accepts_a_valid_national_id(): void
    {
        $this->assertNull($this->runRule('29505141112325'));
    }

    public function test_accepts_arabic_indic_digits_and_spaces(): void
    {
        $this->assertNull($this->runRule(' ٢٩٥٠٥١٤١١١٢٣٢٥ '));
    }

    public function test_rejects_ids_with_a_wrong_length(): void
    {
        $message = $this->runRule('2950514111232');

        $this->assertNotNull($message);
        $this->assertStringContainsString('14 رقماً', $message);
    }

    public function test_rejects_non_numeric_values(): void
    {
        $message = $this->runRule('not-a-national-id');

        $this->assertNotNull($message);
        $this->assertStringContainsString('14 رقماً', $message);
    }

    public function test_rejects_an_unknown_century_digit(): void
    {
        $message = $this->runRule('99505141112325');

        $this->assertNotNull($message);
        $this->assertStringContainsString('ليس رقماً قومياً مصرياً صحيحاً', $message);
    }

    public function test_rejects_an_impossible_birth_date(): void
    {
        $message = $this->runRule('29513401112325');

        $this->assertNotNull($message);
        $this->assertStringContainsString('ليس رقماً قومياً مصرياً صحيحاً', $message);
    }

    public function test_rejects_an_unknown_governorate_code(): void
    {
        $message = $this->runRule('29505147712325');

        $this->assertNotNull($message);
        $this->assertStringContainsString('ليس رقماً قومياً مصرياً صحيحاً', $message);
    }
}
