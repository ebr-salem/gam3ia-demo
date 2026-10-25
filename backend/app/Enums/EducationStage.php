<?php

namespace App\Enums;

enum EducationStage: string
{
    case Nursery = 'nursery';

    case Primary = 'primary';

    case Preparatory = 'preparatory';

    case Secondary = 'secondary';

    case University = 'university';

    case NotEnrolled = 'not_enrolled';

    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Nursery => 'روضة',
            self::Primary => 'ابتدائي',
            self::Preparatory => 'إعدادي',
            self::Secondary => 'ثانوي',
            self::University => 'جامعي',
            self::NotEnrolled => 'غير منتظم في التعليم',
            self::Other => 'أخرى',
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
