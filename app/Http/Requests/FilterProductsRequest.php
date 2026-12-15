<?php

namespace App\Http\Requests;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Product::class) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', Rule::enum(ProductType::class)],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'category' => ['nullable', 'integer', 'min:1'],
            'image' => ['nullable', Rule::in(['assigned', 'pending'])],
        ];
    }
}
