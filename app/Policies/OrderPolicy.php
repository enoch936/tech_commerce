<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Order $order): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, Order $order): bool
    {
        return $this->admin($user);
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $this->staff($user);
    }
}
