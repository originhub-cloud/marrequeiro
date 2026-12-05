<?php

namespace App\Notifications;

/**
 * Notificações para a equipe administrativa:
 * nova reclamação, reclamação urgente, nova resposta, relatório semanal, encaminhamento sem resposta.
 */
class StaffNotification extends BaseNotification
{
    public const NEW_COMPLAINT = 'new_complaint';
    public const URGENT_COMPLAINT = 'urgent_complaint';
    public const NEW_RESPONSE = 'new_response';
    public const WEEKLY_REPORT = 'weekly_report';
    public const NO_RESPONSE = 'no_response';
    public const CONTACT_MESSAGE = 'contact_message';

    public function __construct(
        public string $kind,
        public string $titleText,
        public string $messageText,
        public ?string $link = null,
    ) {}

    public function title(): string
    {
        return $this->titleText;
    }

    public function message(): string
    {
        return $this->messageText;
    }

    public function url(): ?string
    {
        return $this->link;
    }

    public function icon(): string
    {
        return match ($this->kind) {
            self::URGENT_COMPLAINT, self::NO_RESPONSE => 'alert',
            self::NEW_RESPONSE => 'message',
            self::WEEKLY_REPORT => 'file',
            default => 'inbox',
        };
    }

    public function toArray(object $notifiable): array
    {
        return parent::toArray($notifiable) + ['kind' => $this->kind];
    }
}
