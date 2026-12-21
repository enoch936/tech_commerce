<?php

namespace App\Policies;

use App\Models\User;

abstract class AdminPolicy
{
    protected function allows(User $user, array $roles): bool
    {
        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return true;
            }
        }

        $role = $user->role ?? null;

        if (is_string($role) && in_array(strtolower($role), $roles, true)) {
            return true;
        }

        if (is_object($role)) {
            $slug = $role->slug ?? $role->name ?? null;

            if (is_string($slug) && in_array(strtolower($slug), $roles, true)) {
                return true;
            }
        }

        foreach ($user->roles as $item) {
            $slug = $item->slug ?? $item->name ?? null;

            if (is_string($slug) && in_array(strtolower($slug), $roles, true)) {
                return true;
            }
        }

        return false;
    }

    protected function staff(User $user): bool
    {
        return $this->allows($user, ['admin', 'staff']);
    }

    protected function admin(User $user): bool
    {
        return $this->allows($user, ['admin']);
    }
}
