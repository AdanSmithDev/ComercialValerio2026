<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalog\DeleteProduct;
use App\Actions\Catalog\ManageProductStatus;
use App\Actions\Catalog\SaveProduct;
use App\Domain\Catalog\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Http\Requests\Admin\UpdateProductStatusRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ProductController extends Controller
{
    public function create(Request $request): View
    {
        $inputType = $request->query('type');
        $type = is_string($inputType) ? ProductType::tryFrom($inputType) : null;

        if ($type === null) {
            return view('products.choose-type', ['types' => ProductType::cases()]);
        }

        return $this->form(null, $type);
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load(['sizes', 'presentations']), $product->type);
    }

    public function store(SaveProductRequest $request, SaveProduct $save): RedirectResponse
    {
        return $this->persist($request, $save, null);
    }

    public function update(SaveProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        return $this->persist($request, $save, $product);
    }

    public function confirmStatus(Product $product): View
    {
        return view('products.confirm', ['product' => $product, 'deleting' => false, 'dependencies' => []]);
    }

    public function changeStatus(UpdateProductStatusRequest $request, Product $product, ManageProductStatus $status): RedirectResponse
    {
        $status->handle($product, $request->boolean('is_active'), $request->integer('lock_version'));

        return redirect()->route('admin.products.index')->with('status', 'Estado del producto actualizado.');
    }

    public function confirmDeletion(Product $product, DeleteProduct $delete): View
    {
        return view('products.confirm', ['product' => $product, 'deleting' => true, 'dependencies' => $delete->dependencies($product)]);
    }

    public function destroy(Product $product, DeleteProduct $delete): RedirectResponse
    {
        $delete->handle($product);

        return redirect()->route('admin.products.index')->with('status', 'Producto eliminado.');
    }

    private function form(?Product $product, ProductType $type): View
    {
        $categories = Category::query()->withoutArchived()->where(static function (Builder $query) use ($product): void {
            $query->where('is_active', true);
            if ($product !== null) {
                $query->orWhereKey($product->category_id);
            }
        })->orderBy('name_key')->pluck('name', 'id');

        return view('products.form', ['product' => $product, 'type' => $type, 'categories' => $categories]);
    }

    private function persist(SaveProductRequest $request, SaveProduct $save, ?Product $product): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $image = $request->file('image');

        $saved = $save->handle(
            $product, $request->productType(), $request->integer('category_id'), $request->attributesForProduct(),
            $product === null ? $request->integer('stock_initial') : 0, $request->sizes(), $request->presentations(),
            $actor, $request->integer('lock_version'),
            $image instanceof UploadedFile ? ['filename' => $image->hashName(), 'temporaryPath' => $image->getPathname()] : null,
        );

        return redirect()->route('products.show', $saved)->with('status', $product === null ? 'Producto registrado.' : 'Producto actualizado.');
    }
}
