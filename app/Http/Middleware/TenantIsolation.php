<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para validar que el recurso pertenece al tenant actual
 *
 * Uso: Route::middleware('tenant.isolation')
 */
class TenantIsolation
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Si el usuario tiene current_business_id, validar que está actuando dentro de su tenant
        if ($user && $user->current_business_id) {
            $routeParameters = $request->route()->parameters();

            foreach ($routeParameters as $parameter) {
                if (is_object($parameter) && property_exists($parameter, 'business_id')) {
                    if ($parameter->business_id !== $user->current_business_id) {
                        abort(403, 'No tienes acceso a este recurso. El recurso no pertenece a tu negocio.');
                    }
                }

                if (is_object($parameter) && property_exists($parameter, 'location_id') && $parameter->location_id !== null) {
                    if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id) && $user->current_location_id) {
                        if ($parameter->location_id != $user->current_location_id) {
                            abort(403, 'No tienes acceso a este recurso. El recurso no pertenece a tu sucursal.');
                        }
                    }
                }

                if (is_object($parameter) && property_exists($parameter, 'business_location_id') && $parameter->business_location_id !== null) {
                    if ($user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id) && $user->current_location_id) {
                        if ($parameter->business_location_id != $user->current_location_id) {
                            abort(403, 'No tienes acceso a este recurso. El recurso no pertenece a tu sucursal.');
                        }
                    }
                }
            }
        }

        return $next($request);
    }
}
