<?php

namespace App\Services;

use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use App\Support\ColumnResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffManagementService
{
    public function listLocationStaff(int $businessId, int $locationId, ?string $search = null): Collection
    {
        $roleCol = ColumnResolver::roleNameColumn();

        $query = BusinessUserRole::with(['user', 'role'])
            ->where('business_id', $businessId)
            ->where('location_id', $locationId)
            ->whereHas('role', fn($q) => $q->where('nivel_jerarquia', '<=', 2));

        if ($search) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function addStaffToLocation(int $businessId, int $locationId, array $userData, int $assignedBy, ?string $roleName = null): BusinessUserRole
    {
        return DB::transaction(function () use ($businessId, $locationId, $userData, $assignedBy, $roleName) {
            $isNewUser = false;
            $temporaryPassword = null;

            $user = User::where('email', $userData['email'])->first();

            if (!$user) {
                $isNewUser = true;
                $temporaryPassword = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$'), 0, 12);
                $user = User::create([
                    'nombre' => $userData['nombre'],
                    'email' => $userData['email'],
                    'telefono' => $userData['telefono'] ?? null,
                    'password' => Hash::make($temporaryPassword),
                ]);
            }

            $roleCol = ColumnResolver::roleNameColumn();
            $targetRoleName = $roleName ?? 'NEGOCIO_STAFF';
            $targetRole = Role::where($roleCol, $targetRoleName)->first();

            if (!$targetRole) {
                throw new \RuntimeException("El rol {$targetRoleName} no existe en el sistema.");
            }

            $existing = BusinessUserRole::query()
                ->where('user_id', $user->id)
                ->where('business_id', $businessId)
                ->where('location_id', $locationId)
                ->where('role_id', $targetRole->id)
                ->first();

            if ($existing) {
                $existingRoleName = $targetRoleName === 'NEGOCIO_MANAGER' ? 'MANAGER' : 'STAFF';
                throw new \RuntimeException("El usuario ya tiene el rol de {$existingRoleName} en esta sucursal.");
            }

            $businessUserRole = BusinessUserRole::create([
                'user_id' => $user->id,
                'business_id' => $businessId,
                'role_id' => $targetRole->id,
                'location_id' => $locationId,
                'assigned_by' => $assignedBy,
                'asignado_el' => now(),
            ]);

            try {
                app(\App\Services\AuditService::class)->log(
                    'staff_created',
                    $businessUserRole,
                    null,
                    ['user_id' => $user->id, 'location_id' => $locationId, 'new_user' => $isNewUser]
                );
            } catch (\Throwable $e) {
            }

            if ($isNewUser && $temporaryPassword) {
                try {
                    $business = \App\Models\Business::find($businessId);
                    $location = \App\Models\BusinessLocation::find($locationId);
                    if ($business && $location) {
                        $user->notify(new \App\Notifications\StaffInvitation($temporaryPassword, $business, $location));
                    }
                } catch (\Throwable $e) {
                }
            }

            return $businessUserRole->load(['user', 'role']);
        });
    }

    public function updateStaffRole(int $businessId, int $locationId, int $userId, string $newRoleName, int $assignedBy, bool $isAdmin = false): BusinessUserRole
    {
        $roleCol = ColumnResolver::roleNameColumn();
        $newRole = Role::where($roleCol, $newRoleName)->first();

        if (!$newRole) {
            throw new \RuntimeException('El rol especificado no existe.');
        }

        if (!$isAdmin && $newRole->nivel_jerarquia >= 2) {
            throw new \RuntimeException('No tienes permiso para asignar este rol.');
        }

        if ($newRole->nivel_jerarquia >= ($isAdmin ? 4 : 3)) {
            throw new \RuntimeException('No puedes asignar este rol.');
        }

        $businessUserRole = BusinessUserRole::where('business_id', $businessId)
            ->where('location_id', $locationId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $oldValues = [
            'role_id' => $businessUserRole->role_id,
            'role_name' => $businessUserRole->role?->nombre,
        ];

        $businessUserRole->update([
            'role_id' => $newRole->id,
            'assigned_by' => $assignedBy,
            'asignado_el' => now(),
        ]);

        try {
            app(AuditService::class)->log(
                'staff_role_updated',
                $businessUserRole,
                $oldValues,
                ['role_id' => $newRole->id, 'role_name' => $newRole->nombre]
            );
        } catch (\Throwable $e) {
        }

        return $businessUserRole->fresh(['user', 'role']);
    }

    public function removeStaffFromLocation(int $businessId, int $locationId, int $userId): bool
    {
        $businessUserRole = BusinessUserRole::where('business_id', $businessId)
            ->where('location_id', $locationId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $role = $businessUserRole->role;

        if ($role && $role->nivel_jerarquia >= 3) {
            throw new \RuntimeException('No puedes remover a un NEGOCIO_ADMIN o PLATAFORMA_ADMIN.');
        }

        try {
            app(AuditService::class)->log(
                'staff_removed',
                $businessUserRole,
                ['user_id' => $userId, 'role_name' => $role?->nombre],
                null
            );
        } catch (\Throwable $e) {
        }

        return $businessUserRole->delete();
    }

    public function validateNoEscalation(User $manager, string $targetRoleName): bool
    {
        $managerRole = $this->getManagerRole($manager);

        if (!$managerRole) {
            return false;
        }

        $roleCol = ColumnResolver::roleNameColumn();
        $targetRole = Role::where($roleCol, $targetRoleName)->first();

        if (!$targetRole) {
            return false;
        }

        return $targetRole->nivel_jerarquia < $managerRole->nivel_jerarquia;
    }

    public function getAvailableRolesForManager(): Collection
    {
        $roleCol = ColumnResolver::roleNameColumn();

        return Role::whereIn($roleCol, ['NEGOCIO_STAFF', 'USUARIO_FINAL'])
            ->orderBy('nivel_jerarquia')
            ->get(['id', $roleCol, 'display_name', 'nivel_jerarquia']);
    }

    public function getAvailableRolesForAdmin(): Collection
    {
        $roleCol = ColumnResolver::roleNameColumn();

        return Role::whereIn($roleCol, ['NEGOCIO_STAFF', 'USUARIO_FINAL', 'NEGOCIO_MANAGER'])
            ->orderBy('nivel_jerarquia')
            ->get(['id', $roleCol, 'display_name', 'nivel_jerarquia']);
    }

    private function getManagerRole(User $manager): ?Role
    {
        $roleCol = ColumnResolver::roleNameColumn();

        $businessUserRole = BusinessUserRole::where('user_id', $manager->id)
            ->where('business_id', $manager->current_business_id)
            ->whereHas('role', fn($q) => $q->where($roleCol, 'NEGOCIO_MANAGER'))
            ->first();

        return $businessUserRole?->role;
    }
}