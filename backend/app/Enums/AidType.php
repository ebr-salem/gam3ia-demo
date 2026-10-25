<?php

namespace App\Enums;

enum AidType: string
{
    case InKind = 'in_kind';

    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::InKind => 'عيني',
            self::Cash => 'نقدي',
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
