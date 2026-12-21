<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

class ContactMessagePolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, ContactMessage $message): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, ContactMessage $message): bool
    {
        return $this->admin($user);
    }
}
