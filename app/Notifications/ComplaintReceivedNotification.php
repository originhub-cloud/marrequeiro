<?php

namespace App\Notifications;

use App\Models\Complaint;

/** Morador: reclamação recebida */
class ComplaintReceivedNotification extends BaseNotification
{
    public function __construct(public Complaint $complaint) {}

    public function title(): string
    {
        return 'Reclamação recebida';
    }

    public function message(): string
    {
        return "Sua reclamação {$this->complaint->protocol} foi registrada. Guarde o protocolo e o código de acesso para acompanhá-la.";
    }

    public function url(): ?string
    {
        return $this->complaint->user_id ? route('my-complaints.show', $this->complaint) : route('tracking.index');
    }

    public function icon(): string
    {
        return 'inbox';
    }
}
