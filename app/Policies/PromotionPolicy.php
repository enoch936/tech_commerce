<?php

namespace App\Policies;

use App\Models\Promotion;
use App\Models\User;

class PromotionPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Promotion $promotion): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Promotion $promotion): bool
    {
        return $this->admin($user);
    }
}
