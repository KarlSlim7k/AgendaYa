<?php

namespace App\Http\Requests\Profile;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateClientProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'nombre' => ['required', 'string', 'max:100', 'min:2'],
            'apellidos' => ['nullable', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique(User::class)->ignore($userId),
            ],
            'telefono' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+52[0-9]{10}$/',
            ],
            'current_password' => ['required_with:password', 'string', 'current_password'],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Tu nombre es obligatorio.',
            'nombre.min' => 'Tu nombre debe tener al menos 2 caracteres.',
            'nombre.max' => 'Tu nombre no puede exceder 100 caracteres.',
            'apellidos.max' => 'Tus apellidos no pueden exceder 100 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'telefono.required' => 'El teléfono es obligatorio para confirmar citas.',
            'telefono.regex' => 'El teléfono debe tener el formato +52 seguido de 10 dígitos (ej. +525512345678).',
            'current_password.required_with' => 'Debes confirmar tu contraseña actual para cambiarla.',
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'apellidos' => 'apellidos',
            'email' => 'correo electrónico',
            'telefono' => 'teléfono',
            'current_password' => 'contraseña actual',
            'password' => 'nueva contraseña',
        ];
    }
}
