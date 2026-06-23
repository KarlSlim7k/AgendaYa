<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Código postal mexicano: 5 dígitos dentro de un rango oficial por estado.
 */
class MexicoPostalCodeRule implements ValidationRule
{
    private const CP_RANGES = [
        [1000, 1999], // Aguascalientes
        [21000, 22999], // Baja California
        [23000, 23999], // Baja California Sur
        [24000, 24999], // Campeche
        [29000, 30999], // Chiapas
        [31000, 33999], // Chihuahua
        [2000, 16999], // CDMX
        [25000, 27999], // Coahuila
        [28000, 28999], // Colima
        [34000, 35999], // Durango
        [36000, 38999], // Guanajuato
        [40000, 41999], // Guerrero
        [42000, 43999], // Hidalgo
        [44000, 49999], // Jalisco
        [50000, 57999], // México (Estado)
        [58000, 61999], // Michoacán
        [62000, 62999], // Morelos
        [63000, 63999], // Nayarit
        [64000, 67999], // Nuevo León
        [68000, 71999], // Oaxaca
        [72000, 75999], // Puebla
        [76000, 76999], // Querétaro
        [77000, 77999], // Quintana Roo
        [78000, 79999], // San Luis Potosí
        [80000, 82999], // Sinaloa
        [83000, 85999], // Sonora
        [86000, 86999], // Tabasco
        [87000, 89999], // Tamaulipas
        [90000, 90999], // Tlaxcala
        [91000, 97999], // Veracruz / Yucatán
        [98000, 99999], // Zacatecas
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $cp = preg_replace('/[^0-9]/', '', (string) $value);

        if (strlen($cp) !== 5) {
            $fail('El código postal debe tener 5 dígitos.');
            return;
        }

        $cpInt = (int) $cp;

        foreach (self::CP_RANGES as [$min, $max]) {
            if ($cpInt >= $min && $cpInt <= $max) {
                return;
            }
        }

        $fail('El código postal no es válido para México.');
    }
}
