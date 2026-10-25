<?php

namespace App\Enums;

enum FamilyCondition: string
{
    case Critical = 'A';

    case Medium = 'B';

    case Normal = 'C';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'حرجة (A)',
            self::Medium => 'متوسطة (B)',
            self::Normal => 'عادية (C)',
        };
    }

    /**
     * The settings key holding the monthly aid amount for this condition.
     */
    public function settingsKey(): string
    {
        return 'family_aid_amount_'.strtolower($this->value);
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
