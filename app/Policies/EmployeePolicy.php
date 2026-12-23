<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->isAdmin($user)
            || ($user->isActive() && $user->isEmployee() && $user->employee_id === $employee->id);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $this->isAdmin($user);
    }

    public function restore(User $user, Employee $employee): bool
    {
        return $this->isAdmin($user);
    }

    public function forceDelete(User $user, Employee $employee): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->isActive() && $user->isAdmin();
    }
}
