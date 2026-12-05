<?php

namespace App\Enums;

enum Frequency: string
{
    use HasOptions;

    case Occasional = 'occasional';
    case Recurring = 'recurring';
    case Permanent = 'permanent';

    public function label(): string
    {
        return match ($this) {
            self::Occasional => 'Ocasional',
            self::Recurring => 'Recorrente',
            self::Permanent => 'Permanente',
        };
    }
}
