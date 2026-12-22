<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->admin($user);
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $this->admin($user);
    }

    public function export(User $user): bool
    {
        return $this->admin($user);
    }

    public function revokeSession(User $user): bool
    {
        return $this->admin($user);
    }
}
