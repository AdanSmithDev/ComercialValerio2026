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
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $products = Product::query()
            ->with(['category:id,name,is_active', 'sizes:id,product_id,stock,is_active'])
            ->when($manage, static fn (Builder $query) => $query->withoutArchived(), static fn (Builder $query) => $query->availableForCatalog())
            ->when($search !== '', static fn (Builder $query) => $query->matchingCatalogName($search))
            ->when($request->filled('type'), static fn (Builder $query) => $query->where('type', $request->string('type')->toString()))
            ->when($request->filled('category'), static fn (Builder $query) => $query->where('category_id', $request->integer('category')))
            ->when($request->input('image') === 'assigned', static fn (Builder $query) => $query->whereNotNull('reference_image_path'))
            ->when($request->input('image') === 'pending', static fn (Builder $query) => $query->whereNull('reference_image_path'))
            ->when($manage && $request->filled('status'), static fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('name_key')->orderBy('id')->paginate(15)->withQueryString();

        return view('products.index', [
            'manage' => $manage,
            'products' => $products,
            'categories' => Category::query()->withoutArchived()->when(! $manage, static fn (Builder $query) => $query->where('is_active', true))
                ->orderBy('name_key')->pluck('name', 'id')->all(),
            'types' => collect(ProductType::cases())->mapWithKeys(static fn (ProductType $type): array => [$type->value => $type->label()])->all(),
            'statuses' => collect(ProductStatus::cases())->mapWithKeys(static fn (ProductStatus $status): array => [$status->value => $status->label()])->all(),
        ]);
    }

    public function show(Product $product): View
    {
        $this->authorizeVisibility($product);
        $product->load(['sizes', 'presentations']);

        return view('products.show', ['product' => $product]);
    }

    public function image(Product $product, string $filename): StreamedResponse
    {
        $this->authorizeVisibility($product);

        $path = Product::IMAGE_UPLOAD_DIRECTORY.'/'.$filename;
        $disk = Storage::disk('local');
        abort_unless($product->uploadedImagePath() === $path && $disk->exists($path), 404);

        return $disk->response($path, $filename, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function authorizeVisibility(Product $product): void
    {
        Gate::authorize('viewAny', Product::class);
        $product->loadMissing('category');

        abort_unless(Gate::allows('access-administration') || ($product->status === ProductStatus::Active && $product->category?->is_active), 404);
    }
}
