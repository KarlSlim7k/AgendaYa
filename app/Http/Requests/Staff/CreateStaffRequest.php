<?php

namespace App\Http\Requests\Staff;

use App\Rules\MexicoPhoneRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && $user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id);
    }

    public function rules(): array
    {
        return [
            'nombre' => 'required|string|min:3|max:100',
            'email' => 'required|email|max:255',
            'telefono' => ['nullable', 'string', new MexicoPhoneRule],
        ];
    }
}