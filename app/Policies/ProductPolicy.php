<?php

namespace App\Policies;

use App\Models\User;

class ProductPolicy
{
    /** CU-18 / BR-043. */
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['Administrator', 'Employee'], true);
    }
}
