<?php

namespace App\Livewire\Manager;

use App\Livewire\Concerns\AuthorizesBusinessRole;
use App\Livewire\Concerns\UsesBusinessLayout;
use App\Models\Employee;
use App\Models\Service;
use App\Services\LocationReportService;
use Carbon\Carbon;
use Livewire\Component;

class ManagerReports extends Component
{
    use AuthorizesBusinessRole, UsesBusinessLayout;

    public string $activeTab = 'appointments';
    public string $fechaInicio;
    public string $fechaFin;
    public string $serviceId = '';
    public string $employeeId = '';
    public string $estado = '';
    public array $reportData = [];

    protected LocationReportService $reportService;

    public function boot(LocationReportService $reportService)
    {
        $this->authorizeRoles('NEGOCIO_MANAGER');

        $this->reportService = $reportService;
    }

    public function mount()
    {
        $this->fechaInicio = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->fechaFin = Carbon::now()->format('Y-m-d');
        $this->loadReport();
    }

    public function updatedActiveTab()
    {
        $this->loadReport();
    }

    public function updatedFechaInicio()
    {
        $this->loadReport();
    }

    public function updatedFechaFin()
    {
        $this->loadReport();
    }

    public function updatedServiceId()
    {
        if ($this->activeTab === 'appointments') {
            $this->loadReport();
        }
    }

    public function updatedEmployeeId()
    {
        if ($this->activeTab === 'appointments') {
            $this->loadReport();
        }
    }

    public function updatedEstado()
    {
        if ($this->activeTab === 'appointments') {
            $this->loadReport();
        }
    }

    public function resetFilters()
    {
        $this->fechaInicio = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->fechaFin = Carbon::now()->format('Y-m-d');
        $this->serviceId = '';
        $this->employeeId = '';
        $this->estado = '';
        $this->loadReport();
    }

    private function getLocationIds(): array
    {
        $user = auth()->user();

        if (!$user || !$user->current_business_id || !$user->current_location_id) {
            return [null, null];
        }

        return [$user->current_business_id, $user->current_location_id];
    }

    public function loadReport()
    {
        [$businessId, $locationId] = $this->getLocationIds();

        if (!$businessId || !$locationId) {
            $this->reportData = [];
            return;
        }

        $fechaInicio = Carbon::parse($this->fechaInicio);
        $fechaFin = Carbon::parse($this->fechaFin);

        switch ($this->activeTab) {
            case 'appointments':
                $appointments = $this->reportService->getAppointmentsReport(
                    $businessId,
                    $locationId,
                    $fechaInicio,
                    $fechaFin,
                    $this->serviceId ?: null,
                    $this->employeeId ?: null,
                    $this->estado ?: null
                )->get();
                $this->reportData = $appointments->toArray();
                break;
            case 'revenue':
                $this->reportData = $this->reportService->getRevenueReport(
                    $businessId,
                    $locationId,
                    $fechaInicio,
                    $fechaFin
                );
                break;
            case 'employees':
                $this->reportData = $this->reportService->getEmployeePerformanceReport(
                    $businessId,
                    $locationId,
                    $fechaInicio,
                    $fechaFin
                );
                break;
            case 'cancellations':
                $this->reportData = $this->reportService->getCancellationReport(
                    $businessId,
                    $locationId,
                    $fechaInicio,
                    $fechaFin
                );
                break;
        }
    }

    public function export(string $type)
    {
        [$businessId, $locationId] = $this->getLocationIds();

        if (!$businessId || !$locationId) {
            return;
        }

        $fechaInicio = Carbon::parse($this->fechaInicio);
        $fechaFin = Carbon::parse($this->fechaFin);

        $methodMap = [
            'appointments' => 'exportAppointmentsCsv',
            'revenue' => 'exportRevenueCsv',
            'employees' => 'exportEmployeePerformanceCsv',
            'cancellations' => 'exportCancellationCsv',
        ];

        $method = $methodMap[$type] ?? null;
        if (!$method) {
            return;
        }

        $content = $this->reportService->$method(
            $businessId,
            $locationId,
            $fechaInicio,
            $fechaFin
        );

        $filenameMap = [
            'appointments' => 'reporte_citas',
            'revenue' => 'reporte_ingresos',
            'employees' => 'reporte_empleados',
            'cancellations' => 'reporte_cancelaciones',
        ];

        $filename = ($filenameMap[$type] ?? 'reporte') . '_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($content) {
            echo chr(0xEF) . chr(0xBB) . chr(0xBF);
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render()
    {
        [$businessId, $locationId] = $this->getLocationIds();

        $services = collect();
        $employees = collect();

        if ($businessId) {
            $services = Service::where('business_id', $businessId)->orderBy('nombre')->get();
            $employees = Employee::where('business_id', $businessId)
                ->where('location_id', $locationId)
                ->orderBy('nombre')
                ->get();
        }

        return $this->renderInBusinessLayout(
            'livewire.manager.manager-reports',
            [
                'services' => $services,
                'employees' => $employees,
                'reportData' => $this->reportData,
            ],
            'Reportes Sucursal',
            'Gestion'
        );
    }
}