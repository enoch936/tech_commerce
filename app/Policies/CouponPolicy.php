<?php

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;

class CouponPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $this->admin($user);
    }
}
