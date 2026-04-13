<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionInBusiness('empleado.read', $user->current_business_id);
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($employee->business_id !== $user->current_business_id) {
            return false;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)) {
            return true;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return $employee->location_id === $user->current_location_id;
        }

        return $user->hasPermissionInBusiness('empleado.read', $user->current_business_id);
    }

    public function create(User $user): bool
    {
        if ($user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)) {
            return true;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return true;
        }

        return false;
    }

    public function update(User $user, Employee $employee): bool
    {
        if ($employee->business_id !== $user->current_business_id) {
            return false;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)) {
            return true;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return $employee->location_id === $user->current_location_id;
        }

        return false;
    }

    public function delete(User $user, Employee $employee): bool
    {
        if ($employee->business_id !== $user->current_business_id) {
            return false;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)) {
            return true;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return $employee->location_id === $user->current_location_id;
        }

        return false;
    }
}