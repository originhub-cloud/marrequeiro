<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificação base.
 * - Canal "database": sempre, gravado de forma síncrona (aparece imediatamente no sino).
 * - Canal "mail": somente se VOZ_MAIL_NOTIFICATIONS=true (exige SMTP real configurado); enviado pela fila.
 * Estrutura preparada para novos canais (ex.: WhatsApp), basta incluí-los em channels().
 */
abstract class BaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract public function title(): string;

    abstract public function message(): string;

    public function url(): ?string
    {
        return null;
    }

    public function icon(): string
    {
        return 'bell';
    }

    public function via(object $notifiable): array
    {
        $channels = [];
        if (! $notifiable instanceof AnonymousNotifiable) {
            $channels[] = 'database';
        }
        if (config('voz.notifications.mail') && $this->mailAddress($notifiable)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function viaConnections(): array
    {
        return ['database' => 'sync', 'mail' => config('queue.default')];
    }

    protected function mailAddress(object $notifiable): ?string
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return $notifiable->routes['mail'] ?? null;
        }

        return $notifiable->email ?? null;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->url(),
            'icon' => $this->icon(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title().' · '.config('voz.name'))
            ->greeting('Olá!')
            ->line($this->message());

        if ($this->url()) {
            $mail->action('Ver detalhes', $this->url());
        }

        return $mail->salutation('Equipe '.config('voz.name'));
    }
}
