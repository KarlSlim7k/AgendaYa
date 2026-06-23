<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Schema;

/**
 * Filtra por business_id del usuario autenticado.
 *
 * Si el usuario tiene roles de negocio pero current_business_id está vacío
 * (sesión inconsistente), no se puede saber a qué tenant pertenece la query:
 * en vez de dejarla sin filtrar (fuga cross-tenant), se fuerza un resultado vacío.
 *
 * No se aplica a BusinessUserRole: esa tabla es la usada para DESCUBRIR a qué
 * negocio pertenece el usuario antes de que current_business_id esté seteado
 * (ver redirect de /dashboard en routes/web.php). Vaciarla en ese momento
 * rompería el login de staff/manager/admin recién asignado.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        if ($user->current_business_id) {
            $builder->where('business_id', $user->current_business_id);
            return;
        }

        if (Schema::hasTable('business_user_roles') && $user->businessRoles()->exists()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
