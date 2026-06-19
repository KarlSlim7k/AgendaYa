<?php

namespace App\Http\Resources\Public;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource completo para la p\u00e1gina de detalle de un negocio.
 *
 * Incluye toda la info que muestra la landing de detalle:
 * descripci\u00f3n, sucursales, servicios, redes, horarios, rating, contacto.
 */
class BusinessDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Business $business */
        $business = $this->resource;
        $basic = (new BusinessListResource($business))->toArray($request);

        $sucursales = $business->activeLocations->map(fn($loc) => [
            'id' => $loc->id,
            'nombre' => $loc->nombre,
            'direccion' => $loc->direccion,
            'ciudad' => $loc->ciudad,
            'estado' => $loc->estado,
            'codigo_postal' => $loc->codigo_postal,
            'telefono' => $loc->telefono,
            'latitud' => $loc->latitud,
            'longitud' => $loc->longitud,
        ])->values();

        $servicios = $business->relationLoaded('services')
            ? $business->services->where('activo', true)->map(fn($s) => [
                'id' => $s->id,
                'nombre' => $s->nombre,
                'descripcion' => $s->descripcion,
                'precio' => (float) $s->precio,
                'precio_formato' => '$' . number_format((float) $s->precio, 2),
                'duracion_minutos' => $s->duracion_minutos,
                'requiere_confirmacion' => (bool) $s->requiere_confirmacion,
            ])->values()
            : [];

        return array_merge($basic, [
            'email' => $business->email,
            'telefono' => $business->telefono,
            'sitio_web' => $business->sitio_web,
            'dias_laborales' => $business->meta['dias_laborales'] ?? null,
            'requiere_deposito' => $business->meta['requiere_deposito'] ?? false,

            'sucursales' => $sucursales,
            'ciudades_disponibles' => $sucursales->pluck('ciudad')->unique()->values(),

            // Alias retro-compatibilidad
            'locations' => $sucursales,

            'servicios' => $servicios,

            'urls' => array_merge($basic['urls'], [
                'reservar' => $business->booking_url,
                'api_servicios' => url('/api/v1/businesses/' . $business->id . '/services'),
            ]),
        ]);
    }
}
