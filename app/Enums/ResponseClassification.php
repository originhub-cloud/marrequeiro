<?php

namespace App\Enums;

enum ResponseClassification: string
{
    use HasOptions;

    case Fulfilled = 'fulfilled';
    case Partial = 'partial';
    case NotFulfilled = 'not_fulfilled';
    case InProgress = 'in_progress';
    case NoPosition = 'no_position';

    public function label(): string
    {
        return match ($this) {
            self::Fulfilled => 'Atendida',
            self::Partial => 'Parcialmente atendida',
            self::NotFulfilled => 'Não atendida',
            self::InProgress => 'Em andamento',
            self::NoPosition => 'Sem posicionamento',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Fulfilled => 'green',
            self::Partial => 'amber',
            self::NotFulfilled => 'red',
            self::InProgress => 'indigo',
            self::NoPosition => 'gray',
        };
    }
}
