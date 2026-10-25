<?php

namespace App\Enums;

enum SheetStatus: string
{
    case Draft = 'draft';

    case Finalized = 'finalized';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Finalized => 'معتمد',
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
