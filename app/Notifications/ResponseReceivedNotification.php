<?php

namespace App\Notifications;

use App\Models\Complaint;

/** Morador: resposta pública registrada para sua reclamação */
class ResponseReceivedNotification extends BaseNotification
{
    public function __construct(public Complaint $complaint) {}

    public function title(): string
    {
        return 'Resposta recebida';
    }

    public function message(): string
    {
        return "Há uma nova resposta dos responsáveis sobre a reclamação {$this->complaint->protocol}.";
    }

    public function url(): ?string
    {
        return $this->complaint->user_id ? route('my-complaints.show', $this->complaint) : route('tracking.index');
    }

    public function icon(): string
    {
        return 'message';
    }
}
