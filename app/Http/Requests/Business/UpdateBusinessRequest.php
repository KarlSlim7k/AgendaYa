<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessRequest extends FormRequest
{
    /**
     * La autorización a nivel de recurso la maneja BusinessPolicy en el
     * controlador (update). Aquí solo confirmamos que hay usuario autenticado.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Nota: 'estado' (estatus de aprobación de la plataforma) NO es editable
     * aquí — solo PLATAFORMA_ADMIN aprueba/suspende negocios.
     */
    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'razon_social' => ['nullable', 'string', 'max:255'],
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z\d]{3}$/i'],
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string'],
            'logo_url' => ['nullable', 'url', 'max:500'],
            'meta' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del negocio es obligatorio',
            'rfc.regex' => 'El RFC no tiene un formato válido',
            'telefono.regex' => 'El teléfono debe contener solo números y caracteres válidos',
            'email.email' => 'El email debe ser válido',
            'logo_url.url' => 'El logo debe ser una URL válida',
        ];
    }
}
