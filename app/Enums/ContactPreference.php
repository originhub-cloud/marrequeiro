<?php

namespace App\Enums;

enum ContactPreference: string
{
    use HasOptions;

    case None = 'none';
    case Phone = 'phone';
    case Whatsapp = 'whatsapp';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Prefiro não ser contatado(a)',
            self::Phone => 'Ligação telefônica',
            self::Whatsapp => 'WhatsApp',
            self::Email => 'E-mail',
        };
    }
}
