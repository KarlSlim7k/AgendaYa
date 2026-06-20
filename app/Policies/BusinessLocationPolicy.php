<?php

namespace App\Policies;

use App\Models\BusinessLocation;
use App\Models\User;

class BusinessLocationPolicy
{
    public function view(User $user, BusinessLocation $businessLocation): bool
    {
        if ($businessLocation->business_id !== $user->current_business_id) {
            return false;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)) {
            return true;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return $businessLocation->id === $user->current_location_id;
        }

        return $user->hasPermissionInBusiness('empleado.read', $user->current_business_id);
    }

    public function update(User $user, BusinessLocation $businessLocation): bool
    {
        if ($businessLocation->business_id !== $user->current_business_id) {
            return false;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return $businessLocation->id === $user->current_location_id;
        }

        return $user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id);
    }

    /**
     * Crear sucursales: solo NEGOCIO_ADMIN del negocio activo.
     */
    public function create(User $user): bool
    {
        return $user->current_business_id !== null
            && $user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id);
    }

    /**
     * Eliminar sucursales: NEGOCIO_ADMIN del negocio dueño de la sucursal.
     */
    public function delete(User $user, BusinessLocation $businessLocation): bool
    {
        return $businessLocation->business_id === $user->current_business_id
            && $user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)
            && $user->hasPermissionInBusiness('sucursal.delete', $user->current_business_id);
    }
}