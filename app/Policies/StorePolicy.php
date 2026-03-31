<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isSupportStaff();
    }

    public function view(User $user, Store $store): bool
    {
        return $user->canAccessStore($store);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function update(User $user, Store $store): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }

    public function delete(User $user, Store $store): bool
    {
        return $user->isSuperAdmin();
    }

    public function assignUsers(User $user, Store $store): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }
}
