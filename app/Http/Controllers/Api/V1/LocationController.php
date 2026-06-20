<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\SortsQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\BusinessLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends Controller
{
    use SortsQuery;

    /**
     * Listar sucursales del negocio activo.
     *
     * GET /api/v1/locations
     *
     * El Global Scope de BusinessLocation filtra por current_business_id;
     * para NEGOCIO_MANAGER, ScopeByLocation lo limita a su sucursal.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('sucursal.read');

        $query = BusinessLocation::query()
            ->when($request->has('activo'), fn ($q) => $q->where('activo', $request->boolean('activo')))
            ->when($request->search, fn ($q) => $q->where('nombre', 'like', "%{$request->search}%"));

        $this->applySort($query, $request, ['nombre', 'ciudad', 'created_at'], 'nombre');

        return LocationResource::collection($query->paginate($request->per_page ?? 15));
    }

    /**
     * Ver una sucursal.
     *
     * GET /api/v1/locations/{location}
     */
    public function show(BusinessLocation $location): LocationResource
    {
        $this->authorize('view', $location);

        return new LocationResource($location);
    }

    /**
     * Crear una sucursal en el negocio activo.
     *
     * POST /api/v1/locations
     */
    public function store(StoreLocationRequest $request): JsonResponse
    {
        $this->authorize('create', BusinessLocation::class);

        $location = BusinessLocation::create(array_merge(
            $request->validated(),
            ['business_id' => auth()->user()->current_business_id]
        ));

        return (new LocationResource($location))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Actualizar una sucursal.
     *
     * PUT /api/v1/locations/{location}
     */
    public function update(UpdateLocationRequest $request, BusinessLocation $location): LocationResource
    {
        $this->authorize('update', $location);

        $location->update($request->validated());

        return new LocationResource($location->fresh());
    }

    /**
     * Eliminar (soft delete) una sucursal.
     *
     * DELETE /api/v1/locations/{location}
     */
    public function destroy(BusinessLocation $location): JsonResponse
    {
        $this->authorize('delete', $location);

        $location->delete();

        return response()->json([
            'message' => 'Sucursal eliminada correctamente',
        ]);
    }
}
