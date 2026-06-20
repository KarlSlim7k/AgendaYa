<?php

namespace App\Http\Requests\Location;

use Illuminate\Foundation\Http\FormRequest;

class StoreLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sucursal.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'direccion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:100'],
            'estado' => ['required', 'string', 'max:100'],
            'codigo_postal' => ['required', 'string', 'regex:/^\d{5}$/'],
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
            'ciudad.required' => 'La ciudad es obligatoria',
            'estado.required' => 'El estado es obligatorio',
            'codigo_postal.required' => 'El código postal es obligatorio',
            'codigo_postal.regex' => 'El código postal debe tener 5 dígitos',
            'telefono.regex' => 'El teléfono debe contener solo números y caracteres válidos',
            'zona_horaria.timezone' => 'La zona horaria no es válida',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('zona_horaria')) {
            $this->merge(['zona_horaria' => 'America/Mexico_City']);
        }
    }
}
