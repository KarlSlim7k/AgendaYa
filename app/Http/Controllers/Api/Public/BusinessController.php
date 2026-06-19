<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Public\BusinessDetailResource;
use App\Http\Resources\Public\BusinessListResource;
use App\Http\Resources\ServiceResource;
use App\Models\Business;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BusinessController extends Controller
{
    /**
     * Lista p\u00fablica de negocios para discovery.
     *
     * GET /api/v1/businesses
     * Query params:
     *  - category: string (peluqueria, clinica, taller_mecanico, spa, etc.)
     *  - search: string (busca en nombre, descripcion)
     *  - location: string (ciudad o estado de la sucursal)
     *  - sort: recent | rating | name (default: recent)
     *  - per_page: int (default: 15)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Business::query()
            ->where('estado', 'approved')
            ->with(['activeLocations'])
            ->withCount([
                'activeLocations as active_locations_count',
                'services as total_services' => fn($q) => $q->where('activo', true),
                'employees as total_employees' => fn($q) => $q->whereNotIn('estado', ['baja']),
            ]);

        if ($request->filled('category')) {
            $query->where('categoria', $request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        if ($request->filled('location')) {
            $location = $request->location;
            $query->whereHas('activeLocations', function ($q) use ($location) {
                $q->where('ciudad', 'like', "%{$location}%")
                    ->orWhere('estado', 'like', "%{$location}%");
            });
        }

        $sort = $request->input('sort', 'recent');
        match ($sort) {
            'rating' => $query->orderByRaw('calificacion_promedio IS NULL, calificacion_promedio DESC')
                ->orderByDesc('total_resenas'),
            'name' => $query->orderBy('nombre'),
            default => $query->orderByDesc('created_at'),
        };

        $perPage = min((int) $request->input('per_page', 15), 50);
        $businesses = $query->paginate($perPage);

        return BusinessListResource::collection($businesses);
    }

    /**
     * Detalle p\u00fablico de un negocio por slug.
     *
     * GET /api/v1/businesses/by-slug/{slug}
     */
    public function showBySlug(string $slug): BusinessDetailResource
    {
        $business = Business::query()
            ->where('slug', $slug)
            ->where('estado', 'approved')
            ->with(['activeLocations', 'services' => function ($q) {
                $q->where('activo', true)->orderBy('precio');
            }])
            ->firstOrFail();

        return new BusinessDetailResource($business);
    }

    /**
     * Detalle p\u00fablico de un negocio por ID (backwards compat).
     *
     * GET /api/v1/businesses/{id}
     */
    public function show(int $id): BusinessDetailResource
    {
        $business = Business::query()
            ->where('estado', 'approved')
            ->with(['activeLocations', 'services' => function ($q) {
                $q->where('activo', true)->orderBy('precio');
            }])
            ->findOrFail($id);

        return new BusinessDetailResource($business);
    }

    /**
     * Lista servicios activos de un negocio (p\u00fablico).
     *
     * GET /api/v1/businesses/{id}/services
     */
    public function services(int $id): AnonymousResourceCollection
    {
        $business = Business::query()
            ->where('estado', 'approved')
            ->findOrFail($id);

        $services = $business->services()
            ->where('activo', true)
            ->orderBy('precio')
            ->get();

        return ServiceResource::collection($services);
    }

    /**
     * Lista las categor\u00edas \u00fanicas disponibles (para filtros en landing).
     *
     * GET /api/v1/businesses/filters/categories
     */
    public function categories(): JsonResponse
    {
        $businesses = Business::query()
            ->where('estado', 'approved')
            ->select('categoria')
            ->distinct()
            ->pluck('categoria')
            ->filter()
            ->map(fn($cat) => [
                'value' => $cat,
                'label' => \App\Models\Business::where('categoria', $cat)->first()?->categoria_label ?? ucfirst($cat),
            ])
            ->values();

        return response()->json(['data' => $businesses]);
    }

    /**
     * Lista las ciudades \u00fanicas donde hay negocios aprobados.
     *
     * GET /api/v1/businesses/filters/cities
     */
    public function cities(): JsonResponse
    {
        $cities = \App\Models\BusinessLocation::query()
            ->whereHas('business', fn($q) => $q->where('estado', 'approved'))
            ->where('activo', true)
            ->select('ciudad')
            ->distinct()
            ->orderBy('ciudad')
            ->pluck('ciudad')
            ->filter()
            ->values();

        return response()->json(['data' => $cities]);
    }
}
