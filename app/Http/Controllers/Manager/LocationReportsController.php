<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Services\LocationReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LocationReportsController extends Controller
{
    protected LocationReportService $reportService;

    public function __construct(LocationReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    private function resolveLocation(Request $request): array
    {
        $user = $request->user();

        if (!$user || !$user->current_business_id || !$user->current_location_id) {
            return [null, null];
        }

        if (!$user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            return [null, null];
        }

        return [$user->current_business_id, $user->current_location_id];
    }

    private function parseDates(Request $request): array
    {
        $fechaInicio = $request->filled('fecha_inicio')
            ? Carbon::parse($request->input('fecha_inicio'))
            : Carbon::now()->startOfMonth();

        $fechaFin = $request->filled('fecha_fin')
            ? Carbon::parse($request->input('fecha_fin'))
            : Carbon::now()->endOfMonth();

        return [$fechaInicio, $fechaFin];
    }

    public function appointments(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'service_id' => 'nullable|integer',
            'employee_id' => 'nullable|integer',
            'estado' => 'nullable|in:pending,confirmed,completed,cancelled,no_show',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);

        $appointments = $this->reportService->getAppointmentsReport(
            $businessId,
            $locationId,
            $fechaInicio,
            $fechaFin,
            $request->input('service_id'),
            $request->input('employee_id'),
            $request->input('estado')
        )->get();

        return response()->json(['data' => $appointments]);
    }

    public function revenue(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);

        return response()->json([
            'data' => $this->reportService->getRevenueReport($businessId, $locationId, $fechaInicio, $fechaFin),
        ]);
    }

    public function employees(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);

        return response()->json([
            'data' => $this->reportService->getEmployeePerformanceReport($businessId, $locationId, $fechaInicio, $fechaFin),
        ]);
    }

    public function cancellations(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);

        return response()->json([
            'data' => $this->reportService->getCancellationReport($businessId, $locationId, $fechaInicio, $fechaFin),
        ]);
    }

    public function exportAppointments(Request $request): StreamedResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            abort(403, 'Sin sucursal asignada o permisos insuficientes');
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'service_id' => 'nullable|integer',
            'employee_id' => 'nullable|integer',
            'estado' => 'nullable|in:pending,confirmed,completed,cancelled,no_show',
            'formato' => 'nullable|in:csv,xlsx',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);
        $formato = $request->input('formato', 'csv');

        $method = $formato === 'xlsx' ? 'exportAppointmentsXlsx' : 'exportAppointmentsCsv';
        $content = $this->reportService->$method(
            $businessId, $locationId, $fechaInicio, $fechaFin,
            $request->input('service_id'),
            $request->input('employee_id'),
            $request->input('estado')
        );

        $ext = $formato === 'xlsx' ? 'csv' : 'csv';
        $filename = 'reporte_citas_' . date('Y-m-d_His') . '.' . $ext;

        return response()->streamDownload(function () use ($content) {
            echo chr(0xEF) . chr(0xBB) . chr(0xBF);
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportRevenue(Request $request): StreamedResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            abort(403, 'Sin sucursal asignada o permisos insuficientes');
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'formato' => 'nullable|in:csv,xlsx',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);

        $content = $this->reportService->exportRevenueCsv($businessId, $locationId, $fechaInicio, $fechaFin);
        $filename = 'reporte_ingresos_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($content) {
            echo chr(0xEF) . chr(0xBB) . chr(0xBF);
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportEmployees(Request $request): StreamedResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            abort(403, 'Sin sucursal asignada o permisos insuficientes');
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'formato' => 'nullable|in:csv,xlsx',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);

        $content = $this->reportService->exportEmployeePerformanceCsv($businessId, $locationId, $fechaInicio, $fechaFin);
        $filename = 'reporte_empleados_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($content) {
            echo chr(0xEF) . chr(0xBB) . chr(0xBF);
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportCancellations(Request $request): StreamedResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            abort(403, 'Sin sucursal asignada o permisos insuficientes');
        }

        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'formato' => 'nullable|in:csv,xlsx',
        ]);

        [$fechaInicio, $fechaFin] = $this->parseDates($request);

        $content = $this->reportService->exportCancellationCsv($businessId, $locationId, $fechaInicio, $fechaFin);
        $filename = 'reporte_cancelaciones_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($content) {
            echo chr(0xEF) . chr(0xBB) . chr(0xBF);
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}