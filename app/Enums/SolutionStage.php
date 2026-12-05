<?php

namespace App\Enums;

enum SolutionStage: string
{
    use HasOptions;

    case None = 'none';
    case Informed = 'informed';
    case InExecution = 'in_execution';
    case Verified = 'verified';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sem solução registrada',
            self::Informed => 'Solução informada pelo órgão',
            self::InExecution => 'Solução em execução',
            self::Verified => 'Solução verificada pela equipe',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::None => 'gray',
            self::Informed => 'amber',
            self::InExecution => 'indigo',
            self::Verified => 'green',
        };
    }
}
