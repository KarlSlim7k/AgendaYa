<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportsService;
use App\Http\Resources\DashboardMetricsResource;
use App\Http\Resources\AppointmentReportResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    protected ReportsService $reportsService;

    public function __construct(ReportsService $reportsService)
    {
        $this->reportsService = $reportsService;
    }

    private function resolveBusiness(Request $request): ?\App\Models\Business
    {
        $business = $request->user()->currentBusiness;

        if (!$business) {
            return null;
        }

        return $business;
    }

    public function dashboard(Request $request): JsonResponse
    {
        $business = $this->resolveBusiness($request);

        if (!$business) {
            return response()->json(['message' => 'No se encontró negocio activo'], 404);
        }

        $metrics = $this->reportsService->getDashboardMetrics($business);

        return response()->json([
            'data' => new DashboardMetricsResource($metrics),
        ]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'service_id' => 'nullable|integer|exists:services,id',
            'employee_id' => 'nullable|integer|exists:employees,id',
            'estado' => 'nullable|in:pending,confirmed,completed,cancelled,no_show',
        ]);

        $business = $this->resolveBusiness($request);

        if (!$business) {
            return response()->json(['message' => 'No se encontró negocio activo'], 404);
        }

        $appointments = $this->reportsService->getAppointmentsReport(
            $business,
            Carbon::parse($request->fecha_inicio),
            Carbon::parse($request->fecha_fin),
            $request->service_id,
            $request->employee_id,
            $request->estado
        )->get();

        return response()->json([
            'data' => AppointmentReportResource::collection($appointments),
        ]);
    }

    public function topServices(Request $request): JsonResponse
    {
        $request->validate([
            'limit' => 'nullable|integer|min:1|max:20',
        ]);

        $business = $this->resolveBusiness($request);

        if (!$business) {
            return response()->json(['message' => 'No se encontró negocio activo'], 404);
        }

        $topServices = $this->reportsService->getTopServices(
            $business,
            $request->input('limit', 5)
        );

        return response()->json([
            'data' => $topServices,
        ]);
    }

    public function chartData(Request $request): JsonResponse
    {
        $business = $this->resolveBusiness($request);

        if (!$business) {
            return response()->json(['message' => 'No se encontró negocio activo'], 404);
        }

        $chartData = $this->reportsService->getAppointmentsChartData($business);

        return response()->json([
            'data' => $chartData,
        ]);
    }

    public function exportAppointments(Request $request): StreamedResponse
    {
        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'service_id' => 'nullable|integer|exists:services,id',
            'employee_id' => 'nullable|integer|exists:employees,id',
            'estado' => 'nullable|in:pending,confirmed,completed,cancelled,no_show',
        ]);

        $business = $this->resolveBusiness($request);

        if (!$business) {
            abort(404, 'No se encontró negocio activo');
        }

        $fechaInicio = $request->filled('fecha_inicio')
            ? Carbon::parse($request->fecha_inicio)
            : Carbon::now()->startOfMonth();

        $fechaFin = $request->filled('fecha_fin')
            ? Carbon::parse($request->fecha_fin)
            : Carbon::now()->endOfMonth();

        $appointments = $this->reportsService->getAppointmentsReport(
            $business,
            $fechaInicio,
            $fechaFin,
            $request->service_id,
            $request->employee_id,
            $request->estado
        )->get();

        $filename = 'reporte_citas_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($appointments) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, ['ID', 'Fecha', 'Hora Inicio', 'Hora Fin', 'Cliente', 'Email', 'Servicio', 'Empleado', 'Estado', 'Precio', 'Notas']);

            foreach ($appointments as $a) {
                fputcsv($file, [
                    $a->id,
                    $a->fecha_hora_inicio->format('Y-m-d'),
                    $a->fecha_hora_inicio->format('H:i'),
                    $a->fecha_hora_fin->format('H:i'),
                    $a->user->nombre ?? '',
                    $a->user->email ?? '',
                    $a->service->nombre ?? '',
                    $a->employee->nombre ?? '',
                    $a->estado,
                    number_format($a->service->precio ?? 0, 2),
                    $a->notas_cliente ?? '',
                ]);
            }

            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
