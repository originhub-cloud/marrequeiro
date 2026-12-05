<?php

namespace App\Enums;

enum ForwardingChannel: string
{
    use HasOptions;

    case Email = 'email';
    case Letter = 'letter';
    case InPerson = 'in_person';
    case Protocol = 'protocol';
    case Whatsapp = 'whatsapp';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'E-mail',
            self::Letter => 'Ofício / correspondência',
            self::InPerson => 'Entrega presencial',
            self::Protocol => 'Protocolo em órgão público',
            self::Whatsapp => 'WhatsApp',
            self::Other => 'Outro',
        };
    }
}
