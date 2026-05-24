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

        if ($user->current_location_id && $user->current_business_id && $user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            $locationColumn = $model instanceof Appointment ? 'business_location_id' : 'location_id';
            $builder->where($locationColumn, $user->current_location_id);
        }
    }
}
