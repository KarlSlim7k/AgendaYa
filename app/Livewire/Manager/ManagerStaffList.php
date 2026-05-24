<?php

namespace App\Livewire\Manager;

use App\Models\Role;
use App\Services\StaffManagementService;
use App\Livewire\Concerns\UsesBusinessLayout;
use App\Support\ColumnResolver;
use Livewire\Component;

class ManagerStaffList extends Component
{
    use UsesBusinessLayout;

    public $staff = [];
    public $search = '';
    public $showRemoveModal = false;
    public $staffToRemove = null;
    public $availableRoles = [];

    protected $sectionLabel = 'Usuarios de Sucursal';
    protected $pageTitle = 'Usuarios';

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

    public function loadStaff()
    {
        $user = auth()->user();
        $service = app(StaffManagementService::class);
        $this->staff = $service->listLocationStaff(
            $user->current_business_id,
            $user->current_location_id,
            $this->search
        )->toArray();
    }

    public function changeRole($userId, $roleId)
    {
        $user = auth()->user();
        $role = Role::find($roleId);
        if (!$role) {
            return;
        }

        $roleCol = ColumnResolver::roleNameColumn();
        $service = app(StaffManagementService::class);
        try {
            $service->updateStaffRole(
                $user->current_business_id,
                $user->current_location_id,
                $userId,
                $role->{$roleCol},
                $user->id
            );
            $this->loadStaff();
            session()->flash('message', 'Rol actualizado correctamente.');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function confirmRemove($userId)
    {
        $this->staffToRemove = $userId;
        $this->showRemoveModal = true;
    }

    public function removeStaff()
    {
        $user = auth()->user();
        $service = app(StaffManagementService::class);
        try {
            $service->removeStaffFromLocation(
                $user->current_business_id,
                $user->current_location_id,
                $this->staffToRemove
            );
            $this->showRemoveModal = false;
            $this->staffToRemove = null;
            $this->loadStaff();
            session()->flash('message', 'Usuario removido de la sucursal.');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return $this->renderInBusinessLayout('livewire.manager.manager-staff-list', [], 'Usuarios', 'Usuarios de Sucursal');
    }
}