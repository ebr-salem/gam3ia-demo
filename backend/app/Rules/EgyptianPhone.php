<?php

namespace App\Rules;

use App\Services\ArabicDigits;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EgyptianPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = ArabicDigits::normalize((string) $value);

        $isMobile = preg_match('/^01[0125]\d{8}$/', $digits) === 1;
        $isLandline = preg_match('/^0\d{7,9}$/', $digits) === 1;

        if (! $isMobile && ! $isLandline) {
            $fail('حقل :attribute ليس رقم هاتف مصرياً صحيحاً (مثال: 01012345678).');
        }
    }
}
