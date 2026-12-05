<?php

namespace App\Enums;

enum RecipientType: string
{
    use HasOptions;

    case CityHall = 'city_hall';
    case Secretariat = 'secretariat';
    case Councilor = 'councilor';
    case Radio = 'radio';
    case PublicAgency = 'public_agency';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CityHall => 'Prefeitura',
            self::Secretariat => 'Secretaria municipal',
            self::Councilor => 'Vereador(a)',
            self::Radio => 'Rádio / imprensa local',
            self::PublicAgency => 'Órgão público',
            self::Other => 'Outro',
        };
    }
}
