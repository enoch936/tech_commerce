<?php

namespace App\Policies;

use App\Models\StoreSetting;
use App\Models\User;

class StoreSettingPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->admin($user);
    }

    public function view(User $user, StoreSetting $setting): bool
    {
        return $this->admin($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, StoreSetting $setting): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, StoreSetting $setting): bool
    {
        return $this->admin($user);
    }
}
