<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function view(User $user, User $account): bool
    {
        return $user->is($account) || $user->hasPermission('users.view');
    }

    public function update(User $user, User $account): bool
    {
        return $user->is($account) || $user->hasPermission('users.manage');
    }
}
