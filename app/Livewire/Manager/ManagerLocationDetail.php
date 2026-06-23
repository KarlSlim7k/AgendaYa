<?php

namespace App\Livewire\Manager;

use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use App\Models\BusinessLocation;
use App\Models\ScheduleException;
use App\Models\ScheduleTemplate;
use App\Support\ColumnResolver;
use Livewire\Component;

class ManagerLocationDetail extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public $location;
    public $scheduleTemplates = [];
    public $exceptions = [];
    public $editMode = false;

    public $form = [
        'nombre' => '',
        'direccion' => '',
        'telefono' => '',
    ];

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_MANAGER');
    }

    public function mount()
    {
        $user = auth()->user();
        $locationId = $user->current_location_id;

        if (!$locationId) {
            $roleCol = ColumnResolver::roleNameColumn();
            $roleRecord = $user->businessRoles()
                ->where('business_id', $user->current_business_id)
                ->whereHas('role', fn($q) => $q->where($roleCol, 'NEGOCIO_MANAGER'))
                ->first();

            if ($roleRecord && $roleRecord->location_id) {
                $locationId = $roleRecord->location_id;
            }
        }

        if (!$locationId) {
            session()->flash('error', 'No tienes una sucursal asignada.');
            return redirect()->route('business.manager.dashboard');
        }

        $this->location = BusinessLocation::find($locationId);

        if (!$this->location) {
            session()->flash('error', 'Sucursal no encontrada.');
            return redirect()->route('business.manager.dashboard');
        }

        $this->form['nombre'] = $this->location->nombre;
        $this->form['direccion'] = $this->location->direccion;
        $this->form['telefono'] = $this->location->telefono ?? '';

        $this->loadSchedule();
        $this->loadExceptions();
    }

    public function loadSchedule()
    {
        $this->scheduleTemplates = ScheduleTemplate::where('business_location_id', $this->location->id)
            ->where('activo', true)
            ->orderBy('dia_semana')
            ->get();
    }

    public function loadExceptions()
    {
        $this->exceptions = ScheduleException::where('business_location_id', $this->location->id)
            ->where('fecha', '>=', now()->toDateString())
            ->orderBy('fecha')
            ->limit(10)
            ->get();
    }

    public function toggleEdit()
    {
        $this->editMode = !$this->editMode;

        if (!$this->editMode) {
            $this->form['nombre'] = $this->location->nombre;
            $this->form['direccion'] = $this->location->direccion;
            $this->form['telefono'] = $this->location->telefono ?? '';
        }
    }

    public function save()
    {
        $this->validate([
            'form.nombre' => 'required|string|max:100',
            'form.direccion' => 'required|string|max:200',
            'form.telefono' => 'nullable|string|max:20',
        ]);

        $this->location->update([
            'nombre' => $this->form['nombre'],
            'direccion' => $this->form['direccion'],
            'telefono' => $this->form['telefono'],
        ]);

        $this->editMode = false;
        session()->flash('message', 'Sucursal actualizada correctamente.');
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.manager.manager-location-detail',
            [],
            'Mi Sucursal',
            'Mi Sucursal'
        );
    }
}