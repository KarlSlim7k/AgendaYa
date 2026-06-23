<?php

namespace App\Livewire\Manager;

use App\Services\StaffManagementService;
use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use Livewire\Component;

class ManagerStaffCreate extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public $nombre = '';
    public $email = '';
    public $telefono = '';

    protected $sectionLabel = 'Usuarios de Sucursal';
    protected $pageTitle = 'Nuevo Usuario';

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_MANAGER');
    }

    protected $rules = [
        'nombre' => 'required|string|min:3|max:100',
        'email' => 'required|email|max:255',
        'telefono' => 'nullable|string|max:20',
    ];

    public function save()
    {
        $this->validate();

        $user = auth()->user();
        $service = app(StaffManagementService::class);

        try {
            $service->addStaffToLocation(
                $user->current_business_id,
                $user->current_location_id,
                [
                    'nombre' => $this->nombre,
                    'email' => $this->email,
                    'telefono' => $this->telefono,
                ],
                $user->id
            );

            session()->flash('message', 'Usuario agregado correctamente a la sucursal.');
            return redirect()->route('business.manager.staff');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return $this->renderInBusinessLayout('livewire.manager.manager-staff-create', [], 'Nuevo Usuario', 'Usuarios de Sucursal');
    }
}