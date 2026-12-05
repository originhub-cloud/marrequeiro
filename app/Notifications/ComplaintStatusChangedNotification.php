<?php

namespace App\Notifications;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;

/** Morador: em análise, encaminhada, em resolução, resolvida… */
class ComplaintStatusChangedNotification extends BaseNotification
{
    public function __construct(public Complaint $complaint, public ComplaintStatus $status) {}

    public function title(): string
    {
        return match ($this->status) {
            ComplaintStatus::InAnalysis => 'Sua reclamação está em análise',
            ComplaintStatus::Forwarded => 'Sua reclamação foi encaminhada',
            ComplaintStatus::Resolved => 'Problema solucionado',
            default => 'Atualização na sua reclamação',
        };
    }

    public function message(): string
    {
        return "A reclamação {$this->complaint->protocol} (\"{$this->complaint->title}\") agora está com o status: {$this->status->label()}.";
    }

    public function url(): ?string
    {
        return $this->complaint->user_id ? route('my-complaints.show', $this->complaint) : route('tracking.index');
    }

    public function icon(): string
    {
        return $this->status === ComplaintStatus::Resolved ? 'check' : 'refresh';
    }
}
