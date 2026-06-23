<?php

namespace App\Livewire\Admin;

use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Services\StaffManagementService;
use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use App\Support\ColumnResolver;
use Livewire\Component;

class AdminStaffList extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public string $search = '';
    public array $availableRoles = [];

    protected $sectionLabel = 'Staff Management';
    protected $pageTitle = 'Staff Management';

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_ADMIN');
    }

    public function mount(): void
    {
        $this->availableRoles = app(StaffManagementService::class)
            ->getAvailableRolesForAdmin()
            ->toArray();
    }

    public function changeRole(int $assignmentId, int $newRoleId): void
    {
        $user = auth()->user();
        $role = Role::find($newRoleId);
        if (! $role) {
            return;
        }

        $assignment = BusinessUserRole::findOrFail($assignmentId);
        $roleCol = ColumnResolver::roleNameColumn();

        try {
            app(StaffManagementService::class)->updateStaffRole(
                $assignment->business_id,
                $assignment->location_id,
                $assignment->user_id,
                $role->{$roleCol},
                $user->id,
                true
            );
            session()->flash('message', 'Rol actualizado correctamente.');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function removeStaff(int $assignmentId): void
    {
        $user = auth()->user();
        $assignment = BusinessUserRole::findOrFail($assignmentId);

        if ($assignment->user_id === $user->id) {
            session()->flash('error', 'No puedes removerte a ti mismo.');
            return;
        }

        try {
            app(StaffManagementService::class)->removeStaffFromLocation(
                $assignment->business_id,
                $assignment->location_id,
                $assignment->user_id
            );
            session()->flash('message', 'Usuario removido correctamente.');
            $this->dispatch('$refresh');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $user = auth()->user();
        $businessId = $user->current_business_id;

        $staff = BusinessUserRole::with(['user', 'role', 'location'])
            ->where('business_id', $businessId)
            ->whereHas('role', fn($q) => $q->where('nivel_jerarquia', '<=', 3))
            ->when($this->search, fn($q) => $q->whereHas('user', fn($u) =>
                $u->where('nombre', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%")
            ))
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->renderInBusinessLayout(
            'livewire.admin.admin-staff-list',
            compact('staff'),
            'Staff Management',
            'Staff Management'
        );
    }
}
