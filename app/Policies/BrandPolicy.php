<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;

class BrandPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Brand $brand): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, Brand $brand): bool
    {
        return $this->admin($user);
    }
}
