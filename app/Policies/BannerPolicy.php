<?php

namespace App\Policies;

use App\Models\Banner;
use App\Models\User;

class BannerPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Banner $banner): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Banner $banner): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, Banner $banner): bool
    {
        return $this->admin($user);
    }
}
