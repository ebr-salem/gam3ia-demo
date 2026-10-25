<?php

namespace App\Enums;

enum EligibilityStatus: string
{
    case Eligible = 'eligible';

    case Ineligible = 'ineligible';

    public function label(): string
    {
        return match ($this) {
            self::Eligible => 'مؤهل',
            self::Ineligible => 'غير مؤهل',
        };
    }

    /**
     * Values as keys and Arabic labels as values, for select inputs.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
