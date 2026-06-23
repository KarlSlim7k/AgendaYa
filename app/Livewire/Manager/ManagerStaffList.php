<?php

namespace App\Livewire\Manager;

use App\Models\Role;
use App\Services\StaffManagementService;
use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use App\Support\ColumnResolver;
use Livewire\Component;

class ManagerStaffList extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public $search = '';
    public $availableRoles = [];

    protected $sectionLabel = 'Usuarios de Sucursal';
    protected $pageTitle = 'Usuarios';

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_MANAGER');
    }

    public function mount()
    {
        $roleCol = ColumnResolver::roleNameColumn();
        $this->availableRoles = Role::whereIn($roleCol, ['NEGOCIO_STAFF', 'USUARIO_FINAL'])
            ->get(['id', $roleCol, 'display_name']);
        $this->loadStaff();
    }

    public function updatedSearch()
    {
        $this->loadStaff();
    }

    public function loadStaff(): void
    {
        // No-op: la query va en render()
    }

    public function changeRole(int $userId, int $roleId): void
    {
        $user = auth()->user();
        $role = Role::find($roleId);
        if (! $role) {
            return;
        }

        $roleCol = ColumnResolver::roleNameColumn();
        try {
            app(StaffManagementService::class)->updateStaffRole(
                $user->current_business_id,
                $user->current_location_id,
                $userId,
                $role->{$roleCol},
                $user->id
            );
            session()->flash('message', 'Rol actualizado correctamente.');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function removeStaff(int $assignmentId): void
    {
        $user = auth()->user();

        $assignment = \App\Models\BusinessUserRole::where('id', $assignmentId)
            ->where('business_id', $user->current_business_id)
            ->where('location_id', $user->current_location_id)
            ->first();

        if (! $assignment) {
            session()->flash('error', 'Usuario no encontrado en esta sucursal.');
            return;
        }

        try {
            app(StaffManagementService::class)->removeStaffFromLocation(
                $user->current_business_id,
                $user->current_location_id,
                $assignment->user_id
            );
            session()->flash('message', 'Usuario removido de la sucursal.');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $user = auth()->user();
        $service = app(StaffManagementService::class);
        $staff = $service->listLocationStaff(
            $user->current_business_id,
            $user->current_location_id,
            $this->search
        );

        return $this->renderInBusinessLayout('livewire.manager.manager-staff-list', compact('staff'), 'Usuarios', 'Usuarios de Sucursal');
    }
}