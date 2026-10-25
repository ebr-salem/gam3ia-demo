<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';

    case Operator = 'operator';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'مدير',
            self::Operator => 'موظف إدخال',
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
