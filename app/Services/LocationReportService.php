<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LocationReportService
{
    public function getAppointmentsReport(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null,
        ?int $serviceId = null,
        ?int $employeeId = null,
        ?string $estado = null
    ) {
        $query = Appointment::where('appointments.business_id', $businessId)
            ->where('appointments.business_location_id', $locationId)
            ->with(['user:id,nombre,email', 'service:id,nombre,precio', 'employee:id,nombre']);

        if ($fechaInicio) {
            $query->where('fecha_hora_inicio', '>=', $fechaInicio);
        }

        if ($fechaFin) {
            $query->where('fecha_hora_inicio', '<=', $fechaFin);
        }

        if ($serviceId) {
            $query->where('service_id', $serviceId);
        }

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        if ($estado) {
            $query->where('estado', $estado);
        }

        return $query->orderByDesc('fecha_hora_inicio');
    }

    public function getRevenueReport(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null
    ): array {
        $query = Appointment::withoutGlobalScope('business')
            ->where('appointments.business_id', $businessId)
            ->where('appointments.business_location_id', $locationId)
            ->where('appointments.estado', 'completed');

        if ($fechaInicio) {
            $query->where('appointments.fecha_hora_inicio', '>=', $fechaInicio);
        }

        if ($fechaFin) {
            $query->where('appointments.fecha_hora_inicio', '<=', $fechaFin);
        }

        $byService = (clone $query)
            ->joinSub(
                \App\Models\Service::withoutGlobalScope('business')
                    ->select('id', 'nombre', 'precio', 'business_id')
                    ->where('business_id', $businessId),
                'services',
                function ($join) use ($businessId) {
                    $join->on('appointments.service_id', '=', 'services.id')
                        ->where('services.business_id', '=', $businessId);
                }
            )
            ->select(
                'services.id as servicio_id',
                'services.nombre',
                DB::raw('COUNT(appointments.id) as cantidad'),
                DB::raw('SUM(services.precio) as ingreso_total'),
                DB::raw('AVG(services.precio) as ticket_promedio')
            )
            ->groupBy('services.id', 'services.nombre')
            ->orderByDesc('ingreso_total')
            ->get()
            ->map(function ($item) {
                return [
                    'servicio_id' => $item->servicio_id,
                    'nombre' => $item->nombre,
                    'cantidad' => (int) $item->cantidad,
                    'ingreso_total' => round((float) $item->ingreso_total, 2),
                    'ticket_promedio' => round((float) $item->ticket_promedio, 2),
                ];
            })
            ->toArray();

        $byEmployee = (clone $query)
            ->joinSub(
                Employee::withoutGlobalScope('business')
                    ->select('id', 'nombre', 'business_id')
                    ->where('business_id', $businessId),
                'employees',
                function ($join) use ($businessId) {
                    $join->on('appointments.employee_id', '=', 'employees.id')
                        ->where('employees.business_id', '=', $businessId);
                }
            )
            ->joinSub(
                \App\Models\Service::withoutGlobalScope('business')
                    ->select('id', 'nombre', 'precio', 'business_id')
                    ->where('business_id', $businessId),
                'services',
                function ($join) use ($businessId) {
                    $join->on('appointments.service_id', '=', 'services.id')
                        ->where('services.business_id', '=', $businessId);
                }
            )
            ->select(
                'employees.id as empleado_id',
                'employees.nombre',
                DB::raw('COUNT(appointments.id) as cantidad'),
                DB::raw('SUM(services.precio) as ingreso_total')
            )
            ->groupBy('employees.id', 'employees.nombre')
            ->orderByDesc('ingreso_total')
            ->get()
            ->map(function ($item) {
                return [
                    'empleado_id' => $item->empleado_id,
                    'nombre' => $item->nombre,
                    'cantidad' => (int) $item->cantidad,
                    'ingreso_total' => round((float) $item->ingreso_total, 2),
                ];
            })
            ->toArray();

        return [
            'por_servicio' => $byService,
            'por_empleado' => $byEmployee,
        ];
    }

    public function getEmployeePerformanceReport(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null
    ): array {
        $employees = Employee::withoutGlobalScope('business')
            ->where('business_id', $businessId)
            ->where('location_id', $locationId)
            ->get();

        $performance = [];

        foreach ($employees as $employee) {
            $baseQuery = Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->where('employee_id', $employee->id);

            if ($fechaInicio) {
                $baseQuery->where('fecha_hora_inicio', '>=', $fechaInicio);
            }
            if ($fechaFin) {
                $baseQuery->where('fecha_hora_inicio', '<=', $fechaFin);
            }

            $total = (clone $baseQuery)->count();
            $completed = (clone $baseQuery)->where('estado', 'completed')
                ->with('service:id,precio,duracion_minutos')
                ->get();
            $completedCount = $completed->count();
            $cancelled = (clone $baseQuery)->where('estado', 'cancelled')->count();
            $noShow = (clone $baseQuery)->where('estado', 'no_show')->count();

            $ingresos = $completed->sum(function ($a) {
                return $a->service->precio ?? 0;
            });

            $avgDuracion = $completed->count() > 0
                ? round($completed->avg(function ($a) {
                    return $a->service->duracion_minutos ?? 0;
                }), 2)
                : 0;

            $performance[] = [
                'id' => $employee->id,
                'nombre' => $employee->nombre,
                'citas_total' => $total,
                'completadas' => $completedCount,
                'canceladas' => $cancelled,
                'no_show' => $noShow,
                'ingresos' => round($ingresos, 2),
                'duracion_promedio_min' => $avgDuracion,
                'productividad' => $total > 0
                    ? round(($completedCount / $total) * 100, 2)
                    : 0,
            ];
        }

        usort($performance, fn ($a, $b) => $b['completadas'] <=> $a['completadas']);

        return $performance;
    }

    public function getCancellationReport(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null
    ): array {
        $query = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereIn('estado', ['cancelled', 'no_show'])
            ->with(['user:id,nombre,email', 'service:id,nombre', 'employee:id,nombre']);

        if ($fechaInicio) {
            $query->where('fecha_hora_inicio', '>=', $fechaInicio);
        }

        if ($fechaFin) {
            $query->where('fecha_hora_inicio', '<=', $fechaFin);
        }

        $appointments = $query->orderByDesc('fecha_hora_inicio')->get();

        $byReason = $appointments->groupBy('motivo_cancelacion')->map(function ($group, $key) {
            return [
                'motivo' => $key ?: 'Sin motivo',
                'cantidad' => $group->count(),
                'canceladas' => $group->where('estado', 'cancelled')->count(),
                'no_show' => $group->where('estado', 'no_show')->count(),
            ];
        })->values()->toArray();

        $byType = [
            'cancelled' => $appointments->where('estado', 'cancelled')->count(),
            'no_show' => $appointments->where('estado', 'no_show')->count(),
        ];

        $details = $appointments->map(function ($a) {
            return [
                'id' => $a->id,
                'fecha' => $a->fecha_hora_inicio->toDateString(),
                'cliente' => $a->user->nombre ?? 'N/A',
                'servicio' => $a->service->nombre ?? 'N/A',
                'empleado' => $a->employee->nombre ?? 'N/A',
                'estado' => $a->estado,
                'motivo' => $a->motivo_cancelacion ?? 'Sin motivo',
                'cancelado_por' => $a->cancelada_por_user_id,
            ];
        })->toArray();

        return [
            'total' => $appointments->count(),
            'por_tipo' => $byType,
            'por_motivo' => $byReason,
            'detalles' => $details,
        ];
    }

    public function exportAppointmentsCsv(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null,
        ?int $serviceId = null,
        ?int $employeeId = null,
        ?string $estado = null
    ): string {
        $appointments = $this->getAppointmentsReport(
            $businessId, $locationId, $fechaInicio, $fechaFin, $serviceId, $employeeId, $estado
        )->get();

        $lines = [];
        $lines[] = $this->csvLine(['ID', 'Fecha', 'Hora', 'Cliente', 'Email', 'Servicio', 'Empleado', 'Estado', 'Precio', 'Notas']);

        foreach ($appointments as $a) {
            $lines[] = $this->csvLine([
                $a->id,
                $a->fecha_hora_inicio->format('Y-m-d'),
                $a->fecha_hora_inicio->format('H:i'),
                $a->user->nombre ?? '',
                $a->user->email ?? '',
                $a->service->nombre ?? '',
                $a->employee->nombre ?? '',
                $a->estado,
                number_format($a->service->precio ?? 0, 2, '.', ''),
                $a->notas_cliente ?? '',
            ]);
        }

        return implode("\n", $lines);
    }

    public function exportAppointmentsXlsx(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null,
        ?int $serviceId = null,
        ?int $employeeId = null,
        ?string $estado = null
    ): string {
        return $this->exportAppointmentsCsv(
            $businessId, $locationId, $fechaInicio, $fechaFin, $serviceId, $employeeId, $estado
        );
    }

    public function exportRevenueCsv(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null
    ): string {
        $report = $this->getRevenueReport($businessId, $locationId, $fechaInicio, $fechaFin);

        $lines = [];
        $lines[] = $this->csvLine(['Servicio', 'Cantidad', 'Ingreso Total', 'Ticket Promedio']);

        foreach ($report['por_servicio'] as $row) {
            $lines[] = $this->csvLine([
                $row['nombre'],
                $row['cantidad'],
                number_format($row['ingreso_total'], 2, '.', ''),
                number_format($row['ticket_promedio'], 2, '.', ''),
            ]);
        }

        $lines[] = '';
        $lines[] = $this->csvLine(['Empleado', 'Cantidad', 'Ingreso Total']);

        foreach ($report['por_empleado'] as $row) {
            $lines[] = $this->csvLine([
                $row['nombre'],
                $row['cantidad'],
                number_format($row['ingreso_total'], 2, '.', ''),
            ]);
        }

        return implode("\n", $lines);
    }

    public function exportEmployeePerformanceCsv(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null
    ): string {
        $performance = $this->getEmployeePerformanceReport($businessId, $locationId, $fechaInicio, $fechaFin);

        $lines = [];
        $lines[] = $this->csvLine(['Empleado', 'Citas Total', 'Completadas', 'Canceladas', 'No Show', 'Ingresos', 'Productividad']);

        foreach ($performance as $row) {
            $lines[] = $this->csvLine([
                $row['nombre'],
                $row['citas_total'],
                $row['completadas'],
                $row['canceladas'],
                $row['no_show'],
                number_format($row['ingresos'], 2, '.', ''),
                $row['productividad'].'%',
            ]);
        }

        return implode("\n", $lines);
    }

    public function exportCancellationCsv(
        int $businessId,
        int $locationId,
        ?Carbon $fechaInicio = null,
        ?Carbon $fechaFin = null
    ): string {
        $report = $this->getCancellationReport($businessId, $locationId, $fechaInicio, $fechaFin);

        $lines = [];
        $lines[] = $this->csvLine(['Fecha', 'Cliente', 'Servicio', 'Empleado', 'Estado', 'Motivo', 'Cancelado Por']);

        foreach ($report['detalles'] as $row) {
            $lines[] = $this->csvLine([
                $row['fecha'],
                $row['cliente'],
                $row['servicio'],
                $row['empleado'],
                $row['estado'],
                $row['motivo'],
                $row['cancelado_por'] ?? '',
            ]);
        }

        return implode("\n", $lines);
    }

    private function csvLine(array $fields): string
    {
        return implode(',', array_map(function ($field) {
            $field = (string) $field;
            if (str_contains($field, ',') || str_contains($field, '"') || str_contains($field, "\n") || str_contains($field, "\r")) {
                return '"'.str_replace('"', '""', $field).'"';
            }

            return $field;
        }, $fields));
    }
}
