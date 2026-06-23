<?php

namespace App\Livewire\Admin;

use App\Models\BusinessLocation;
use App\Services\StaffManagementService;
use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use Livewire\Component;

class AdminStaffCreate extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_ADMIN');
    }

    public string $nombre = '';
    public string $email = '';
    public string $telefono = '';
    public string $locationId = '';
    public string $roleName = 'NEGOCIO_STAFF';
    public array $availableRoles = [];
    public array $allLocations = [];

    protected $sectionLabel = 'Staff Management';
    protected $pageTitle = 'Agregar Staff';

    protected function rules(): array
    {
        return [
            'nombre' => 'required|string|min:3|max:100',
            'email' => 'required|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'locationId' => 'required|exists:business_locations,id',
            'roleName' => 'required|string|in:NEGOCIO_STAFF,USUARIO_FINAL,NEGOCIO_MANAGER',
        ];
    }

    public function mount(): void
    {
        $user = auth()->user();
        $this->availableRoles = app(StaffManagementService::class)
            ->getAvailableRolesForAdmin()
            ->toArray();

        $this->allLocations = BusinessLocation::where('business_id', $user->current_business_id)
            ->where('activo', true)
            ->get(['id', 'nombre'])
            ->toArray();
    }

    public function save(): void
    {
        $this->validate();

        $user = auth()->user();

        try {
            app(StaffManagementService::class)->addStaffToLocation(
                $user->current_business_id,
                (int) $this->locationId,
                [
                    'nombre' => $this->nombre,
                    'email' => $this->email,
                    'telefono' => $this->telefono,
                ],
                $user->id,
                $this->roleName
            );

            session()->flash('message', 'Usuario agregado correctamente.');
            $this->redirect(route('business.admin.staff'));
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.admin.admin-staff-create',
            [],
            'Agregar Staff',
            'Staff Management'
        );
    }
}
