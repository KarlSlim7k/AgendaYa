<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Services\ReportsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationMetricsController extends Controller
{
    protected ReportsService $reportsService;

    public function __construct(ReportsService $reportsService)
    {
        $this->reportsService = $reportsService;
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

    public function dashboard(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        return response()->json([
            'data' => $this->reportsService->getLocationDashboardMetrics($businessId, $locationId),
        ]);
    }

    public function appointments(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        return response()->json([
            'data' => $this->reportsService->getLocationAppointmentMetrics($businessId, $locationId),
        ]);
    }

    public function kpis(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        $period = $request->input('period', 'month');

        return response()->json([
            'data' => $this->reportsService->getLocationMetricsByPeriod($businessId, $locationId, $period),
        ]);
    }

    public function chartData(Request $request): JsonResponse
    {
        [$businessId, $locationId] = $this->resolveLocation($request);

        if (!$businessId || !$locationId) {
            return response()->json(['message' => 'Sin sucursal asignada o permisos insuficientes'], 403);
        }

        return response()->json([
            'data' => $this->reportsService->getLocationAppointmentsChartData($businessId, $locationId),
        ]);
    }
}