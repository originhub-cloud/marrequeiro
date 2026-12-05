<?php

namespace App\Enums;

enum ForwardingStatus: string
{
    use HasOptions;

    case Preparing = 'preparing';
    case Ready = 'ready';
    case Sent = 'sent';
    case ReceiptConfirmed = 'receipt_confirmed';
    case Answered = 'answered';
    case NoResponse = 'no_response';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Preparing => 'Preparando',
            self::Ready => 'Pronto para envio',
            self::Sent => 'Enviado',
            self::ReceiptConfirmed => 'Recebimento confirmado',
            self::Answered => 'Respondido',
            self::NoResponse => 'Sem resposta',
            self::Closed => 'Encerrado',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Preparing => 'gray',
            self::Ready => 'blue',
            self::Sent => 'indigo',
            self::ReceiptConfirmed => 'amber',
            self::Answered => 'green',
            self::NoResponse => 'red',
            self::Closed => 'gray',
        };
    }

    /** Já saiu da equipe e chegou (ou deveria chegar) ao destinatário */
    public function wasSent(): bool
    {
        return in_array($this, [self::Sent, self::ReceiptConfirmed, self::Answered, self::NoResponse, self::Closed], true);
    }
}
