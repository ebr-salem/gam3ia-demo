<?php

namespace App\Rules;

use App\Services\NationalIdParser;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EgyptianNationalId implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = NationalIdParser::normalize((string) $value);

        if (preg_match('/^\d{'.NationalIdParser::LENGTH.'}$/', $digits) !== 1) {
            $fail('حقل :attribute يجب أن يكون رقم قومي مصري مكوّناً من 14 رقماً.');

            return;
        }

        if (NationalIdParser::parse($digits) === null) {
            $fail('حقل :attribute ليس رقماً قومياً مصرياً صحيحاً.');
        }
    }
}
