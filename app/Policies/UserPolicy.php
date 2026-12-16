<?php

namespace App\Policies;

use App\Models\User;

/**
 * FR-07: pengelolaan akun pengguna hanya untuk Admin Kasus.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKasus();
    }

    public function create(User $user): bool
    {
        return $user->isAdminKasus();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isAdminKasus();
    }
}
