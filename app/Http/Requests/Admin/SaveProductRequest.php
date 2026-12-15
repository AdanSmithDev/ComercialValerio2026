<?php

namespace App\Http\Requests\Admin;

use App\Domain\Catalog\ProductType;
use App\Models\Product;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class SaveProductRequest extends FormRequest
{
    public function productType(): ProductType
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product->type : ProductType::from($this->string('type')->toString());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $product = $this->route('product');
        $editing = $product instanceof Product;
        $inputType = $this->input('type');
        $type = $editing ? $product->type : (is_string($inputType) ? ProductType::tryFrom($inputType) : null);
        $fractional = $type === ProductType::Fractional;
        $wholesale = $this->boolean('wholesale_enabled');
        $forOrder = $this->boolean('for_order');
        $price = ['numeric', 'decimal:0,2', 'max:9999999999.99'];

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:120'],
            'unit' => [$editing ? 'prohibited' : 'required', 'string', 'max:32'],
            'type' => [$editing ? 'prohibited' : 'required', Rule::enum(ProductType::class)],
            'lock_version' => [$editing ? 'required' : 'prohibited', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1500'],
            'image' => ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'standard_price' => $fractional ? ['prohibited'] : ['required', ...$price, 'min:0'],
            'stock_initial' => ! $editing && $type === ProductType::Fixed
                ? ['required', 'integer', 'between:0,2147483647'] : ['prohibited'],
            'stock_threshold' => ['required', 'numeric', 'decimal:0,4', 'between:0,99999999999.9999'],
            'wholesale_enabled' => $fractional ? ['prohibited'] : ['sometimes', 'boolean'],
            'wholesale_min_quantity' => $wholesale ? ['required', 'integer', 'between:1,2147483647'] : ['exclude'],
            'wholesale_price' => $wholesale ? ['required', ...$price, 'min:0'] : ['exclude'],
            'for_order' => ['sometimes', 'boolean'],
            'order_type' => $forOrder ? ['required', Rule::in(['Delivery', 'Special'])] : ['exclude'],
            'sizes' => [$type === ProductType::Clothing ? 'required' : 'prohibited', 'array', 'max:50'],
            'sizes.*' => ['array:size,stock,is_active'],
            'sizes.*.size' => ['required', 'string', 'max:32'],
            'sizes.*.stock' => $editing ? ['prohibited'] : ['required', 'integer', 'between:0,2147483647'],
            'sizes.*.is_active' => ['required', 'boolean'],
            'presentations' => [$fractional ? 'required' : 'prohibited', 'array', 'max:50'],
            'presentations.*' => ['array:base_quantity,price,is_active'],
            'presentations.*.base_quantity' => ['required', 'numeric', 'decimal:0,4', 'between:0.0001,99999999999.9999'],
            'presentations.*.price' => ['required', ...$price, 'min:0.01'],
            'presentations.*.is_active' => ['required', 'boolean'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $product = $this->route('product');
            $nameKey = Product::nameKey($this->string('name')->toString());
            $products = Product::query()->where('name_key', $nameKey);
            if ($product instanceof Product) {
                $products->whereKeyNot($product->getKey());
            }
            if ($products->exists()) {
                $validator->errors()->add('name', 'Ya existe un producto con ese nombre.');
            }

            if ($this->boolean('wholesale_enabled') && BigDecimal::of($this->string('wholesale_price')->toString())
                ->isGreaterThanOrEqualTo($this->string('standard_price')->toString())) {
                $validator->errors()->add('wholesale_price', 'El precio mayorista debe ser menor que el precio estándar.');
            }

            if ($this->boolean('for_order') && $this->input('order_type') === 'Special' && ! $this->boolean('wholesale_enabled')) {
                $validator->errors()->add('order_type', 'El pedido especial requiere precio mayorista.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function attributesForProduct(): array
    {
        $wholesale = $this->boolean('wholesale_enabled');
        $forOrder = $this->boolean('for_order');

        $attributes = [
            'category_id' => $this->integer('category_id'),
            'name' => $this->string('name')->toString(),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
            'stock_threshold' => $this->string('stock_threshold')->toString(),
            'standard_price' => $this->productType() === ProductType::Fractional ? null : $this->string('standard_price')->toString(),
            'wholesale_enabled' => $wholesale,
            'wholesale_min_quantity' => $wholesale ? $this->integer('wholesale_min_quantity') : null,
            'wholesale_price' => $wholesale ? $this->string('wholesale_price')->toString() : null,
            'for_order' => $forOrder,
            'order_type' => $forOrder ? $this->string('order_type')->toString() : null,
        ];

        if (! ($this->route('product') instanceof Product)) {
            $attributes['unit'] = $this->string('unit')->toString();
        }

        return $attributes;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'image.image' => 'Selecciona una imagen JPG, PNG o WebP.',
            'image.mimes' => 'Selecciona una imagen JPG, PNG o WebP.',
            'image.max' => 'La imagen admite hasta 5 MB.',
            'image.uploaded' => 'No se pudo cargar la imagen. Selecciónala de nuevo.',
            'required' => 'Completa el campo :attribute.',
            'boolean' => 'El valor de :attribute debe indicar un estado válido.',
            'integer' => 'Ingresa un número entero en :attribute.',
            'numeric' => 'Ingresa un número en :attribute.',
            'decimal' => 'Revisa la cantidad de decimales en :attribute.',
            'between' => 'El valor de :attribute debe estar entre :min y :max.',
            'min' => 'El valor mínimo de :attribute es :min.',
            'max' => 'El valor de :attribute supera el máximo de :max.',
            'exists' => 'Selecciona una opción existente en :attribute.',
            'enum' => 'Selecciona un valor válido en :attribute.',
            'in' => 'Selecciona un valor válido en :attribute.',
            'prohibited' => 'El campo :attribute no se puede modificar en este formulario.',
            'string' => 'Ingresa texto en :attribute.',
            'array' => 'Revisa las filas de :attribute.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category_id' => 'categoría', 'name' => 'nombre', 'unit' => 'unidad base', 'type' => 'modalidad',
            'lock_version' => 'versión del producto', 'description' => 'descripción', 'standard_price' => 'precio estándar', 'image' => 'imagen',
            'stock_initial' => 'stock inicial', 'stock_threshold' => 'umbral', 'wholesale_enabled' => 'precio mayorista',
            'wholesale_min_quantity' => 'cantidad mínima mayorista', 'wholesale_price' => 'precio mayorista',
            'for_order' => 'habilitación para pedidos', 'order_type' => 'tipo de pedido',
            'sizes' => 'tallas', 'sizes.*.size' => 'talla', 'sizes.*.stock' => 'stock de la talla',
            'sizes.*.is_active' => 'disponibilidad de la talla', 'presentations' => 'presentaciones',
            'presentations.*.base_quantity' => 'cantidad de la presentación', 'presentations.*.price' => 'precio de la presentación',
            'presentations.*.is_active' => 'disponibilidad de la presentación',
        ];
    }

    /** @return array<string, array{stock: int, is_active: bool}> */
    public function sizes(): array
    {
        $sizes = [];
        foreach (array_keys($this->array('sizes')) as $index) {
            $label = mb_strtoupper($this->string("sizes.$index.size")->squish()->toString());
            if (mb_strlen($label) > 32) {
                throw ValidationException::withMessages(['sizes' => 'Cada talla admite hasta 32 caracteres en mayúsculas.']);
            }
            if (isset($sizes[$label])) {
                throw ValidationException::withMessages(['sizes' => 'Las tallas deben ser únicas.']);
            }
            $sizes[$label] = [
                'stock' => $this->integer("sizes.$index.stock"),
                'is_active' => $this->boolean("sizes.$index.is_active"),
            ];
        }

        return $sizes;
    }

    /** @return array<string, array{price: string, is_active: bool}> */
    public function presentations(): array
    {
        $presentations = [];
        foreach (array_keys($this->array('presentations')) as $index) {
            $quantity = (string) BigDecimal::of($this->string("presentations.$index.base_quantity")->toString())->toScale(4);
            if (isset($presentations[$quantity])) {
                throw ValidationException::withMessages(['presentations' => 'Las cantidades de las presentaciones deben ser únicas.']);
            }
            $presentations[$quantity] = [
                'price' => $this->string("presentations.$index.price")->toString(),
                'is_active' => $this->boolean("presentations.$index.is_active"),
            ];
        }

        if ($presentations !== [] && ! array_any($presentations, static fn (array $row): bool => $row['is_active'])) {
            throw ValidationException::withMessages(['presentations' => 'Debe quedar al menos una presentación activa.']);
        }

        return $presentations;
    }

    protected function prepareForValidation(): void
    {
        foreach (['sizes', 'presentations'] as $field) {
            $rows = $this->input($field);
            if (is_array($rows)) {
                $this->merge([$field => array_values($rows)]);
            }
        }
    }
}
