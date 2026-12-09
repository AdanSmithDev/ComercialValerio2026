<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductPresentation;
use App\Models\ProductSize;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class SalesPreviewController extends Controller
{
    /** Demostración de la interfaz de RF-030 / CU-30. */
    public function __invoke(): View
    {
        $products = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->whereRelation('category', 'is_active', true)
            ->with(['category:id,name', 'sizes', 'presentations'])
            ->orderBy('name_key')->orderBy('id')->get()
            ->map($this->product(...))->all();

        $customers = Customer::query()->where('is_active', true)
            ->with('person:id,first_names,last_names')
            ->orderByDesc('is_generic')->orderBy('id')->get()
            ->map(static fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->is_generic ? 'Cliente genérico' : trim($customer->person?->first_names.' '.$customer->person?->last_names),
                'generic' => $customer->is_generic,
            ])->all();

        return view('sales.create', [
            'products' => $products,
            'customers' => $customers,
            'methods' => DB::table('payment_methods')->where('is_active', true)->orderBy('id')->get(['code', 'name']),
            'types' => ProductType::cases(),
        ]);
    }

    /**
     * @return array{
     *     id: int, name: string, categoryId: int, category: string, type: string, unit: string,
     *     stock: string, wholesalePrice: ?string, wholesaleMinimum: ?int,
     *     options: list<array{id: int, label: string, price: string, base: string, stock: string}>
     * }
     */
    private function product(Product $product): array
    {
        $price = (string) $product->standard_price;
        $stock = $product->stock();
        $options = match ($product->type) {
            ProductType::Fixed => [['id' => 0, 'label' => $product->unit, 'price' => $price, 'base' => '1', 'stock' => $stock]],
            ProductType::Clothing => $product->sizes->where('is_active', true)->sortBy('size')
                ->map(static fn (ProductSize $size): array => [
                    'id' => $size->id, 'label' => 'Talla '.$size->size,
                    'price' => $price, 'base' => '1', 'stock' => (string) $size->stock,
                ])->all(),
            ProductType::Fractional => $product->presentations->where('is_active', true)->sortBy('base_quantity')
                ->map(static fn (ProductPresentation $presentation): array => [
                    'id' => $presentation->id,
                    'label' => rtrim(rtrim($presentation->base_quantity, '0'), '.').' '.$product->unit,
                    'price' => $presentation->price, 'base' => $presentation->base_quantity, 'stock' => $stock,
                ])->all(),
        };

        return [
            'id' => $product->id,
            'name' => $product->name,
            'categoryId' => $product->category_id,
            'category' => $product->category->name ?? '',
            'type' => $product->type->value,
            'unit' => $product->unit,
            'stock' => $stock,
            'wholesalePrice' => $product->wholesale_enabled ? (string) $product->wholesale_price : null,
            'wholesaleMinimum' => $product->wholesale_enabled ? (int) $product->wholesale_min_quantity : null,
            'options' => array_values($options),
        ];
    }
}
