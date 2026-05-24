<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Resuelve dinámicamente el nombre de columna correcto para
 * las tablas que difieren entre migraciones Laravel (nombre) y SQL directo (name).
 */
class ColumnResolver
{
    /**
     * Devuelve la columna de nombre para la tabla roles.
     */
    public static function roleNameColumn(): string
    {
        if (Schema::hasColumn('roles', 'nombre')) {
            return 'nombre';
        }

        return 'name';
    }

    /**
     * Devuelve la columna de nombre para la tabla permissions.
     */
    public static function permissionNameColumn(): string
    {
        if (Schema::hasColumn('permissions', 'nombre')) {
            return 'nombre';
        }

        return 'name';
    }
}
