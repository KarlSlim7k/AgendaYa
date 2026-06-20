<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\StoreBusinessRequest;
use App\Http\Requests\Business\UpdateBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Services\BusinessService;
use Illuminate\Http\JsonResponse;

class BusinessController extends Controller
{
    public function __construct(
        private BusinessService $businessService
    ) {
    }

    /**
     * Ver el negocio activo del usuario.
     *
     * GET /api/v1/business
     */
    public function show(): BusinessResource
    {
        $business = $this->currentBusiness();
        $this->authorize('view', $business);

        return new BusinessResource($business);
    }

    /**
     * Crear un negocio (onboarding). El usuario queda como NEGOCIO_ADMIN.
     *
     * POST /api/v1/business
     */
    public function store(StoreBusinessRequest $request): JsonResponse
    {
        $business = $this->businessService->createForOwner(
            $request->user(),
            $request->validated()
        );

        return (new BusinessResource($business))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Actualizar datos del negocio activo (no su estatus de aprobación).
     *
     * PUT /api/v1/business
     */
    public function update(UpdateBusinessRequest $request): BusinessResource
    {
        $business = $this->currentBusiness();
        $this->authorize('update', $business);

        $business->update($request->validated());

        return new BusinessResource($business->fresh());
    }

    /**
     * Eliminar (soft delete) el negocio activo.
     *
     * DELETE /api/v1/business
     */
    public function destroy(): JsonResponse
    {
        $business = $this->currentBusiness();
        $this->authorize('delete', $business);

        $business->delete();

        return response()->json([
            'message' => 'Negocio eliminado correctamente',
        ]);
    }

    /**
     * Resolver el negocio activo del usuario o devolver 404.
     */
    private function currentBusiness(): Business
    {
        $business = Business::find(auth()->user()->current_business_id);

        abort_if($business === null, 404, 'No tienes un negocio activo');

        return $business;
    }
}
