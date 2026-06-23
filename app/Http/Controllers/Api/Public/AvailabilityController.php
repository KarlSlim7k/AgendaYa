<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\ScheduleTemplate;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\CacheService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints p\u00fablicos para que el cliente explore disponibilidad
 * sin comprometerse a reservar.
 *
 * Pensados para alimentar la vista /disponibilidad con calendar grid
 * y res\u00famen de slots.
 */
class AvailabilityController extends Controller
{
    public function __construct(
        private AvailabilityService $availabilityService
    ) {}

    /**
     * Lista businesses aprobados con sus servicios y sucursales activas.
     * Usado para poblar los selects del frontend.
     *
     * GET /api/v1/public/availability/businesses
     */
    public function businesses(Request $request): JsonResponse
    {
        $data = CacheService::remember('public.availability.businesses', 60, function () {
            $businesses = Business::query()
                ->where('estado', 'approved')
                ->whereHas('services', fn($q) => $q->where('activo', true))
                ->whereHas('activeLocations')
                ->with([
                    'activeLocations',
                    'services' => fn($q) => $q->where('activo', true)->orderBy('nombre'),
                ])
                ->withCount([
                    'services as services_count' => fn($q) => $q->where('activo', true),
                    'activeLocations as active_locations_count',
                ])
                ->orderBy('nombre')
                ->limit(100)
                ->get();

            return $businesses->map(function (Business $business) {
                $firstLocation = $business->activeLocations->first();
                return [
                    'id' => $business->id,
                    'slug' => $business->slug,
                    'nombre' => $business->nombre,
                    'categoria' => $business->categoria,
                    'logo_url' => $business->logo_url,
                    'ciudad' => $firstLocation?->ciudad,
                    'servicios' => $business->services->map(fn(Service $s) => [
                        'id' => $s->id,
                        'nombre' => $s->nombre,
                        'duracion_minutos' => $s->duracion_minutos,
                        'precio' => (float) $s->precio,
                        'precio_formato' => '$' . number_format((float) $s->precio, 2),
                    ])->values(),
                    'sucursales' => $business->activeLocations->map(fn(BusinessLocation $l) => [
                        'id' => $l->id,
                        'nombre' => $l->nombre,
                        'ciudad' => $l->ciudad,
                        'zona_horaria' => $l->zona_horaria,
                    ])->values(),
                ];
            })->values();
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Resumen de slots disponibles por d\u00eda en un rango.
     * Ideal para mostrar densidad en un calendar grid.
     *
     * GET /api/v1/public/availability/summary
     * Query:
     *  - business_id (required)
     *  - service_id (required)
     *  - location_id (required)
     *  - fecha_inicio (Y-m-d, required)
     *  - fecha_fin (Y-m-d, required, m\u00e1x 31 d\u00edas desde inicio)
     *  - employee_id (optional)
     */
    public function summary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'location_id' => ['required', 'integer', 'exists:business_locations,id'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
        ]);

        $start = Carbon::parse($validated['fecha_inicio'])->startOfDay();
        $end = Carbon::parse($validated['fecha_fin'])->startOfDay();

        if ($start->diffInDays($end) > 31) {
            return response()->json([
                'message' => 'El rango no puede superar 31 d\u00edas',
                'code' => 'DATE_RANGE_EXCEEDED',
            ], 422);
        }

        $slots = $this->availabilityService->generateSlots(
            $validated['business_id'],
            $validated['service_id'],
            $validated['location_id'],
            $start,
            $end,
            $validated['employee_id'] ?? null
        );

        // Agrupar slots por d\u00eda
        $byDay = [];
        foreach ($slots as $slot) {
            $fecha = Carbon::parse($slot['fecha_hora_inicio'])->format('Y-m-d');
            $byDay[$fecha] = ($byDay[$fecha] ?? 0) + 1;
        }

        $days = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m-d');
            $days[] = [
                'fecha' => $key,
                'slots_count' => $byDay[$key] ?? 0,
                'es_hoy' => $cursor->isToday(),
                'es_pasado' => $cursor->lt(now()->startOfDay()),
                'es_fin_semana' => $cursor->isWeekend(),
            ];
            $cursor->addDay();
        }

        return response()->json([
            'data' => [
                'days' => $days,
                'total_slots' => $slots->count(),
                'rango' => [
                    'fecha_inicio' => $start->format('Y-m-d'),
                    'fecha_fin' => $end->format('Y-m-d'),
                ],
            ],
        ]);
    }

    /**
     * Slots detallados de un d\u00eda espec\u00edfico con empleados disponibles.
     *
     * GET /api/v1/public/availability/day
     * Query:
     *  - business_id (required)
     *  - service_id (required)
     *  - location_id (required)
     *  - fecha (Y-m-d, required)
     *  - employee_id (optional)
     */
    public function day(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'location_id' => ['required', 'integer', 'exists:business_locations,id'],
            'fecha' => ['required', 'date'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
        ]);

        $date = Carbon::parse($validated['fecha'])->startOfDay();

        $slots = $this->availabilityService->generateSlots(
            $validated['business_id'],
            $validated['service_id'],
            $validated['location_id'],
            $date,
            $date,
            $validated['employee_id'] ?? null
        );

        $byEmployee = [];
        foreach ($slots as $slot) {
            $eid = $slot['employee_id'];
            $byEmployee[$eid] ??= [
                'employee_id' => $eid,
                'employee_nombre' => $slot['employee_nombre'],
                'slots' => [],
            ];
            $byEmployee[$eid]['slots'][] = [
                'inicio' => Carbon::parse($slot['fecha_hora_inicio'])->format('H:i'),
                'fin' => Carbon::parse($slot['fecha_hora_fin'])->format('H:i'),
                'iso' => $slot['fecha_hora_inicio']->toIso8601String(),
                'precio' => (float) $slot['precio'],
                'precio_formato' => '$' . number_format((float) $slot['precio'], 2),
            ];
        }

        return response()->json([
            'data' => [
                'fecha' => $date->format('Y-m-d'),
                'fecha_label' => $date->locale('es')->isoFormat('dddd D [de] MMMM'),
                'es_hoy' => $date->isToday(),
                'es_pasado' => $date->lt(now()->startOfDay()),
                'slots_por_empleado' => array_values($byEmployee),
                'total_slots' => $slots->count(),
            ],
        ]);
    }
}
