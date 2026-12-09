<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\ProductType;
use App\Http\Requests\FilterProductsRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ProductCatalogController extends Controller
{
    /** RF-023, RF-024 / CU-18. */
    public function __invoke(FilterProductsRequest $request): View
    {
        $manage = $request->routeIs('admin.products.index');

        if (Gate::allows('preview-metis')) {
            return view('products.index', ['manage' => $manage]);
        }

        $search = Product::nameKey($request->string('q')->toString());
        $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_', '[' => '![']).'%';
        $products = Product::query()
            ->with(['category:id,name,is_active', 'sizes:id,product_id,stock,is_active'])
            ->when(! $manage, static fn (Builder $query) => $query
                ->where('status', ProductStatus::Active->value)
                ->whereHas('category', static fn (Builder $category) => $category->where('is_active', true)))
            ->when($search !== '', static fn (Builder $query) => $query->whereRaw("name_key LIKE ? ESCAPE '!'", [$pattern]))
            ->when($request->filled('type'), static fn (Builder $query) => $query->where('type', $request->string('type')->toString()))
            ->when($request->filled('category'), static fn (Builder $query) => $query->where('category_id', $request->integer('category')))
            ->when($manage && $request->filled('status'), static fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('name_key')->orderBy('id')->paginate(15)->withQueryString();

        return view('products.index', [
            'manage' => $manage,
            'products' => $products,
            'categories' => Category::query()->when(! $manage, static fn (Builder $query) => $query->where('is_active', true))
                ->orderBy('name_key')->pluck('name', 'id')->all(),
            'types' => collect(ProductType::cases())->mapWithKeys(static fn (ProductType $type): array => [$type->value => $type->label()])->all(),
            'statuses' => collect(ProductStatus::cases())->mapWithKeys(static fn (ProductStatus $status): array => [$status->value => $status->label()])->all(),
        ]);
    }

    public function show(Product $product): View
    {
        Gate::authorize('viewAny', Product::class);
        $product->load(['category', 'sizes', 'presentations']);

        abort_unless(Gate::allows('access-administration') || ($product->status === ProductStatus::Active && $product->category?->is_active), 404);

        return view('products.show', ['product' => $product]);
    }
}
