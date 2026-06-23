<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\BusinessUserRole;
use App\Models\Employee;
use App\Models\Service;
use App\Services\ReportsService;
use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use Carbon\Carbon;
use Livewire\Component;

class AdminDashboard extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public string $selectedPeriod = 'month';
    public array $kpis = [];
    public array $todayAppointments = [];
    public array $employeePerformance = [];
    public array $topServices = [];
    public array $revenueTrend = [];
    public array $appointmentsByStatus = [];
    public array $staffOnlineStatus = [];
    public array $locationSummaries = [];

    protected $sectionLabel = 'Dashboard';
    protected $pageTitle = 'Dashboard';

    public function boot(): void
    {
        $this->authorizeRoles('NEGOCIO_ADMIN');
    }

    public function mount(): void
    {
        $this->loadData();
    }

    public function updatedSelectedPeriod(): void
    {
        $this->loadData();
    }

    public function loadData(): void
    {
        $user = auth()->user();
        $businessId = $user->current_business_id;
        $business = Business::find($businessId);
        if (! $business) return;

        $reports = app(ReportsService::class);

        // KPIs from ReportsService
        $metrics = $reports->getDashboardMetrics($business);
        $this->kpis = [
            'total_appointments' => $metrics['total_appointments'] ?? 0,
            'confirmed' => $metrics['confirmed'] ?? 0,
            'completed' => $metrics['completed'] ?? 0,
            'cancelled' => $metrics['cancelled'] ?? 0,
            'revenue' => $metrics['revenue'] ?? 0,
            'unique_clients' => $metrics['unique_clients'] ?? 0,
        ];

        $operational = $reports->getOperationalMetrics($business);
        $this->kpis['occupancy_rate'] = $operational['occupancy_rate'] ?? 0;
        $this->kpis['cancellation_rate'] = $operational['cancellation_rate'] ?? 0;
        $this->kpis['no_show_rate'] = $operational['no_show_rate'] ?? 0;

        // Top services
        $this->topServices = $reports->getTopServices($business);

        // Revenue trend
        $this->revenueTrend = $reports->getAppointmentsChartData($business);

        // Appointments by status
        $this->appointmentsByStatus = $metrics['appointments_by_status'] ?? [];

        // Today's appointments across all locations
        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();
        $appointments = Appointment::where('business_id', $businessId)
            ->whereBetween('fecha_hora_inicio', [$todayStart, $todayEnd])
            ->with(['user', 'service', 'employee', 'location'])
            ->orderBy('fecha_hora_inicio')
            ->limit(15)
            ->get();
        $this->todayAppointments = $appointments->toArray();

        // Employee performance across all locations
        $allLocations = BusinessLocation::where('business_id', $businessId)
            ->where('activo', true)
            ->pluck('id');

        $employeeData = [];
        foreach ($allLocations as $locId) {
            $perf = app(\App\Services\LocationReportService::class)
                ->getEmployeePerformanceReport($businessId, $locId, null, null);
            foreach ($perf as $emp) {
                $idKey = $emp['empleado_id'] ?? spl_object_id((object) $emp);
                if (isset($employeeData[$idKey])) {
                    $employeeData[$idKey]['completadas'] += $emp['completadas'] ?? 0;
                    $employeeData[$idKey]['total'] += $emp['total'] ?? 0;
                    $employeeData[$idKey]['ingresos'] = ($employeeData[$idKey]['ingresos'] ?? 0) + ($emp['ingresos'] ?? 0);
                } else {
                    $employeeData[$idKey] = [
                        'empleado_id' => $emp['empleado_id'] ?? null,
                        'nombre' => $emp['nombre'] ?? 'Unknown',
                        'completadas' => $emp['completadas'] ?? 0,
                        'total' => $emp['total'] ?? 0,
                        'ingresos' => $emp['ingresos'] ?? 0,
                    ];
                }
            }
        }
        usort($employeeData, fn($a, $b) => $b['completadas'] <=> $a['completadas']);
        $this->employeePerformance = array_slice($employeeData, 0, 10);

        // Staff online status
        $fifteenMinAgo = Carbon::now()->subMinutes(15);
        $this->staffOnlineStatus = BusinessUserRole::where('business_id', $businessId)
            ->with(['user', 'role', 'location'])
            ->whereHas('user', fn($q) => $q->where('updated_at', '>=', $fifteenMinAgo))
            ->get()
            ->toArray();

        // Location summaries
        $locationSummaries = [];
        foreach ($allLocations as $locId) {
            $loc = BusinessLocation::find($locId);
            if (! $loc) continue;
            $locMetrics = $reports->getLocationMetricsByPeriod($businessId, $locId, $this->selectedPeriod);
            $locationSummaries[] = [
                'name' => $loc->nombre,
                'appointments' => $locMetrics['total_appointments'] ?? 0,
                'revenue' => $locMetrics['revenue'] ?? 0,
            ];
        }
        $this->locationSummaries = $locationSummaries;
    }

    public function render()
    {
        return $this->renderInBusinessLayout(
            'livewire.admin.admin-dashboard',
            [
                'kpis' => $this->kpis,
                'todayAppointments' => $this->todayAppointments,
                'employeePerformance' => $this->employeePerformance,
                'topServices' => $this->topServices,
                'revenueTrend' => $this->revenueTrend,
                'appointmentsByStatus' => $this->appointmentsByStatus,
                'staffOnlineStatus' => $this->staffOnlineStatus,
                'locationSummaries' => $this->locationSummaries,
            ],
            'Dashboard',
            'Dashboard'
        );
    }
}
