<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function create(User $administrator): bool
    {
        return $administrator->can('access-administration');
    }

    /** BR-007 / BR-052. */
    public function update(User $administrator, User $employee): bool
    {
        return $this->create($administrator) && $employee->role === 'Employee' && ! $administrator->is($employee);
    }
}
