<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Review $review): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->admin($user);
    }
}
