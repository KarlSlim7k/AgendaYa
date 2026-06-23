<?php

namespace App\Livewire\Concerns;

trait AuthorizesBusinessRole
{
    /**
     * Llamar desde boot() (no mount()): Livewire solo ejecuta mount() en el
     * GET inicial, pero boot() corre en cada request, incluidas las llamadas
     * AJAX a /livewire/update que disparan acciones (save(), delete(), etc.).
     * El middleware `role:` de la ruta solo protege esa carga inicial.
     */
    protected function authorizeRoles(string ...$roles): void
    {
        $user = auth()->user();

        abort_unless($user && $user->current_business_id, 403);

        foreach ($roles as $role) {
            if ($user->hasRoleInBusiness($role, $user->current_business_id)) {
                return;
            }
        }

        abort(403, 'No tienes permisos para acceder a este módulo.');
    }
}
