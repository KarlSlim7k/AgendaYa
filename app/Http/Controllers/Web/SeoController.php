<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;

/**
 * Renderiza el fragmento SEO para la p\u00e1gina de detalle de un negocio:
 * - Open Graph meta tags
 * - Twitter card
 * - Schema.org JSON-LD para SEO local
 *
 * Consumido por la vista businesses/show.blade.php
 */
class SeoController extends Controller
{
    public function businessDetail(Request $request, string $slug): array
    {
        $business = Business::query()
            ->where('slug', $slug)
            ->where('estado', 'approved')
            ->with(['activeLocations', 'services' => fn($q) => $q->where('activo', true)])
            ->first();

        if (! $business) {
            return $this->empty();
        }

        $firstLocation = $business->activeLocations->first();
        $url = $business->public_url;
        $description = $business->descripcion
            ?? "Reserva tu cita en {$business->nombre} a trav\u00e9s de AgendaYa.";
        $description = mb_substr($description, 0, 160);

        $ogImage = $business->logo_url ?: asset('images/default-business-og.png');

        $meta = [
            'title' => $business->nombre . ' - Reservar cita | AgendaYa',
            'description' => $description,
            'canonical' => $url,
            'og' => [
                'type' => 'business.business',
                'title' => $business->nombre,
                'description' => $description,
                'url' => $url,
                'image' => $ogImage,
                'site_name' => 'AgendaYa',
                'locale' => 'es_MX',
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $business->nombre,
                'description' => $description,
                'image' => $ogImage,
            ],
            'json_ld' => $this->buildJsonLd($business, $firstLocation),
        ];

        return $meta;
    }

    public function businessesIndex(): array
    {
        return [
            'title' => 'Negocios disponibles - AgendaYa',
            'description' => 'Descubre y reserva citas en los mejores negocios cerca de ti: peluquer\u00edas, cl\u00ednicas, talleres, spas y m\u00e1s.',
            'canonical' => url('/negocios'),
            'og' => [
                'type' => 'website',
                'title' => 'Negocios - AgendaYa',
                'description' => 'Reserva citas en l\u00ednea con los mejores negocios de M\u00e9xico.',
                'url' => url('/negocios'),
                'image' => asset('images/agendaya-og.png'),
                'site_name' => 'AgendaYa',
                'locale' => 'es_MX',
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => 'Negocios - AgendaYa',
                'description' => 'Reserva citas en l\u00ednea con los mejores negocios de M\u00e9xico.',
            ],
            'json_ld' => null,
        ];
    }

    private function buildJsonLd(Business $business, $location): array
    {
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => $business->public_url,
            'name' => $business->nombre,
            'description' => $business->descripcion,
            'url' => $business->public_url,
            'image' => $business->logo_url ?: asset('images/default-business-og.png'),
            'telephone' => $business->telefono,
            'email' => $business->email,
            'priceRange' => '$$',
        ];

        if ($business->calificacion_promedio !== null) {
            $jsonLd['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $business->calificacion_promedio,
                'reviewCount' => (int) $business->total_resenas,
            ];
        }

        if ($location) {
            $jsonLd['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $location->direccion,
                'addressLocality' => $location->ciudad,
                'addressRegion' => $location->estado,
                'postalCode' => $location->codigo_postal,
                'addressCountry' => 'MX',
            ];
            if ($location->latitud && $location->longitud) {
                $jsonLd['geo'] = [
                    '@type' => 'GeoCoordinates',
                    'latitude' => (float) $location->latitud,
                    'longitude' => (float) $location->longitud,
                ];
            }
        }

        if ($business->horario_general ?? null) {
            [$open, $close] = array_pad(explode('-', $business->horario_general, 2), 2, null);
            if ($open && $close) {
                $jsonLd['openingHoursSpecification'] = [[
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                    'opens' => trim($open),
                    'closes' => trim($close),
                ]];
            }
        }

        return $jsonLd;
    }

    private function empty(): array
    {
        return [
            'title' => 'Negocio no encontrado - AgendaYa',
            'description' => 'El negocio que buscas no est\u00e1 disponible.',
            'canonical' => url('/negocios'),
            'og' => [],
            'twitter' => [],
            'json_ld' => null,
        ];
    }
}
