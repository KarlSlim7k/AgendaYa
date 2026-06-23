<?php

namespace App\Livewire\Manager;

use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use App\Models\Appointment;
use App\Models\BusinessLocation;
use App\Support\ColumnResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ManagerDashboard extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_MANAGER');
    }

    public $selectedPeriod = 'week';

    public $locationId;

    public $totalAppointments = 0;

    public $confirmedAppointments = 0;

    public $completedAppointments = 0;

    public $cancelledAppointments = 0;

    public $noShowCount = 0;

    public $revenue = 0;

    public $uniqueClients = 0;

    public $cancellationRate = 0;

    public $noShowRate = 0;

    public $occupancyRate = 0;

    public $avgTicket = 0;

    public $todayAppointments = [];

    public $upcomingAppointments = [];

    public $topServices = [];

    public $employeePerformance = [];

    public $appointmentsByStatus = [];

    public $locationName = '';

    public function mount()
    {
        $user = auth()->user();
        $this->locationId = $user->current_location_id;

        if (! $this->locationId) {
            $roleCol = ColumnResolver::roleNameColumn();
            $roleRecord = $user->businessRoles()
                ->where('business_id', $user->current_business_id)
                ->whereHas('role', fn ($q) => $q->where($roleCol, 'NEGOCIO_MANAGER'))
                ->first();

            if ($roleRecord && $roleRecord->location_id) {
                $this->locationId = $roleRecord->location_id;
            }
        }

        if ($this->locationId) {
            $location = BusinessLocation::find($this->locationId);
            $this->locationName = $location?->nombre ?? '';
        }

        $this->loadKPIs();
    }

    public function updatedSelectedPeriod()
    {
        $this->loadKPIs();
    }

    public function loadKPIs()
    {
        if (! $this->locationId) {
            return;
        }

        $businessId = auth()->user()->current_business_id;
        $now = Carbon::now();

        match ($this->selectedPeriod) {
            'today' => [$startDate, $endDate] = [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week' => [$startDate, $endDate] = [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'month' => [$startDate, $endDate] = [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'year' => [$startDate, $endDate] = [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [$startDate, $endDate] = [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
        };

        $appointments = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $this->locationId)
            ->whereBetween('fecha_hora_inicio', [$startDate, $endDate])
            ->get();

        $this->totalAppointments = $appointments->count();
        $this->confirmedAppointments = $appointments->where('estado', 'confirmed')->count();
        $this->completedAppointments = $appointments->where('estado', 'completed')->count();
        $this->cancelledAppointments = $appointments->where('estado', 'cancelled')->count();
        $this->noShowCount = $appointments->where('estado', 'no_show')->count();

        $this->revenue = $appointments->where('estado', 'completed')
            ->sum(fn ($apt) => $apt->service?->precio ?? 0);

        $this->uniqueClients = $appointments->pluck('user_id')->filter()->unique()->count();

        $total = $this->totalAppointments > 0 ? $this->totalAppointments : 1;
        $this->cancellationRate = round(($this->cancelledAppointments / $total) * 100, 1);
        $this->noShowRate = round(($this->noShowCount / $total) * 100, 1);

        $completedWithService = $appointments->where('estado', 'completed')->filter(fn ($apt) => $apt->service);
        $this->avgTicket = $completedWithService->count() > 0
            ? round($completedWithService->sum(fn ($apt) => $apt->service->precio) / $completedWithService->count(), 2)
            : 0;

        $totalSlots = 0;
        $scheduleTemplates = \App\Models\ScheduleTemplate::where('business_location_id', $this->locationId)
            ->where('activo', true)
            ->get();

        foreach ($scheduleTemplates as $template) {
            $daysInRange = 0;
            $current = $startDate->copy();
            while ($current->lte($endDate)) {
                if ($current->dayOfWeekIso === $template->dia_semana) {
                    $daysInRange++;
                }
                $current->addDay();
            }

            if ($template->hora_apertura && $template->hora_cierre && $daysInRange > 0) {
                $openMinutes = Carbon::parse($template->hora_apertura)->diffInMinutes(Carbon::parse($template->hora_cierre));
                $totalSlots += $daysInRange * max(1, (int) ($openMinutes / 30));
            }
        }

        $this->occupancyRate = $totalSlots > 0 ? round(($this->totalAppointments / $totalSlots) * 100, 1) : 0;

        $this->appointmentsByStatus = [
            'pending' => $appointments->where('estado', 'pending')->count(),
            'confirmed' => $this->confirmedAppointments,
            'completed' => $this->completedAppointments,
            'cancelled' => $this->cancelledAppointments,
        ];

        $this->loadUpcomingAppointments();
        $this->loadChartData($businessId, $startDate, $endDate);
    }

    public function loadUpcomingAppointments()
    {
        if (! $this->locationId) {
            $this->upcomingAppointments = [];
            $this->todayAppointments = [];

            return;
        }

        $businessId = auth()->user()->current_business_id;
        $now = Carbon::now();

        $this->todayAppointments = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $this->locationId)
            ->whereDate('fecha_hora_inicio', $now->toDateString())
            ->orderBy('fecha_hora_inicio')
            ->limit(5)
            ->with(['user', 'service', 'employee'])
            ->get();

        $this->upcomingAppointments = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $this->locationId)
            ->where('estado', 'confirmed')
            ->where('fecha_hora_inicio', '>=', $now)
            ->orderBy('fecha_hora_inicio')
            ->limit(10)
            ->with(['user', 'service', 'employee'])
            ->get()
            ->toArray();
    }

    public function loadChartData($businessId, $startDate, $endDate)
    {
        if (! $this->locationId) {
            $this->topServices = [];
            $this->employeePerformance = [];

            return;
        }

        $this->topServices = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $this->locationId)
            ->whereBetween('fecha_hora_inicio', [$startDate, $endDate])
            ->select('service_id', DB::raw('count(*) as total'))
            ->with('service:id,nombre')
            ->groupBy('service_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->filter(fn ($apt) => $apt->service)
            ->map(fn ($apt) => [
                'nombre' => $apt->service->nombre,
                'total' => $apt->total,
            ])
            ->values()
            ->toArray();

        $this->employeePerformance = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $this->locationId)
            ->whereBetween('fecha_hora_inicio', [$startDate, $endDate])
            ->where('estado', 'completed')
            ->select('employee_id', DB::raw('count(*) as total'))
            ->with('employee:id,nombre')
            ->groupBy('employee_id')
            ->orderByDesc('total')
            ->get()
            ->filter(fn ($apt) => $apt->employee)
            ->map(fn ($apt) => [
                'nombre' => $apt->employee->nombre,
                'total' => $apt->total,
            ])
            ->values()
            ->toArray();
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.manager.manager-dashboard',
            [],
            'Dashboard',
            'Mi Sucursal'
        );
    }
}
