<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, User $target): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, User $target): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->admin($user);
    }
}
