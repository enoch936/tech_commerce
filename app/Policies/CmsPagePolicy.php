<?php

namespace App\Policies;

use App\Models\CmsPage;
use App\Models\User;

class CmsPagePolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, CmsPage $cmsPage): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, CmsPage $cmsPage): bool
    {
        return $this->admin($user);
    }
}
