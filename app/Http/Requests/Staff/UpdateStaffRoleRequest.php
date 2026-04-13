<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && $user->hasRoleInBusiness('NEGOCIO_MANAGER', $user->current_business_id);
    }

    public function rules(): array
    {
        return [
            'role' => 'required|string|in:NEGOCIO_STAFF,USUARIO_FINAL',
        ];
    }
}