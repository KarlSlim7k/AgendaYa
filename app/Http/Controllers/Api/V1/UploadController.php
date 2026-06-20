<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Upload\ImageUploadRequest;
use App\Http\Resources\BusinessResource;
use App\Http\Resources\EmployeeResource;
use App\Models\Business;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    /**
     * Subir/actualizar el logo del negocio activo.
     *
     * POST /api/v1/uploads/business-logo
     */
    public function businessLogo(ImageUploadRequest $request): JsonResponse
    {
        $business = Business::find(auth()->user()->current_business_id);
        abort_if($business === null, 404, 'No tienes un negocio activo');

        $this->authorize('update', $business);

        $this->deleteIfLocal($business->logo_url);
        $url = $this->storeImage($request, "business/{$business->id}/logo");

        $business->logo_url = $url;
        $business->save();

        return response()->json([
            'message' => 'Logo actualizado',
            'url' => $url,
            'data' => new BusinessResource($business->fresh()),
        ]);
    }

    /**
     * Subir/actualizar el avatar de un empleado.
     *
     * POST /api/v1/uploads/employee-avatar/{employee}
     */
    public function employeeAvatar(ImageUploadRequest $request, Employee $employee): JsonResponse
    {
        if ($employee->business_id !== auth()->user()->current_business_id) {
            abort(403, 'No autorizado para modificar este recurso');
        }

        $this->authorize('empleado.update');

        $this->deleteIfLocal($employee->avatar_url);
        $url = $this->storeImage($request, "employees/{$employee->id}/avatar");

        $employee->avatar_url = $url;
        $employee->save();

        return response()->json([
            'message' => 'Avatar actualizado',
            'url' => $url,
            'data' => new EmployeeResource($employee->fresh()->load('services:id,nombre')),
        ]);
    }

    /**
     * Guardar la imagen en el disco público y devolver su URL.
     */
    private function storeImage(ImageUploadRequest $request, string $directory): string
    {
        $path = $request->file('imagen')->store($directory, 'public');

        return Storage::disk('public')->url($path);
    }

    /**
     * Borrar el archivo anterior si vivía en nuestro disco público
     * (no tocar URLs externas que el usuario haya puesto manualmente).
     */
    private function deleteIfLocal(?string $url): void
    {
        if (! $url) {
            return;
        }

        $prefix = Storage::disk('public')->url('');
        if (str_starts_with($url, $prefix)) {
            $relative = ltrim(substr($url, strlen($prefix)), '/');
            Storage::disk('public')->delete($relative);
        }
    }
}
