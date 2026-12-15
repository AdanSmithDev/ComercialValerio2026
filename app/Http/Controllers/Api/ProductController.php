<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProductRequest;
use App\Http\Resources\Api\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /** RNF-006 / RF-023, RF-024 / CU-18. */
    public function index(ProductRequest $request): AnonymousResourceCollection
    {
        $search = Product::nameKey($request->string('q')->toString());

        $products = Product::query()->availableForCatalog()
            ->with(['category:id,name', 'sizes:id,product_id,stock'])
            ->when($search !== '', static fn (Builder $query) => $query->matchingCatalogName($search))
            ->when($request->filled('category_id'), static fn (Builder $query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('type'), static fn (Builder $query) => $query->where('type', $request->string('type')->toString()))
            ->orderBy('name_key')->orderBy('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(ProductRequest $request, string $productId): ProductResource
    {
        $id = filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $product = Product::query()->availableForCatalog()
            ->with(['category:id,name', 'sizes', 'presentations'])->findOrFail($id);

        return new ProductResource($product);
    }
}
