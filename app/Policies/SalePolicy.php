<?php

namespace App\Policies;

use App\Models\User;

class SalePolicy
{
    public function access(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['Administrator', 'Employee'], true);
    }
}
