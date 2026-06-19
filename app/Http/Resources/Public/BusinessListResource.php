<?php

namespace App\Http\Resources\Public;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource optimizado para listas p\u00fablicas de negocios (discovery).
 *
 * Incluye lo m\u00ednimo necesario para mostrar cards en landing:
 * info b\u00e1sica, primera sucursal para geolocalizaci\u00f3n, rating y URLs p\u00fablicas.
 */
class BusinessListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Business $business */
        $business = $this->resource;

        $firstLocation = $business->activeLocations->first();

        return [
            'id' => $business->id,
            'slug' => $business->slug,
            'nombre' => $business->nombre,
            'categoria' => $business->categoria,
            'categoria_label' => $business->categoria_label,
            'descripcion' => $business->descripcion,
            'logo_url' => $business->logo_url,
            'calificacion_promedio' => $business->calificacion_promedio !== null
                ? (float) $business->calificacion_promedio
                : null,
            'total_resenas' => (int) $business->total_resenas,

            'primary_location' => $firstLocation ? [
                'id' => $firstLocation->id,
                'nombre' => $firstLocation->nombre,
                'ciudad' => $firstLocation->ciudad,
                'estado' => $firstLocation->estado,
                'latitud' => $firstLocation->latitud,
                'longitud' => $firstLocation->longitud,
            ] : null,

            'total_sucursales' => $business->activeLocations->count()
                + ($business->activeLocations_count ?? 0),
            'total_servicios' => $business->total_services ?? 0,
            'estado' => $business->estado,

            // Aliases retro-compatibles con consumers existentes
            'total_services' => $business->total_services ?? 0,
            'total_employees' => $business->total_employees ?? 0,

            'urls' => [
                'detalle' => $business->public_url,
                'reservar' => $business->booking_url,
                'api_detalle' => url('/api/v1/businesses/' . $business->id),
            ],

            'horario_general' => $business->meta['horario_general'] ?? null,
        ];
    }
}
