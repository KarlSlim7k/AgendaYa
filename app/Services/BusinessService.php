<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessUserRole;
use App\Models\Role;
use App\Models\User;
use App\Support\ColumnResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessService
{
    /**
     * Crear un negocio nuevo y convertir al usuario en su NEGOCIO_ADMIN.
     *
     * Flujo de onboarding: el negocio nace en estado 'pending' (requiere
     * aprobación de la plataforma) y el usuario queda con current_business_id
     * apuntando al nuevo negocio.
     */
    public function createForOwner(User $user, array $data): Business
    {
        return DB::transaction(function () use ($user, $data) {
            // slug y estado son atributos del sistema (no fillable): se asignan directo
            $business = new Business();
            $business->fill($data);
            $business->slug = $this->generateUniqueSlug($data['nombre']);
            $business->estado = 'pending';
            $business->save();

            $roleCol = ColumnResolver::roleNameColumn();
            $adminRole = Role::where($roleCol, 'NEGOCIO_ADMIN')->firstOrFail();

            BusinessUserRole::create([
                'user_id' => $user->id,
                'business_id' => $business->id,
                'role_id' => $adminRole->id,
            ]);

            $user->current_business_id = $business->id;
            $user->save();

            return $business;
        });
    }

    /**
     * Generar un slug único a partir del nombre del negocio.
     */
    private function generateUniqueSlug(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'negocio';

        do {
            $slug = $base . '-' . random_int(1000, 9999);
        } while (Business::where('slug', $slug)->exists());

        return $slug;
    }
}
