<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait SortsQuery
{
    /**
     * Aplicar ordenamiento seguro a partir de sort_by / sort_order del request.
     *
     * Solo se permiten columnas en la lista blanca $allowed para evitar
     * inyección de columnas arbitrarias. sort_order se normaliza a asc|desc.
     *
     * @param  array<int, string>  $allowed  Columnas ordenables permitidas
     */
    protected function applySort(
        Builder $query,
        Request $request,
        array $allowed,
        string $defaultColumn,
        string $defaultDirection = 'asc'
    ): Builder {
        $column = $request->input('sort_by', $defaultColumn);

        if (! in_array($column, $allowed, true)) {
            $column = $defaultColumn;
        }

        $direction = strtolower((string) $request->input('sort_order', $defaultDirection));

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = $defaultDirection;
        }

        return $query->orderBy($column, $direction);
    }
}
