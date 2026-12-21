<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->admin($user);
    }

    public function updateStatus(User $user, Product $product): bool
    {
        return $this->staff($user);
    }
}
