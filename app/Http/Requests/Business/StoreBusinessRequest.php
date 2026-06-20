<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;

class StoreBusinessRequest extends FormRequest
{
    /**
     * Crear un negocio es una acción de onboarding: cualquier usuario
     * autenticado puede registrar el suyo (queda como NEGOCIO_ADMIN).
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'razon_social' => ['nullable', 'string', 'max:200'],
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z\d]{3}$/i'],
            'telefono' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]+$/'],
            'email' => ['required', 'email', 'max:150'],
            'categoria' => ['required', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string'],
            'logo_url' => ['nullable', 'url', 'max:500'],
            'meta' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del negocio es obligatorio',
            'telefono.required' => 'El teléfono es obligatorio',
            'email.required' => 'El email es obligatorio',
            'categoria.required' => 'La categoría es obligatoria',
            'rfc.regex' => 'El RFC no tiene un formato válido',
            'telefono.regex' => 'El teléfono debe contener solo números y caracteres válidos',
            'email.email' => 'El email debe ser válido',
            'logo_url.url' => 'El logo debe ser una URL válida',
        ];
    }
}
