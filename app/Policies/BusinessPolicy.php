<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    /**
     * Ver el negocio: cualquier usuario con rol en ese negocio.
     */
    public function view(User $user, Business $business): bool
    {
        return $user->current_business_id === $business->id
            && $user->businessRoles()->where('business_id', $business->id)->exists();
    }

    /**
     * Actualizar el negocio: solo NEGOCIO_ADMIN de ese negocio.
     */
    public function update(User $user, Business $business): bool
    {
        return $user->current_business_id === $business->id
            && $user->hasRoleInBusiness('NEGOCIO_ADMIN', $business->id);
    }

    /**
     * Eliminar el negocio: NEGOCIO_ADMIN con permiso negocio.delete.
     */
    public function delete(User $user, Business $business): bool
    {
        return $user->current_business_id === $business->id
            && $user->hasRoleInBusiness('NEGOCIO_ADMIN', $business->id)
            && $user->hasPermissionInBusiness('negocio.delete', $business->id);
    }
}
