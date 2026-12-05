<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    use HasOptions;

    case Received = 'received';
    case InAnalysis = 'in_analysis';
    case Organizing = 'organizing';
    case AwaitingForwarding = 'awaiting_forwarding';
    case Forwarded = 'forwarded';
    case AwaitingResponse = 'awaiting_response';
    case InResolution = 'in_resolution';
    case Resolved = 'resolved';
    case Unresolved = 'unresolved';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Recebida',
            self::InAnalysis => 'Em análise',
            self::Organizing => 'Em organização',
            self::AwaitingForwarding => 'Aguardando encaminhamento',
            self::Forwarded => 'Encaminhada',
            self::AwaitingResponse => 'Aguardando resposta',
            self::InResolution => 'Em resolução',
            self::Resolved => 'Resolvida',
            self::Unresolved => 'Não resolvida',
            self::Archived => 'Arquivada',
        };
    }

    /** Tom visual usado pelo componente <x-badge> */
    public function tone(): string
    {
        return match ($this) {
            self::Received => 'blue',
            self::InAnalysis, self::Organizing => 'amber',
            self::AwaitingForwarding, self::AwaitingResponse => 'yellow',
            self::Forwarded, self::InResolution => 'indigo',
            self::Resolved => 'green',
            self::Unresolved => 'red',
            self::Archived => 'gray',
        };
    }

    public function step(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Resolved, self::Unresolved, self::Archived], true);
    }

    /** Status que contam como "já encaminhada" para indicadores */
    public static function forwardedSet(): array
    {
        return [self::Forwarded->value, self::AwaitingResponse->value, self::InResolution->value, self::Resolved->value, self::Unresolved->value];
    }

    /** Status que disparam notificação ao morador */
    public function notifiesResident(): bool
    {
        return in_array($this, [self::InAnalysis, self::Forwarded, self::InResolution, self::Resolved, self::Unresolved], true);
    }
}
