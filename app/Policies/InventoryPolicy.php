<?php

namespace App\Policies;

use App\Models\Inventory;
use App\Models\User;

class InventoryPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Inventory $inventory): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Inventory $inventory): bool
    {
        return $this->staff($user);
    }
}
