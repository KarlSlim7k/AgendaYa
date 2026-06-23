<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Scopes\TenantScope;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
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
        $query = Appointment::withoutGlobalScope(TenantScope::class)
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
                \App\Models\Service::withoutGlobalScope(TenantScope::class)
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
                Employee::withoutGlobalScope(TenantScope::class)
                    ->select('id', 'nombre', 'business_id')
                    ->where('business_id', $businessId),
                'employees',
                function ($join) use ($businessId) {
                    $join->on('appointments.employee_id', '=', 'employees.id')
                        ->where('employees.business_id', '=', $businessId);
                }
            )
            ->joinSub(
                \App\Models\Service::withoutGlobalScope(TenantScope::class)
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
        $employees = Employee::withoutGlobalScope(TenantScope::class)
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

    // ──────────────────────────────────────────────
    //  Métricas de sucursal (delegadas desde ReportsService)
    // ──────────────────────────────────────────────

    public function getLocationDashboardMetrics(int $businessId, int $locationId): array
    {
        return [
            'citas' => $this->getLocationAppointmentMetrics($businessId, $locationId),
            'ingresos' => $this->getLocationRevenueMetrics($businessId, $locationId),
            'clientes' => $this->getLocationClientMetrics($businessId, $locationId),
            'operacion' => $this->getLocationOperationalMetrics($businessId, $locationId),
            'top_servicios' => $this->getLocationTopServices($businessId, $locationId),
            'productividad_empleados' => $this->getLocationEmployeeProductivity($businessId, $locationId),
        ];
    }

    public function getLocationAppointmentMetrics(int $businessId, int $locationId): array
    {
        $now = Carbon::now();
        $startOfWeek = $now->copy()->startOfWeek();
        $startOfMonth = $now->copy()->startOfMonth();

        return [
            'hoy' => Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->whereDate('fecha_hora_inicio', $now->toDateString())
                ->whereIn('estado', ['pending', 'confirmed'])
                ->count(),

            'semana' => Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->whereBetween('fecha_hora_inicio', [$startOfWeek, $now->copy()->endOfWeek()])
                ->whereIn('estado', ['pending', 'confirmed', 'completed'])
                ->count(),

            'mes' => Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->whereBetween('fecha_hora_inicio', [$startOfMonth, $now->copy()->endOfMonth()])
                ->whereIn('estado', ['pending', 'confirmed', 'completed'])
                ->count(),
        ];
    }

    public function getLocationRevenueMetrics(int $businessId, int $locationId): array
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $monthlyAppointments = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->where('estado', 'completed')
            ->with('service:id,precio')
            ->get();

        $ingresosMes = $monthlyAppointments->sum(function ($appointment) {
            return $appointment->service->precio ?? 0;
        });

        $citasCompletadas = $monthlyAppointments->count();

        return [
            'mes' => round($ingresosMes, 2),
            'promedio_cita' => $citasCompletadas > 0
                ? round($ingresosMes / $citasCompletadas, 2)
                : 0,
            'citas_completadas' => $citasCompletadas,
        ];
    }

    public function getLocationClientMetrics(int $businessId, int $locationId): array
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $clientesUnicosMes = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->distinct('user_id')
            ->count('user_id');

        $clientesNuevos = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->whereNotExists(function ($query) use ($businessId, $locationId, $startOfMonth) {
                $query->select(DB::raw(1))
                    ->from('appointments as prev')
                    ->whereColumn('prev.user_id', 'appointments.user_id')
                    ->where('prev.business_id', $businessId)
                    ->where('prev.business_location_id', $locationId)
                    ->where('prev.fecha_hora_inicio', '<', $startOfMonth);
            })
            ->distinct('user_id')
            ->count('user_id');

        $clientesRecurrentes = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->select('user_id', DB::raw('COUNT(*) as citas_count'))
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= 2')
            ->count();

        return [
            'unicos_mes' => $clientesUnicosMes,
            'nuevos_mes' => $clientesNuevos,
            'recurrentes' => $clientesRecurrentes,
        ];
    }

    public function getLocationOperationalMetrics(int $businessId, int $locationId): array
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $allAppointments = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->get();

        $total = $allAppointments->count();
        $cancelled = $allAppointments->where('estado', 'cancelled')->count();
        $noShow = $allAppointments->where('estado', 'no_show')->count();
        $completed = $allAppointments->where('estado', 'completed')->count();
        $confirmed = $allAppointments->where('estado', 'confirmed')->count();

        $diasMes = $startOfMonth->diffInDays($endOfMonth) + 1;
        $slotsDisponibles = $diasMes * 8;
        $citasOcupadas = $completed + $confirmed;
        $tasaOcupacion = $slotsDisponibles > 0
            ? round(($citasOcupadas / $slotsDisponibles) * 100, 2)
            : 0;

        $completedAppointments = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->where('estado', 'completed')
            ->with('service:id,precio')
            ->get();

        $ingresosCompletados = $completedAppointments->sum(function ($a) {
            return $a->service->precio ?? 0;
        });

        $ticketPromedio = $completed > 0
            ? round($ingresosCompletados / $completed, 2)
            : 0;

        $clientesNuevosCount = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->whereNotExists(function ($query) use ($businessId, $locationId, $startOfMonth) {
                $query->select(DB::raw(1))
                    ->from('appointments as prev')
                    ->whereColumn('prev.user_id', 'appointments.user_id')
                    ->where('prev.business_id', $businessId)
                    ->where('prev.business_location_id', $locationId)
                    ->where('prev.fecha_hora_inicio', '<', $startOfMonth);
            })
            ->distinct('user_id')
            ->count('user_id');

        $clientesUnicosCount = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->distinct('user_id')
            ->count('user_id');

        $clientesRecurrentesCount = max(0, $clientesUnicosCount - $clientesNuevosCount);

        return [
            'tasa_ocupacion' => $tasaOcupacion,
            'tasa_cancelacion' => $total > 0 ? round(($cancelled / $total) * 100, 2) : 0,
            'tasa_no_show' => $total > 0 ? round(($noShow / $total) * 100, 2) : 0,
            'ticket_promedio' => $ticketPromedio,
            'clientes_nuevos_vs_recurrentes' => [
                'nuevos' => $clientesNuevosCount,
                'recurrentes' => $clientesRecurrentesCount,
                'ratio' => $clientesRecurrentesCount > 0
                    ? round($clientesNuevosCount / $clientesRecurrentesCount, 2)
                    : ($clientesNuevosCount > 0 ? (float) $clientesNuevosCount : 0),
            ],
        ];
    }

    public function getLocationTopServices(int $businessId, int $locationId, int $limit = 5): array
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        return Appointment::withoutGlobalScope(TenantScope::class)
            ->where('appointments.business_id', $businessId)
            ->where('appointments.business_location_id', $locationId)
            ->whereBetween('appointments.fecha_hora_inicio', [$startOfMonth, $endOfMonth])
            ->joinSub(
                Service::withoutGlobalScope(TenantScope::class)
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
                DB::raw('SUM(services.precio) as ingresos')
            )
            ->groupBy('services.id', 'services.nombre')
            ->orderByDesc('cantidad')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'servicio_id' => $item->servicio_id,
                    'nombre' => $item->nombre,
                    'cantidad' => $item->cantidad,
                    'ingresos' => round($item->ingresos, 2),
                ];
            })
            ->toArray();
    }

    public function getLocationEmployeeProductivity(int $businessId, int $locationId): array
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $employees = Employee::withoutGlobalScope(TenantScope::class)
            ->where('business_id', $businessId)
            ->where('location_id', $locationId)
            ->get();

        $productivity = [];

        foreach ($employees as $employee) {
            $totalAppointments = Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->where('employee_id', $employee->id)
                ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
                ->count();

            $completedAppointments = Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->where('employee_id', $employee->id)
                ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
                ->where('estado', 'completed')
                ->with('service:id,precio')
                ->get();

            $completed = $completedAppointments->count();
            $cancelled = Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->where('employee_id', $employee->id)
                ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
                ->where('estado', 'cancelled')
                ->count();

            $noShow = Appointment::where('business_id', $businessId)
                ->where('business_location_id', $locationId)
                ->where('employee_id', $employee->id)
                ->whereBetween('fecha_hora_inicio', [$startOfMonth, $endOfMonth])
                ->where('estado', 'no_show')
                ->count();

            $ingresos = $completedAppointments->sum(function ($a) {
                return $a->service->precio ?? 0;
            });

            $productivity[] = [
                'id' => $employee->id,
                'nombre' => $employee->nombre,
                'citas_total' => $totalAppointments,
                'completadas' => $completed,
                'canceladas' => $cancelled,
                'no_show' => $noShow,
                'ingresos' => round($ingresos, 2),
                'tasa_completado' => $totalAppointments > 0
                    ? round(($completed / $totalAppointments) * 100, 2)
                    : 0,
            ];
        }

        usort($productivity, fn ($a, $b) => $b['completadas'] <=> $a['completadas']);

        return $productivity;
    }

    public function getLocationAppointmentsChartData(int $businessId, int $locationId): array
    {
        $endDate = Carbon::now();
        $startDate = $endDate->copy()->subDays(29);

        $appointments = Appointment::where('business_id', $businessId)
            ->where('business_location_id', $locationId)
            ->whereBetween('fecha_hora_inicio', [$startDate, $endDate])
            ->select(
                DB::raw('DATE(fecha_hora_inicio) as fecha'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get()
            ->pluck('total', 'fecha')
            ->toArray();

        $labels = [];
        $data = [];

        for ($i = 29; $i >= 0; $i--) {
            $date = $endDate->copy()->subDays($i)->toDateString();
            $labels[] = Carbon::parse($date)->format('d M');
            $data[] = $appointments[$date] ?? 0;
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    public function getLocationMetricsByPeriod(int $businessId, int $locationId, string $period): array
    {
        return Cache::remember(
            "location.metrics.{$businessId}.{$locationId}.{$period}",
            now()->addMinutes(5),
            function () use ($businessId, $locationId, $period) {
                $metrics = $this->getLocationDashboardMetrics($businessId, $locationId);
                $metrics['periodo'] = $period;
                $metrics['chart_data'] = $this->getLocationAppointmentsChartData($businessId, $locationId);

                return $metrics;
            }
        );
    }

    public function invalidateLocationCache(int $businessId, int $locationId): void
    {
        $periods = ['today', 'week', 'month', 'year'];
        foreach ($periods as $period) {
            Cache::forget("location.metrics.{$businessId}.{$locationId}.{$period}");
        }
    }
}
