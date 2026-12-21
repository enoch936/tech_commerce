<?php

namespace App\Policies;

use App\Models\DeliveryZone;
use App\Models\User;

class DeliveryZonePolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, DeliveryZone $zone): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, DeliveryZone $zone): bool
    {
        return $this->admin($user);
    }
}
