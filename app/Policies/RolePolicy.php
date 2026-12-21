<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->admin($user);
    }

    public function view(User $user, Role $role): bool
    {
        return $this->admin($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Role $role): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->admin($user);
    }
}
