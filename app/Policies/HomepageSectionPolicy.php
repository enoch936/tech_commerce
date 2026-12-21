<?php

namespace App\Policies;

use App\Models\HomepageSection;
use App\Models\User;

class HomepageSectionPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, HomepageSection $section): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, HomepageSection $section): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, HomepageSection $section): bool
    {
        return $this->admin($user);
    }
}
