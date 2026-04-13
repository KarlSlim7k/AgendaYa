<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ScopeByLocation implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();
        if (!$user) {
            return;
        }

        if ($user->current_location_id && $user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id)) {
            $builder->where('location_id', $user->current_location_id);
        }
    }
}