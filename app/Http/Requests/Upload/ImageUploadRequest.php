<?php

namespace App\Http\Requests\Upload;

use Illuminate\Foundation\Http\FormRequest;

class ImageUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'imagen' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'imagen.required' => 'Debes seleccionar una imagen',
            'imagen.image' => 'El archivo debe ser una imagen',
            'imagen.mimes' => 'Formatos permitidos: jpg, jpeg, png, webp',
            'imagen.max' => 'La imagen no puede superar 2 MB',
        ];
    }
}
