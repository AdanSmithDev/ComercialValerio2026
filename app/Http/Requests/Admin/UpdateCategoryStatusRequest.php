<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryStatusRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
            'reactivate_products' => ['sometimes', 'boolean'],
        ];
    }
}
