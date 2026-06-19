<?php

namespace App\Livewire\Staff;

use App\Models\Appointment;
use App\Models\Employee;
use App\Livewire\Concerns\UsesBusinessLayout;
use Carbon\Carbon;
use Livewire\Component;

class StaffDashboard extends Component
{
    use UsesBusinessLayout;
    public ?Employee $employee = null;

    public $employeeStatus;

    // KPIs
    public int $totalToday = 0;
    public int $pendingToday = 0;
    public int $completedToday = 0;
    public int $upcomingWeek = 0;
    public int $cancelledToday = 0;

    // Lists
    public $todayAppointments = [];
    public $upcomingAppointments = [];

    // Actions
    public $confirmingAppointment = null;
    public $cancellingAppointment = null;
    public $cancelReason = '';

    public $notifications = [];

    public function mount()
    {
        $this->loadEmployee();
        $this->loadData();
    }

    private function loadEmployee(): void
    {
        $this->employee = Employee::where('user_account_id', auth()->id())->first();

        if ($this->employee) {
            $this->employeeStatus = $this->employee->estado;
        }
    }

    public function loadData(): void
    {
        if (! $this->employee) {
            return;
        }

        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $weekEnd = $now->copy()->endOfWeek();

        // Today's appointments
        $todayApts = Appointment::where('employee_id', $this->employee->id)
            ->whereBetween('fecha_hora_inicio', [$todayStart, $todayEnd])
            ->with(['user', 'service', 'location'])
            ->orderBy('fecha_hora_inicio')
            ->get();

        $this->totalToday = $todayApts->count();
        $this->pendingToday = $todayApts->whereIn('estado', ['pending', 'confirmed'])->where('fecha_hora_inicio', '>=', $now)->count();
        $this->completedToday = $todayApts->where('estado', 'completed')->count();
        $this->cancelledToday = $todayApts->where('estado', 'cancelled')->count();

        $this->todayAppointments = $todayApts->toArray();

        // Upcoming this week (excluding today)
        $upcoming = Appointment::where('employee_id', $this->employee->id)
            ->whereIn('estado', ['pending', 'confirmed'])
            ->where('fecha_hora_inicio', '>', $todayEnd)
            ->where('fecha_hora_inicio', '<=', $weekEnd)
            ->with(['user', 'service', 'location'])
            ->orderBy('fecha_hora_inicio')
            ->get();

        $this->upcomingWeek = $upcoming->count();
        $this->upcomingAppointments = $upcoming->take(10)->toArray();

        // Notifications
        $this->notifications = [];
        if ($this->pendingToday > 0) {
            $this->notifications[] = [
                'type' => 'info',
                'message' => "Tienes {$this->pendingToday} cita(s) pendientes para hoy",
            ];
        }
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

    public function confirmAppointment(int $appointmentId): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)->findOrFail($appointmentId);

        if (! $apt->puedeTransicionarA('confirmed')) {
            $this->dispatch('error', message: 'No se puede confirmar esta cita.');
            return;
        }

        $apt->cambiarEstado('confirmed');
        $this->confirmingAppointment = null;
        $this->loadData();
        $this->dispatch('appointment-updated', action: 'confirmed', id: $appointmentId);
    }

    public function completeAppointment(int $appointmentId): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)->findOrFail($appointmentId);

        if (! $apt->puedeTransicionarA('completed')) {
            $this->dispatch('error', message: 'Solo citas confirmadas pueden completarse.');
            return;
        }

        $apt->cambiarEstado('completed', [
            'completada_en' => now(),
        ]);
        $this->loadData();
        $this->dispatch('appointment-updated', action: 'completed', id: $appointmentId);
    }

    public function confirmCancel(int $appointmentId): void
    {
        $this->cancellingAppointment = $appointmentId;
        $this->cancelReason = '';
    }

    public function cancelAppointment(): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)
            ->findOrFail($this->cancellingAppointment);

        if (! $apt->puedeTransicionarA('cancelled')) {
            $this->dispatch('error', message: 'Esta cita no se puede cancelar.');
            return;
        }

        $apt->cambiarEstado('cancelled', [
            'cancelada_por_user_id' => auth()->id(),
            'motivo_cancelacion' => $this->cancelReason ?: 'Cancelado por el staff',
        ]);

        $this->cancellingAppointment = null;
        $this->cancelReason = '';
        $this->loadData();
        $this->dispatch('appointment-updated', action: 'cancelled', id: $this->cancellingAppointment);
    }

    public function markNoShow(int $appointmentId): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)->findOrFail($appointmentId);

        if (! $apt->puedeTransicionarA('no_show')) {
            $this->dispatch('error', message: 'Solo citas confirmadas pueden marcarse como no show.');
            return;
        }

        $apt->cambiarEstado('no_show');
        $this->loadData();
        $this->dispatch('appointment-updated', action: 'no_show', id: $appointmentId);
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.staff.staff-dashboard',
            [],
            'Dashboard',
            'Mi Dashboard'
        );
    }
}
