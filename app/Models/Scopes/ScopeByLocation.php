<?php

namespace App\Models\Scopes;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ScopeByLocation implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        if ($user->current_location_id && $user->current_business_id && $this->userIsManager($user)) {
            $locationColumn = $model instanceof Appointment ? 'business_location_id' : 'location_id';
            $builder->where($locationColumn, $user->current_location_id);
        }
    }

    /**
     * Memoizado por request: este scope se evalúa en cada query de
     * Appointment/Employee, pero el rol del usuario no cambia a mitad de
     * request. Se cachea en el contenedor (no en una propiedad static) para
     * que se reinicie solo entre requests/tests, no se quede pegado.
     */
    private function userIsManager($user): bool
    {
        $cacheKey = "scope-by-location.is-manager.{$user->id}.{$user->current_business_id}";

        if (app()->bound($cacheKey)) {
            return app($cacheKey);
        }

        return app()->instance(
            $cacheKey,
            $user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)
        );
    }
}
