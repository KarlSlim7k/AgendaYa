<?php

namespace Tests\Traits;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;

trait CreatesManagerUser
{
    protected function createManagerUser(Business $business, BusinessLocation $location): User
    {
        $user = User::factory()->create([
            'current_business_id' => $business->id,
            'current_location_id' => $location->id,
        ]);

        $role = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_MANAGER'],
            [
                'display_name' => 'Gerente del Negocio',
                'descripcion' => 'Gerente, CRUD de su sucursal asignada',
                'nivel_jerarquia' => 2,
            ]
        );

        BusinessUserRole::create([
            'user_id' => $user->id,
            'business_id' => $business->id,
            'role_id' => $role->id,
            'location_id' => $location->id,
            'assigned_by' => null,
            'asignado_el' => now(),
        ]);

        return $user;
    }

    protected function createAdminUser(Business $business): User
    {
        $user = User::factory()->create([
            'current_business_id' => $business->id,
        ]);

        $role = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_ADMIN'],
            [
                'display_name' => 'Administrador del Negocio',
                'descripcion' => 'Admin del tenant, CRUD completo del negocio',
                'nivel_jerarquia' => 3,
            ]
        );

        BusinessUserRole::create([
            'user_id' => $user->id,
            'business_id' => $business->id,
            'role_id' => $role->id,
            'assigned_by' => null,
            'asignado_el' => now(),
        ]);

        return $user;
    }

    protected function createStaffUser(Business $business, BusinessLocation $location): User
    {
        $user = User::factory()->create([
            'current_business_id' => $business->id,
            'current_location_id' => $location->id,
        ]);

        $role = Role::firstOrCreate(
            ['nombre' => 'NEGOCIO_STAFF'],
            [
                'display_name' => 'Staff del Negocio',
                'descripcion' => 'Empleado, ve su agenda/servicios asignados',
                'nivel_jerarquia' => 1,
            ]
        );

        BusinessUserRole::create([
            'user_id' => $user->id,
            'business_id' => $business->id,
            'role_id' => $role->id,
            'location_id' => $location->id,
            'assigned_by' => null,
            'asignado_el' => now(),
        ]);

        return $user;
    }

    protected function actingAsManager(User $manager, Business $business, BusinessLocation $location): User
    {
        $manager->update([
            'current_business_id' => $business->id,
            'current_location_id' => $location->id,
        ]);

        $this->actingAs($manager);

        return $manager;
    }
}
