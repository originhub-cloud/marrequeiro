<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use App\Notifications\BaseNotification;
use App\Notifications\ComplaintReceivedNotification;
use App\Notifications\ComplaintStatusChangedNotification;
use App\Notifications\ResponseReceivedNotification;
use App\Notifications\StaffNotification;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /** Envia ao morador: conta vinculada (interno + e-mail) ou e-mail informado (somente se habilitado) */
    public static function resident(Complaint $complaint, BaseNotification $notification): void
    {
        if ($complaint->personal_data_purged_at) {
            return;
        }

        if ($complaint->user) {
            $complaint->user->notify($notification);

            return;
        }

        if (! $complaint->is_anonymous && $complaint->reporter_email && config('voz.notifications.mail')) {
            Notification::route('mail', $complaint->reporter_email)->notify($notification);
        }
    }

    public static function complaintReceived(Complaint $complaint): void
    {
        self::resident($complaint, new ComplaintReceivedNotification($complaint));

        $isUrgent = $complaint->is_sensitive;
        self::staff(
            'complaints.view',
            new StaffNotification(
                $isUrgent ? StaffNotification::URGENT_COMPLAINT : StaffNotification::NEW_COMPLAINT,
                $isUrgent ? 'Reclamação sensível recebida' : 'Nova reclamação',
                "{$complaint->protocol} · {$complaint->title}".(($ctx = collect([$complaint->complaint_category_id ? $complaint->category->name : null, $complaint->region])->filter()->implode(', ')) ? " ({$ctx})" : ''),
                route('admin.complaints.show', $complaint),
            ),
            $complaint->is_sensitive ? 'complaints.view_sensitive' : null,
        );
    }

    public static function statusChanged(Complaint $complaint, ComplaintStatus $status): void
    {
        if ($status->notifiesResident()) {
            self::resident($complaint, new ComplaintStatusChangedNotification($complaint, $status));
        }
    }

    public static function responsePublished(Complaint $complaint): void
    {
        self::resident($complaint, new ResponseReceivedNotification($complaint));
    }

    public static function urgent(Complaint $complaint): void
    {
        self::staff('complaints.view', new StaffNotification(
            StaffNotification::URGENT_COMPLAINT,
            'Reclamação marcada como urgente',
            "{$complaint->protocol} · {$complaint->title}",
            route('admin.complaints.show', $complaint),
        ), $complaint->is_sensitive ? 'complaints.view_sensitive' : null);
    }

    /** Notifica todos os membros ativos da equipe que possuem a(s) permissão(ões) */
    public static function staff(string $permission, StaffNotification $notification, ?string $extraPermission = null): void
    {
        $users = User::withPermission($permission)->with('role')->get();
        if ($extraPermission) {
            $users = $users->filter(fn (User $u) => $u->hasPermission($extraPermission));
        }
        if ($users->isNotEmpty()) {
            Notification::send($users, $notification);
        }
    }
}
