<?php

namespace App\Enums;

enum ReportStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Finalized = 'finalized';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho (em revisão)',
            self::Finalized => 'Finalizado',
        };
    }

    public function tone(): string
    {
        return $this === self::Draft ? 'amber' : 'green';
    }
}
