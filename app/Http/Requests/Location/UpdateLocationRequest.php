<?php

namespace App\Http\Requests\Location;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocationRequest extends FormRequest
{
    /**
     * La autorización a nivel de recurso (admin del negocio o manager de la
     * sucursal) la maneja BusinessLocationPolicy::update en el controlador.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('sucursal.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'direccion' => ['sometimes', 'required', 'string', 'max:500'],
            'ciudad' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'string', 'max:120'],
            'codigo_postal' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]+$/'],
            'zona_horaria' => ['nullable', 'string', 'timezone'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'activo' => ['nullable', 'boolean'],
            'meta' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la sucursal es obligatorio',
            'direccion.required' => 'La dirección es obligatoria',
            'codigo_postal.regex' => 'El código postal debe tener 5 dígitos',
            'telefono.regex' => 'El teléfono debe contener solo números y caracteres válidos',
            'zona_horaria.timezone' => 'La zona horaria no es válida',
        ];
    }
}
