<?php

namespace App\Livewire\Staff;

use App\Models\Appointment;
use App\Models\Employee;
use App\Livewire\Concerns\UsesBusinessLayout;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class StaffAppointments extends Component
{
    use UsesBusinessLayout;
    use WithPagination;

    public ?Employee $employee = null;
    public string $tab = 'today';
    public string $search = '';
    public $selectedAppointment = null;
    public $cancelReason = '';
    public $confirmingCancel = null;

    protected $queryString = ['tab', 'search'];

    public function mount(): void
    {
        $this->employee = Employee::where('user_account_id', auth()->id())->first();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function selectTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        $this->selectedAppointment = Appointment::where('employee_id', $this->employee?->id)
            ->with(['user', 'service', 'location', 'business'])
            ->findOrFail($id)
            ->toArray();
    }

    public function closeDetail(): void
    {
        $this->selectedAppointment = null;
    }

    public function confirmAppointment(int $id): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)->findOrFail($id);
        if ($apt->puedeTransicionarA('confirmed')) {
            $apt->cambiarEstado('confirmed');
            $this->dispatch('appointment-updated', action: 'confirmed', id: $id);
        }
    }

    public function completeAppointment(int $id): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)->findOrFail($id);
        if ($apt->puedeTransicionarA('completed')) {
            $apt->cambiarEstado('completed');
            $this->dispatch('appointment-updated', action: 'completed', id: $id);
        }
    }

    public function markNoShow(int $id): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)->findOrFail($id);
        if ($apt->puedeTransicionarA('no_show')) {
            $apt->cambiarEstado('no_show');
            $this->dispatch('appointment-updated', action: 'no_show', id: $id);
        }
    }

    public function confirmCancel(int $id): void
    {
        $this->confirmingCancel = $id;
        $this->cancelReason = '';
    }

    public function cancelAppointment(): void
    {
        $apt = Appointment::where('employee_id', $this->employee->id)
            ->findOrFail($this->confirmingCancel);

        if ($apt->puedeTransicionarA('cancelled')) {
            $apt->cambiarEstado('cancelled', [
                'cancelada_por_user_id' => auth()->id(),
                'motivo_cancelacion' => $this->cancelReason ?: 'Cancelado por el staff',
            ]);
        }

        $this->confirmingCancel = null;
        $this->cancelReason = '';
        $this->dispatch('appointment-updated', action: 'cancelled');
    }

    public function getAppointmentsProperty()
    {
        if (! $this->employee) {
            return collect();
        }

        $now = Carbon::now();

        $query = Appointment::where('employee_id', $this->employee->id)
            ->with(['user', 'service', 'location']);

        // Tab filter
        match ($this->tab) {
            'today' => $query->whereDate('fecha_hora_inicio', $now->toDateString()),
            'upcoming' => $query->whereIn('estado', ['pending', 'confirmed'])
                ->where('fecha_hora_inicio', '>', $now),
            'past' => $query->whereIn('estado', ['completed', 'cancelled', 'no_show'])
                ->where('fecha_hora_inicio', '<', $now),
            'pending' => $query->whereIn('estado', ['pending', 'confirmed'])
                ->where('fecha_hora_inicio', '>=', $now->subHours(2)),
            'cancelled' => $query->where('estado', 'cancelled'),
            default => $query->whereDate('fecha_hora_inicio', $now->toDateString()),
        };

        // Search
        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->whereHas('user', fn($u) => $u->where('nombre', 'like', "%{$this->search}%")
                    ->orWhere('apellidos', 'like', "%{$this->search}%"))
                  ->orWhereHas('service', fn($s) => $s->where('nombre', 'like', "%{$this->search}%"));
            });
        }

        return $query->orderBy('fecha_hora_inicio')->paginate(15);
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.staff.staff-appointments',
            ['appointments' => $this->appointments],
            'Mis Citas',
            'Mis Citas'
        );
    }
}
