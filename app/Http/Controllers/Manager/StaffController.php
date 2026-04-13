<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\CreateStaffRequest;
use App\Http\Requests\Staff\UpdateStaffRoleRequest;
use App\Services\StaffManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function __construct(
        private StaffManagementService $staffService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $search = $request->query('search');

        $staff = $this->staffService->listLocationStaff(
            $user->current_business_id,
            $user->current_location_id,
            $search
        );

        return response()->json(['data' => $staff]);
    }

    public function store(CreateStaffRequest $request): JsonResponse
    {
        $user = $request->user();

        try {
            $businessUserRole = $this->staffService->addStaffToLocation(
                $user->current_business_id,
                $user->current_location_id,
                $request->validated(),
                $user->id
            );

            return response()->json([
                'message' => 'Usuario agregado correctamente a la sucursal.',
                'data' => $businessUserRole,
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(UpdateStaffRoleRequest $request, int $userId): JsonResponse
    {
        $user = $request->user();

        try {
            $businessUserRole = $this->staffService->updateStaffRole(
                $user->current_business_id,
                $user->current_location_id,
                $userId,
                $request->validated('role'),
                $user->id
            );

            return response()->json([
                'message' => 'Rol actualizado correctamente.',
                'data' => $businessUserRole,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Usuario no encontrado en esta sucursal.'], 404);
        }
    }

    public function destroy(int $userId): JsonResponse
    {
        $user = request()->user();

        try {
            $this->staffService->removeStaffFromLocation(
                $user->current_business_id,
                $user->current_location_id,
                $userId
            );

            return response()->json(['message' => 'Usuario removido de la sucursal.']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Usuario no encontrado en esta sucursal.'], 404);
        }
    }
}