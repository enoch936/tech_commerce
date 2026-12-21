<?php

namespace App\Policies;

use App\Models\User;

abstract class AdminPolicy
{
    protected function allows(User $user, array $roles): bool
    {
        if (method_exists($user, 'hasRole')) {
            foreach ($roles as $role) {
                if ($user->hasRole($role)) {
                    return true;
                }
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

        if (method_exists($user, 'roles')) {
            foreach ($user->roles as $item) {
                $slug = is_object($item) ? ($item->slug ?? $item->name ?? null) : $item;

                if (is_string($slug) && in_array(strtolower($slug), $roles, true)) {
                    return true;
                }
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
