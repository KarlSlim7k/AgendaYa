<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionInBusiness('servicio.read', $user->current_business_id);
    }

    public function view(User $user, Service $service): bool
    {
        if ($service->business_id !== $user->current_business_id) {
            return false;
        }

        return $user->hasPermissionInBusiness('servicio.read', $user->current_business_id);
    }

    public function create(User $user): bool
    {
        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return false;
        }

        return $user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)
            || $user->hasPermissionInBusiness('servicio.create', $user->current_business_id);
    }

    public function update(User $user, Service $service): bool
    {
        if ($service->business_id !== $user->current_business_id) {
            return false;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return false;
        }

        return $user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)
            || $user->hasPermissionInBusiness('servicio.update', $user->current_business_id);
    }

    public function delete(User $user, Service $service): bool
    {
        if ($service->business_id !== $user->current_business_id) {
            return false;
        }

        if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return false;
        }

        return $user->hasRoleInBusiness('NEGOCIO_ADMIN', $user->current_business_id)
            || $user->hasPermissionInBusiness('servicio.delete', $user->current_business_id);
    }
}