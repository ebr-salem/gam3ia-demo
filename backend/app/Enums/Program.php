<?php

namespace App\Enums;

enum Program: string
{
    case OrphanSponsorship = 'orphan_sponsorship';

    case FamilyAid = 'family_aid';

    public function label(): string
    {
        return match ($this) {
            self::OrphanSponsorship => 'كفالة الأيتام',
            self::FamilyAid => 'مساعدة الأسر الفقيرة وكبار السن',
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
