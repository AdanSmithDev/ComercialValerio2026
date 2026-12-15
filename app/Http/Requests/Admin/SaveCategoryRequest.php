<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SaveCategoryRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre de la categoría.',
            'name.max' => 'El nombre admite hasta 120 caracteres.',
            'description.max' => 'La descripción admite hasta 2000 caracteres.',
            'image.image' => 'Selecciona una imagen JPG, PNG o WebP.',
            'image.mimes' => 'Selecciona una imagen JPG, PNG o WebP.',
            'image.max' => 'La imagen admite hasta 5 MB.',
            'image.uploaded' => 'No se pudo cargar la imagen. Selecciónala de nuevo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name)) {
            $this->merge(['name' => Str::squish($name)]);
        }
    }
}
