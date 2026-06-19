<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\SeoController;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Renderiza la p\u00e1gina p\u00fablica /disponibilidad para USUARIO_FINAL.
 *
 * El frontend carga los datos din\u00e1micamente con JavaScript desde
 * /api/v1/public/availability/* (ver AvailabilityController).
 *
 * Esta vista s\u00f3lo provee SEO y el contenedor Alpine para la UI.
 */
class AvailabilityPageController extends Controller
{
    public function show(Request $request, SeoController $seo): View
    {
        return view('availability.index', [
            'seo' => [
                'title' => 'Disponibilidad en vivo - AgendaYa',
                'description' => 'Consulta la disponibilidad de tus negocios favoritos. Encuentra el horario perfecto para tu pr\u00f3xima cita.',
                'canonical' => url('/disponibilidad'),
            ],
        ]);
    }
}
