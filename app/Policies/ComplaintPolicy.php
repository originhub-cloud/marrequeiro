<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    /** Gate::before concede tudo ao administrador; as regras abaixo valem para colaboradores e moradores. */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('complaints.view');
    }

    public function view(User $user, Complaint $complaint): bool
    {
        if (! $user->hasPermission('complaints.view')) {
            return false;
        }

        return ! $complaint->is_sensitive || $user->hasPermission('complaints.view_sensitive');
    }

    /** O próprio morador que registrou a reclamação com sua conta */
    public function viewOwn(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id !== null && $complaint->user_id === $user->id;
    }

    public function viewPersonalData(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $user->hasPermission('complaints.view_personal_data');
    }

    public function updateStatus(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $user->hasPermission('complaints.update_status');
    }

    public function assign(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $user->hasPermission('complaints.assign');
    }

    public function annotate(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $user->hasPermission('complaints.notes');
    }

    public function publish(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $user->hasPermission('complaints.publish');
    }

    public function delete(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $user->hasPermission('complaints.delete');
    }

    public function group(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $user->hasPermission('demands.manage');
    }
}
