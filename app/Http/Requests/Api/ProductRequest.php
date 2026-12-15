<?php

namespace App\Http\Requests\Api;

use App\Domain\Catalog\ProductType;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Product::class) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->routeIs('api.v1.products.index') ? [
            'q' => ['sometimes', 'required', 'string', 'max:120'],
            'category_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'type' => ['sometimes', 'required', Rule::enum(ProductType::class)],
            'page' => ['sometimes', 'required', 'integer', 'between:1,2147483647'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
        ] : [];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach (array_diff(array_keys($this->query()), array_keys($this->rules())) as $field) {
                $validator->errors()->add((string) $field, 'Parámetro de consulta desconocido.');
            }
        }];
    }
}
