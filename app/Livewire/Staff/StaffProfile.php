<?php

namespace App\Livewire\Staff;

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use App\Livewire\Concerns\UsesBusinessLayout;
use Carbon\Carbon;
use Livewire\Component;

class StaffProfile extends Component
{
    use UsesBusinessLayout;
    public ?Employee $employee = null;

    public $employeeStatus;
    public $editingProfile = false;

    // Form fields
    public $telefono;
    public $cargo;
    public $avatar_url;

    // Stats
    public int $todayCount = 0;
    public int $weekCount = 0;
    public int $monthCount = 0;
    public int $totalAllTime = 0;
    public int $avgRating = 0;

    public $assignedServices = [];
    public $recentAppointments = [];

    public function mount(): void
    {
        $this->loadEmployee();
        $this->loadStats();
        $this->loadServices();
    }

    private function loadEmployee(): void
    {
        $this->employee = Employee::where('user_account_id', auth()->id())
            ->with('userAccount')
            ->first();

        if ($this->employee) {
            $this->employeeStatus = $this->employee->estado;
            $this->telefono = $this->employee->telefono;
            $this->cargo = $this->employee->cargo;
            $this->avatar_url = $this->employee->avatar_url;
        }
    }

    private function loadStats(): void
    {
        if (! $this->employee) {
            return;
        }

        $now = Carbon::now();

        $this->todayCount = Appointment::where('employee_id', $this->employee->id)
            ->whereDate('fecha_hora_inicio', $now->toDateString())
            ->where('estado', 'completed')
            ->count();

        $this->weekCount = Appointment::where('employee_id', $this->employee->id)
            ->whereBetween('fecha_hora_inicio', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()])
            ->where('estado', 'completed')
            ->count();

        $this->monthCount = Appointment::where('employee_id', $this->employee->id)
            ->whereYear('fecha_hora_inicio', $now->year)
            ->whereMonth('fecha_hora_inicio', $now->month)
            ->where('estado', 'completed')
            ->count();

        $this->totalAllTime = Appointment::where('employee_id', $this->employee->id)
            ->where('estado', 'completed')
            ->count();

        $this->recentAppointments = Appointment::where('employee_id', $this->employee->id)
            ->where('estado', 'completed')
            ->orderByDesc('fecha_hora_inicio')
            ->take(5)
            ->with(['user', 'service'])
            ->get()
            ->toArray();
    }

    private function loadServices(): void
    {
        if (! $this->employee) {
            return;
        }

        $this->assignedServices = $this->employee->services()
            ->where('services.activo', true)
            ->get(['services.id', 'services.nombre', 'services.duracion_minutos', 'services.precio'])
            ->toArray();
    }

    public function toggleStatus(string $status): void
    {
        if (! in_array($status, ['disponible', 'no_disponible', 'vacaciones'])) {
            return;
        }

        if (! $this->employee) {
            return;
        }

        $this->employee->update(['estado' => $status]);
        $this->employeeStatus = $status;
        $this->dispatch('status-updated', status: $status);
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.staff.staff-profile',
            [],
            'Mi Perfil',
            'Mi Perfil'
        );
    }
}
